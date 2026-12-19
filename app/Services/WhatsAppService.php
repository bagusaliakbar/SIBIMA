<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Send a WhatsApp message using a gateway (e.g., Fonnte)
     *
     * @param string $to Recipient phone number (e.g. 08123456789 or 628123456789)
     * @param string $message The message content
     * @param string|int|null $customDelay Optional custom delay in seconds for staggered sending
     * @param bool $isBulk Whether this message is part of a bulk/mass reminder batch
     * @return bool
     */
    public function sendMessage($to, $message, $customDelay = null, bool $isBulk = false)
    {
        // 1. Check if WhatsApp is enabled globally
        if (! Setting::isWhatsAppEnabled()) {
            Log::info('WhatsApp Service: Message skipped because WhatsApp is globally disabled by Admin.');
            return false;
        }

        // 2. Check Circuit Breaker
        if (Setting::isWhatsAppCircuitTripped()) {
            $reason = Setting::getWhatsAppCircuitReason() ?? 'Gateway WhatsApp sedang dijeda sementara karena kendala teknis.';
            Log::warning("WhatsApp Service: Message skipped because Circuit Breaker is active ({$reason}).");
            return false;
        }

        // 2b. Enforce safe hourly & daily hard caps to prevent account bans
        $maxHourly = max(1, (int) config('services.whatsapp.max_hourly', 35));
        $maxDaily = max(1, (int) config('services.whatsapp.max_daily', 120));
        $hourlyCount = (int) Cache::get('wa_hourly_sent_count_' . now()->format('YmdH'), 0);
        $dailyCount = (int) Cache::get('wa_daily_sent_count_' . now()->format('Ymd'), 0);

        if ($hourlyCount >= $maxHourly) {
            Log::warning("WhatsApp Service: Hourly safety cap reached ({$hourlyCount}/{$maxHourly}). Message paused.");
            return false;
        }

        if ($dailyCount >= $maxDaily) {
            Log::warning("WhatsApp Service: Daily safety cap reached ({$dailyCount}/{$maxDaily}). Message paused.");
            return false;
        }

        $token = config('services.whatsapp.token');
        $baseUrl = config('services.whatsapp.base_url', 'https://api.fonnte.com/send');

        if (empty($token)) {
            Log::warning('WhatsApp Service: Token is not configured.');
            return false;
        }

        // Apply Anti-Spam decorator: spintax parsing and unique fingerprint
        $decoratedMessage = $this->applyAntiSpamDecorators($message);

        if ($customDelay !== null) {
            $delaySec = max(0, (int) $customDelay);
            $scheduleTimestamp = $delaySec > 0 ? now()->timestamp + $delaySec : 0;
        } else {
            $slot = $isBulk
                ? $this->reserveNextDispatchSlot(75, 150)
                : $this->reserveNextDispatchSlot(20, 45);
            $scheduleTimestamp = $slot['schedule'];
        }

        $typing = (bool) config('services.whatsapp.typing', true);

        $payload = [
            'target' => $this->formatPhoneNumber($to),
            'message' => $decoratedMessage,
            'delay' => ($customDelay !== null && (int) $customDelay === 0) ? '0' : '2-5',
            'typing' => $typing,
            'countryCode' => '62', // Default Indonesia
        ];

        if ($scheduleTimestamp > 0) {
            $payload['schedule'] = $scheduleTimestamp;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $token
            ])->timeout(20)->post($baseUrl, $payload);

            if ($isBulk && ! app()->runningUnitTests()) {
                usleep(350_000);
            }

            $body = $response->body();
            if ($response->successful()) {
                $json = $response->json();
                if (is_array($json) && array_key_exists('status', $json) && $json['status'] === false) {
                    Log::error('WhatsApp Service Rejected by Fonnte: ' . $body);
                    $this->checkAndTripCircuitBreaker($response->status(), $body);
                    return false;
                }

                $this->recordSentMessage();
                return true;
            }

            Log::error('WhatsApp Service Error: ' . $body);
            $this->checkAndTripCircuitBreaker($response->status(), $body);
            return false;
        } catch (\Exception $e) {
            Log::error('WhatsApp Service Exception: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Reserve a sequential staggered Unix timestamp slot for Fonnte's `schedule` parameter
     * so single-target requests do not fire simultaneously in a burst.
     *
     * @return array{schedule: int, delay: int}
     */
    protected function reserveNextDispatchSlot(int $minInterval = 20, int $maxInterval = 45): array
    {
        try {
            $now = now()->timestamp;

            return Cache::lock('wa_dispatch_queue_lock', 5)->block(3, function () use ($now, $minInterval, $maxInterval) {
                $lastScheduled = (int) Cache::get('wa_next_dispatch_timestamp', 0);
                $batchCount = $lastScheduled < ($now - 7200)
                    ? 0
                    : (int) Cache::get('wa_dispatch_batch_counter', 0);

                $interval = rand($minInterval, $maxInterval);
                $batchCount++;

                // Add a 5-8 minute cooling-off pause every 10 consecutive messages
                if ($batchCount > 0 && $batchCount % 10 === 0) {
                    $interval += rand(300, 480);
                }

                $targetTimestamp = max($now, $lastScheduled) + $interval;

                Cache::put('wa_next_dispatch_timestamp', $targetTimestamp, now()->addHours(4));
                Cache::put('wa_dispatch_batch_counter', $batchCount, now()->addHours(4));

                return [
                    'schedule' => $targetTimestamp,
                    'delay' => max(5, $targetTimestamp - $now),
                ];
            });
        } catch (\Throwable $e) {
            $fallback = rand($minInterval, $maxInterval);

            return [
                'schedule' => now()->timestamp + $fallback,
                'delay' => $fallback,
            ];
        }
    }

    /**
     * Backward-compatible wrapper returning relative delay in seconds.
     */
    protected function calculateStaggeredDelay(): int
    {
        return $this->reserveNextDispatchSlot(15, 30)['delay'];
    }

    /**
     * Inspect error response and trip the circuit breaker if account/device issues are detected.
     */
    protected function checkAndTripCircuitBreaker(int $statusCode, string $responseBody): void
    {
        $lowerBody = strtolower($responseBody);
        
        $criticalKeywords = [
            'device disconnected',
            'not connected',
            'invalid token',
            'banned',
            'blocked',
            'suspended',
            'rate limit',
            'too many requests',
            'limit exceeded',
        ];

        foreach ($criticalKeywords as $keyword) {
            if (str_contains($lowerBody, $keyword)) {
                Cache::put('wa_circuit_breaker_tripped', true, now()->addMinutes(30));
                Cache::put('wa_circuit_breaker_reason', "Gateway error: {$keyword} (Status {$statusCode})", now()->addMinutes(30));
                Log::critical("WhatsApp Circuit Breaker tripped: detected '{$keyword}'. Pausing all outgoing WhatsApp notifications for 30 minutes.");
                break;
            }
        }
    }

    /**
     * Track sent count for hourly quota monitoring.
     */
    protected function recordSentMessage(): void
    {
        $hourKey = 'wa_hourly_sent_count_' . now()->format('YmdH');
        $hourCount = Cache::increment($hourKey);
        if ($hourCount === 1) {
            Cache::put($hourKey, 1, now()->addHours(2));
        }

        $dayKey = 'wa_daily_sent_count_' . now()->format('Ymd');
        $dayCount = Cache::increment($dayKey);
        if ($dayCount === 1) {
            Cache::put($dayKey, 1, now()->addHours(26));
        }
    }

    /**
     * Apply Anti-Spam fingerprint and Spintax processing to prevent WhatsApp duplicate message bans.
     */
    protected function applyAntiSpamDecorators(string $message): string
    {
        // 1. Process Spintax if present: e.g. {Halo|Hai|Yth.|Salam}
        // Only match braces that contain at least one pipe '|' to prevent infinite loops on regular {text}
        $maxIterations = 10;
        while ($maxIterations-- > 0 && preg_match('/\{([^{}|]+\|[^{}]+)\}/', $message)) {
            $message = preg_replace_callback('/\{([^{}|]+\|[^{}]+)\}/', function ($matches) {
                $options = explode('|', $matches[1]);
                return $options[array_rand($options)];
            }, $message);
        }

        // 2. Append a subtle unique transaction code & timestamp to ensure 100% unique hash per message
        $uniqueRef = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $timestamp = now()->locale('id')->isoFormat('D MMM Y, HH:mm');

        $footer = "\n\n_Ref: #SB-{$uniqueRef} • {$timestamp} WIB_\n_Notifikasi Otomatis Sistem SIBIMA_";

        return trim($message) . $footer;
    }

    /**
     * Ensure phone number starts with 62 or similar if needed by the provider
     */
    protected function formatPhoneNumber($number)
    {
        // Simple formatting: remove non-numeric
        $number = preg_replace('/[^0-9]/', '', $number);
        
        // If starts with 0, replace with 62
        if (str_starts_with($number, '0')) {
            $number = '62' . substr($number, 1);
        }

        return $number;
    }
}
