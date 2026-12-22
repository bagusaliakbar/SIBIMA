@php
    $analyticsEnabled = (bool) config('analytics.enabled', false);
    $isImpersonating = (bool) config('analytics.exclude_impersonation', true)
        && \App\Http\Controllers\ImpersonationController::isImpersonating();
    $currentRole = strtolower((string) (auth()->user()?->role ?? 'guest'));
    $excludedRoles = (array) config('analytics.exclude_roles', []);
    $isRoleExcluded = in_array($currentRole, $excludedRoles, true);

    $canTrackBehavior = $analyticsEnabled && !$isImpersonating && !$isRoleExcluded;

    $rawCfToken = trim((string) config('analytics.cloudflare.token', ''));
    $cfToken = preg_match('/^[a-zA-Z0-9_-]{8,128}$/', $rawCfToken) ? $rawCfToken : '';

    $rawClarityId = trim((string) config('analytics.clarity.project_id', ''));
    $clarityProjectId = preg_match('/^[a-zA-Z0-9_-]{4,64}$/', $rawClarityId) ? $rawClarityId : '';

    $rawSentryLoader = trim((string) config('analytics.sentry.js_loader_url', ''));
    $sentryJsLoader = preg_match('#^https://(js(?:-[a-z]{2})?|browser)\.sentry-cdn\.com/[a-zA-Z0-9._/\-]+$#i', $rawSentryLoader)
        ? $rawSentryLoader
        : '';

    $appVersion = (string) config('changelog.current_version', 'v3.0.0');
    $sentryEnv = (string) config('analytics.sentry.environment', app()->environment());
    $sentryRelease = trim((string) config('analytics.sentry.release', '')) ?: ('sibima@' . ltrim($appVersion, 'v'));
@endphp

@if($canTrackBehavior && $cfToken !== '')
    <!-- Cloudflare Web Analytics -->
    <script defer src="https://static.cloudflareinsights.com/beacon.min.js" data-cf-beacon='{"token": "{{ $cfToken }}"}'></script>
@endif

@if($canTrackBehavior && $clarityProjectId !== '')
    <!-- Microsoft Clarity (UX Heatmap & Session Replay — Strict PII Masking) -->
    <script type="text/javascript">
        (function(c,l,a,r,i,t,y){
            c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
            t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
            y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
        })(window, document, "clarity", "script", @js($clarityProjectId));
        if (typeof window.clarity === 'function') {
            window.clarity('set', 'role', @js($currentRole));
            window.clarity('set', 'app_version', @js($appVersion));
        }
    </script>
@endif

@if($analyticsEnabled && $sentryJsLoader !== '')
    <!-- Sentry Browser JS Error Monitoring (Privacy-Safe, No PII) -->
    <script>
        window.sentryOnLoad = function () {
            if (typeof window.Sentry !== 'undefined' && typeof window.Sentry.init === 'function') {
                window.Sentry.init({
                    environment: @js($sentryEnv),
                    release: @js($sentryRelease),
                    sendDefaultPii: false,
                    denyUrls: [
                        /^chrome-extension:\/\//i,
                        /^moz-extension:\/\//i,
                        /^safari-extension:\/\//i,
                        /^safari-web-extension:\/\//i
                    ],
                    ignoreErrors: [
                        'The play method is not allowed by the user agent',
                        'play() failed because the user didn\'t interact',
                        'ResizeObserver loop limit exceeded',
                        'ResizeObserver loop completed with undelivered notifications'
                    ],
                    initialScope: {
                        tags: {
                            app: 'sibima',
                            app_version: @js($appVersion),
                            user_role: @js($currentRole),
                            impersonating: @js($isImpersonating ? 'true' : 'false')
                        }
                    }
                });
            }
        };
    </script>
    <script src="{{ $sentryJsLoader }}" crossorigin="anonymous" defer></script>
@endif
