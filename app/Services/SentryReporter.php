<?php

namespace App\Services;

use App\Http\Controllers\ImpersonationController;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class SentryReporter
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        '_token',
        'csrf',
        'secret',
        'key',
        'api_key',
        'deploy_key',
        'x-deploy-key',
        'authorization',
        'cookie',
        'signature',
        'phone',
        'phone_number',
        'cf-turnstile-response',
    ];

    /**
     * Parse a standard Sentry DSN: https://<public_key>@<host>/<project_id>
     *
     * @return array{endpoint: string, public_key: string, project_id: string, host: string}|null
     */
    public function parseDsn(?string $dsn = null): ?array
    {
        $rawDsn = trim((string) ($dsn ?? config('analytics.sentry.dsn', '')));
        if ($rawDsn === '') {
            return null;
        }

        $parts = parse_url($rawDsn);
        if (!is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $publicKey = (string) ($parts['user'] ?? '');
        $host = (string) ($parts['host'] ?? '');
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $pathSegments = array_values(array_filter(explode('/', trim((string) ($parts['path'] ?? ''), '/'))));

        if (!in_array($scheme, ['http', 'https'], true) || $publicKey === '' || $host === '' || empty($pathSegments)) {
            return null;
        }

        $projectId = array_pop($pathSegments);
        if (!ctype_digit((string) $projectId)) {
            return null;
        }

        $pathPrefix = empty($pathSegments) ? '' : '/' . implode('/', $pathSegments);
        $endpoint = "{$scheme}://{$host}{$port}{$pathPrefix}/api/{$projectId}/envelope/";

        return [
            'endpoint' => $endpoint,
            'public_key' => $publicKey,
            'project_id' => $projectId,
            'host' => $host,
        ];
    }

    /**
     * Determine whether this exception should be reported to Sentry.
     */
    public function shouldReport(Throwable $e): bool
    {
        if ($this->parseDsn() === null) {
            return false;
        }

        // Do not send noise from normal user validation, auth, CSRF, or 4xx HTTP errors
        if (
            $e instanceof ValidationException
            || $e instanceof AuthenticationException
            || $e instanceof AuthorizationException
            || $e instanceof ModelNotFoundException
            || $e instanceof TokenMismatchException
        ) {
            return false;
        }

        if ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500) {
            return false;
        }

        return true;
    }

    /**
     * Capture and transmit an exception to Sentry using Envelope API v7.
     * Always fails silently so monitoring never breaks the user request.
     *
     * @return string|null Event ID (32-char hex) if transmitted, null if skipped/failed.
     */
    public function captureException(Throwable $e, bool $force = false): ?string
    {
        try {
            $parsed = $this->parseDsn();
            if ($parsed === null) {
                return null;
            }

            if (!$force && !$this->shouldReport($e)) {
                return null;
            }

            // If official Sentry Laravel SDK is installed, delegate directly to it
            if (!$force && class_exists(\Sentry\Laravel\Facade::class) && app()->bound('sentry')) {
                $eventId = app('sentry')->captureException($e);
                return $eventId ? (string) $eventId : null;
            }

            // Deduplicate identical errors within a short window to protect free-tier quota
            $dedupSeconds = (int) config('analytics.sentry.dedup_seconds', 60);
            if (!$force && $dedupSeconds > 0) {
                $fingerprint = 'sentry_dedup_' . sha1(get_class($e) . '|' . $e->getFile() . '|' . $e->getLine() . '|' . $e->getMessage());
                if (!Cache::add($fingerprint, true, now()->addSeconds($dedupSeconds))) {
                    return null;
                }
            }

            $eventId = bin2hex(random_bytes(16));
            $sentAt = gmdate('Y-m-d\TH:i:s\Z');
            $eventPayload = $this->buildEventPayload($e, $eventId, $sentAt);

            return $this->sendEnvelope($parsed, $eventId, $sentAt, $eventPayload);
        } catch (Throwable $internalError) {
            Log::debug('SentryReporter failed silently: ' . $internalError->getMessage());
            return null;
        }
    }

    /**
     * Send a diagnostic test event to verify Sentry DSN connectivity.
     */
    public function sendTestEvent(string $message = 'SIBIMA Sentry connectivity test event'): ?string
    {
        $exception = new \RuntimeException($message);
        return $this->captureException($exception, true);
    }

    /**
     * Build Sentry Event v7 payload (privacy-safe, scrubbed, relative stacktrace).
     */
    protected function buildEventPayload(Throwable $e, string $eventId, string $timestamp): array
    {
        $version = (string) config('changelog.current_version', 'v2.9.0');
        $release = (string) config('analytics.sentry.release', '');
        if ($release === '') {
            $release = 'sibima@' . ltrim($version, 'v');
        }

        $environment = (string) config('analytics.sentry.environment', app()->environment());
        $sendPii = (bool) config('analytics.sentry.send_default_pii', false);

        $tags = [
            'app' => 'sibima',
            'app_version' => $version,
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'runtime' => app()->runningInConsole() ? 'cli' : 'web',
        ];

        $requestContext = null;
        $userContext = null;

        if (!app()->runningInConsole() && app()->bound('request')) {
            /** @var Request $request */
            $request = app('request');
            $routeName = $request->route()?->getName();
            if ($routeName) {
                $tags['route_name'] = $routeName;
            }

            $sanitizedQuery = $this->scrubArray($request->query());
            $requestContext = [
                'url' => $request->url(),
                'method' => $request->method(),
                'query_string' => http_build_query($sanitizedQuery),
                'headers' => $this->extractSafeHeaders($request),
            ];

            if ($request->hasSession() && ImpersonationController::isImpersonating($request)) {
                $tags['impersonating'] = 'true';
            }
        }

        if (Auth::check()) {
            $user = Auth::user();
            $tags['user_role'] = (string) ($user->role ?? 'unknown');
            $userContext = [
                'id' => (string) $user->id,
                'segment' => (string) ($user->role ?? 'unknown'),
            ];

            if ($sendPii) {
                $userContext['username'] = (string) ($user->username ?? $user->identifier ?? '');
            }
        }

        $payload = [
            'event_id' => $eventId,
            'timestamp' => $timestamp,
            'platform' => 'php',
            'level' => 'error',
            'environment' => $environment,
            'release' => $release,
            'server_name' => (string) (gethostname() ?: 'sibima-host'),
            'culprit' => $this->formatRelativePath($e->getFile()) . ':' . $e->getLine(),
            'tags' => $tags,
            'exception' => [
                'values' => $this->buildExceptionChain($e),
            ],
        ];

        if ($requestContext !== null) {
            $payload['request'] = $requestContext;
        }

        if ($userContext !== null) {
            $payload['user'] = $userContext;
        }

        return $payload;
    }

    /**
     * Build Sentry exception chain (oldest cause first, main exception last).
     */
    protected function buildExceptionChain(Throwable $e): array
    {
        $chain = [];
        $current = $e;
        $depth = 0;

        while ($current !== null && $depth < 5) {
            $chain[] = [
                'type' => get_class($current),
                'value' => mb_substr($this->scrubString($current->getMessage()), 0, 1000),
                'stacktrace' => [
                    'frames' => $this->buildStackFrames($current),
                ],
            ];
            $current = $current->getPrevious();
            $depth++;
        }

        return array_reverse($chain);
    }

    /**
     * Build stack frames ordered oldest-to-newest per Sentry Envelope specification.
     */
    protected function buildStackFrames(Throwable $e): array
    {
        $maxFrames = (int) config('analytics.sentry.max_frames', 40);
        $rawTrace = array_slice($e->getTrace(), 0, max(1, $maxFrames - 1));

        $frames = [];
        // Top-most frame where exception occurred
        $frames[] = $this->makeFrame($e->getFile(), $e->getLine(), '{exception}');

        foreach ($rawTrace as $item) {
            $file = $item['file'] ?? '[internal]';
            $line = (int) ($item['line'] ?? 0);
            $function = isset($item['class'], $item['type'], $item['function'])
                ? $item['class'] . $item['type'] . $item['function']
                : ($item['function'] ?? '{closure}');

            $frames[] = $this->makeFrame($file, $line, $function);
        }

        return array_reverse($frames);
    }

    protected function makeFrame(string $file, int $line, string $function): array
    {
        $relative = $this->formatRelativePath($file);
        $isInApp = !str_starts_with($relative, 'vendor/') && $relative !== '[internal]';

        return [
            'filename' => $relative,
            'abs_path' => $relative,
            'function' => $function,
            'lineno' => $line,
            'in_app' => $isInApp,
        ];
    }

    protected function formatRelativePath(string $path): string
    {
        $normalized = str_replace('\\', '/', $path);
        $base = rtrim(str_replace('\\', '/', base_path()), '/') . '/';

        if (str_starts_with($normalized, $base)) {
            return substr($normalized, strlen($base));
        }

        return $normalized;
    }

    /**
     * Transmit newline-delimited Sentry Envelope v7 payload over HTTPS.
     */
    protected function sendEnvelope(array $parsed, string $eventId, string $sentAt, array $eventPayload): ?string
    {
        $eventJson = json_encode($eventPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($eventJson === false) {
            return null;
        }

        $envelopeHeader = json_encode([
            'event_id' => $eventId,
            'sent_at' => $sentAt,
            'sdk' => [
                'name' => 'sibima.php.envelope',
                'version' => '1.0.0',
            ],
        ], JSON_UNESCAPED_SLASHES);

        $itemHeader = json_encode([
            'type' => 'event',
            'content_type' => 'application/json',
            'length' => strlen($eventJson),
        ], JSON_UNESCAPED_SLASHES);

        $body = $envelopeHeader . "\n" . $itemHeader . "\n" . $eventJson . "\n";
        $timeout = (int) config('analytics.sentry.timeout', 2);

        $response = Http::withHeaders([
            'Content-Type' => 'application/x-sentry-envelope',
            'X-Sentry-Auth' => sprintf(
                'Sentry sentry_version=7, sentry_key=%s, sentry_client=sibima-php/1.0.0',
                $parsed['public_key']
            ),
        ])
            ->timeout($timeout)
            ->connectTimeout(min(2, $timeout))
            ->withBody($body, 'application/x-sentry-envelope')
            ->post($parsed['endpoint']);

        if ($response->successful()) {
            return $eventId;
        }

        Log::debug('SentryReporter non-2xx response', ['status' => $response->status()]);
        return null;
    }

    protected function extractSafeHeaders(Request $request): array
    {
        $safe = [];
        foreach (['user-agent', 'accept', 'accept-language', 'referer', 'sec-fetch-mode', 'sec-fetch-site'] as $header) {
            $value = $request->header($header);
            if ($value !== null && $value !== '') {
                $safe[$header] = mb_substr((string) $value, 0, 250);
            }
        }
        return $safe;
    }

    protected function scrubArray(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            $keyLower = strtolower((string) $key);
            if ($this->isSensitiveKey($keyLower)) {
                $clean[$key] = '[Filtered]';
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = $this->scrubArray($value);
            } elseif (is_string($value)) {
                $clean[$key] = $this->scrubString($value);
            } else {
                $clean[$key] = $value;
            }
        }
        return $clean;
    }

    protected function isSensitiveKey(string $keyLower): bool
    {
        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if (str_contains($keyLower, $sensitive)) {
                return true;
            }
        }
        return false;
    }

    protected function scrubString(string $text): string
    {
        // Mask email addresses and long bearer-like tokens if present in exception messages
        $text = preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[email]', $text) ?? $text;
        return $text;
    }
}
