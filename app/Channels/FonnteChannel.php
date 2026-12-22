<?php

namespace App\Channels;

use App\Models\Setting;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FonnteChannel
{
    /**
     * Send the given notification.
     *
     * @param  mixed  $notifiable
     * @param  Notification  $notification
     * @return void
     */
    public function send($notifiable, Notification $notification)
    {
        // 1. Check if WhatsApp notifications are globally enabled by Admin
        if (! Setting::isWhatsAppEnabled()) {
            Log::info('FonnteChannel: WhatsApp notifications are globally disabled by Admin. Skipped.');
            return;
        }

        // 2. Check Circuit Breaker (if tripped due to recent bans/gateway disconnections)
        if (Setting::isWhatsAppCircuitTripped()) {
            $reason = Setting::getWhatsAppCircuitReason() ?? 'Gateway WhatsApp sedang dijeda sementara karena kendala teknis.';
            Log::warning("FonnteChannel: Message skipped because Circuit Breaker is active ({$reason}).");
            return;
        }

        // 3. Get the phone number from the notifiable model
        if (! method_exists($notifiable, 'routeNotificationForFonnte')) {
            return;
        }

        $target = $notifiable->routeNotificationForFonnte($notification);

        if (! $target) {
            return;
        }

        // 4. Get the message content from the notification
        if (! method_exists($notification, 'toFonnte')) {
            return;
        }

        $message = $notification->toFonnte($notifiable);

        // If message is empty (e.g. specific template is disabled via WaTemplate::parse), skip gracefully
        if (empty($message)) {
            return;
        }

        $token = config('services.whatsapp.token') ?? env('WHATSAPP_TOKEN');
        $baseUrl = config('services.whatsapp.base_url', 'https://api.fonnte.com/send');
        
        if (empty($token)) {
            Log::warning('Fonnte API token is not configured. WhatsApp message not sent.');
            return;
        }

        // Apply Anti-Spam decorator: spintax parsing and unique fingerprint
        $decoratedMessage = $this->applyAntiSpamDecorators($message);

        // Use notification's explicit Fonnte schedule timestamp if provided (keeps long birthday pacing isolated from urgent queue)
        $customSchedule = method_exists($notification, 'fonnteScheduleTimestamp')
            ? $notification->fonnteScheduleTimestamp()
            : null;
        $slot = ($customSchedule !== null && $customSchedule > 0)
            ? ['schedule' => $customSchedule]
            : $this->reserveNextDispatchSlot();
        $typing = (bool) config('services.whatsapp.typing', true);

        try {
            $response = Http::withHeaders([
                'Authorization' => $token,
            ])->timeout(20)->post($baseUrl, [
                'target' => $target,
                'message' => $decoratedMessage,
                'schedule' => $slot['schedule'],
                'delay' => '2-5',
                'typing' => $typing,
                'countryCode' => '62',
            ]);

            $body = $response->body();
            $json = $response->successful() ? $response->json() : null;

            if (! $response->successful() || (is_array($json) && array_key_exists('status', $json) && $json['status'] === false)) {
                Log::error('Fonnte API Error: ' . $body);
                $this->checkAndTripCircuitBreaker($response->status(), $body);
            } else {
                $this->recordSentMessage();
            }
        } catch (\Exception $e) {
            Log::error('Fonnte Channel Exception: ' . $e->getMessage());
        }
    }

    /**
     * Reserve a sequential staggered Unix timestamp slot for Fonnte's `schedule` parameter.
     *
     * @return array{schedule: int, delay: int}
     */
    protected function reserveNextDispatchSlot(int $minInterval = 15, int $maxInterval = 30): array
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

                // Add a 3-5 minute cooling-off pause every 15 consecutive messages
                if ($batchCount > 0 && $batchCount % 15 === 0) {
                    $interval += rand(180, 300);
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
        return $this->reserveNextDispatchSlot()['delay'];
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
                // Trip circuit breaker for 30 minutes to protect gateway & avoid cascading errors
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
        $key = 'wa_hourly_sent_count_' . now()->format('YmdH');
        $count = Cache::increment($key);
        if ($count === 1) {
            Cache::put($key, 1, now()->addHours(2));
        }

        if ($count > 80) {
            Log::warning("WhatsApp safety limit: {$count} messages sent in current hour.");
        }
    }

    /**
     * Apply Anti-Spam fingerprint and Spintax processing to prevent WhatsApp duplicate message bans.
     */
    protected function applyAntiSpamDecorators(string $message): string
    {
        // 1. Process Spintax if present: e.g. {Halo|Hai|Yth.|Salam}
        $maxLoops = 10;
        $loopCount = 0;
        while ($loopCount < $maxLoops && preg_match('/\{([^{}|]+\|[^{}]+)\}/', $message)) {
            $message = preg_replace_callback('/\{([^{}|]+\|[^{}]+)\}/', function ($matches) {
                $options = explode('|', $matches[1]);
                return $options[array_rand($options)];
            }, $message);
            $loopCount++;
        }

        // 2. Append a subtle unique transaction code & timestamp to ensure 100% unique hash per message
        $uniqueRef = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $timestamp = now()->locale('id')->isoFormat('D MMM Y, HH:mm');

        $footer = "\n\n_Ref: #SB-{$uniqueRef} • {$timestamp} WIB_\n_Notifikasi Otomatis Sistem SIBIMA_";

        return trim($message) . $footer;
    }
}
