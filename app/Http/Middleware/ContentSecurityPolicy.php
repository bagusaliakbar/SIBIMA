<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ContentSecurityPolicy
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Standard defensive HTTP security headers
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(self)');
        if (app()->environment('production') && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Only add CSP to responses that are actually returning HTML
        if ($response->headers->get('Content-Type') && str_contains($response->headers->get('Content-Type'), 'text/html')) {
            $isLocal = app()->environment('local', 'testing');
            $localDevOrigins = $isLocal ? ' http://localhost:* http://127.0.0.1:* http://[::1]:* ws://localhost:* ws://127.0.0.1:*' : '';

            $analyticsScriptOrigins = [];
            if (config('analytics.enabled', false)) {
                $cfToken = trim((string) config('analytics.cloudflare.token', ''));
                $cfAutoInject = (bool) config('analytics.cloudflare.auto_inject_csp', true);
                if ($cfToken !== '' || $cfAutoInject) {
                    $analyticsScriptOrigins[] = 'https://static.cloudflareinsights.com';
                }

                $clarityId = trim((string) config('analytics.clarity.project_id', ''));
                if ($clarityId !== '' && preg_match('/^[a-zA-Z0-9_-]{4,64}$/', $clarityId)) {
                    $analyticsScriptOrigins[] = 'https://www.clarity.ms';
                    $analyticsScriptOrigins[] = 'https://scripts.clarity.ms';
                }

                $sentryLoader = trim((string) config('analytics.sentry.js_loader_url', ''));
                if ($sentryLoader !== '' && preg_match('#^https://(js(?:-[a-z]{2})?|browser)\.sentry-cdn\.com/#i', $sentryLoader, $sentryMatch)) {
                    $sentryHost = strtolower($sentryMatch[1]) . '.sentry-cdn.com';
                    $analyticsScriptOrigins[] = 'https://' . $sentryHost;
                    $analyticsScriptOrigins[] = 'https://browser.sentry-cdn.com';
                }
            }
            $extraScriptSrc = empty($analyticsScriptOrigins) ? '' : ' ' . implode(' ', array_unique($analyticsScriptOrigins));

            $csp = [
                "default-src 'self' https: data: blob:{$localDevOrigins}",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://challenges.cloudflare.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net{$extraScriptSrc} data: blob:{$localDevOrigins}",
                "style-src 'self' 'unsafe-inline' https://fonts.bunny.net https://cdnjs.cloudflare.com https://cdn.jsdelivr.net data: blob:{$localDevOrigins}",
                "img-src 'self' data: blob: https:{$localDevOrigins}",
                "font-src 'self' data: https://fonts.bunny.net https://cdnjs.cloudflare.com{$localDevOrigins}",
                "connect-src 'self' https: wss: ws:{$localDevOrigins}",
                "worker-src 'self' blob:",
                "frame-src 'self' https://challenges.cloudflare.com https://drive.google.com https://docs.google.com blob: data:",
                "frame-ancestors 'self'",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
            ];

            $response->headers->set('Content-Security-Policy', implode('; ', $csp));
        }

        return $response;
    }
}
