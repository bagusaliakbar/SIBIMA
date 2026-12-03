<?php

namespace Tests\Feature;

use App\Http\Controllers\ImpersonationController;
use App\Models\User;
use App\Services\SentryReporter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AnalyticsAndSentryIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_analytics_scripts_and_csp_origins_are_disabled_by_default_in_testing(): void
    {
        config([
            'analytics.enabled' => false,
            'analytics.cloudflare.token' => 'cf-token-12345678',
            'analytics.clarity.project_id' => 'clarity1234',
            'analytics.sentry.js_loader_url' => 'https://js.sentry-cdn.com/abcdef123456.min.js',
        ]);

        $response = $this->get(route('login'));
        $response->assertStatus(200);
        $response->assertDontSee('static.cloudflareinsights.com/beacon.min.js', false);
        $response->assertDontSee('www.clarity.ms/tag/', false);
        $response->assertDontSee('js.sentry-cdn.com/abcdef123456.min.js', false);

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString('www.clarity.ms', $csp);
        $this->assertStringNotContainsString('static.cloudflareinsights.com', $csp);
        $this->assertStringNotContainsString('js.sentry-cdn.com', $csp);
    }

    public function test_analytics_scripts_strict_masking_and_dynamic_csp_render_when_enabled(): void
    {
        config([
            'analytics.enabled' => true,
            'analytics.cloudflare.token' => 'cf_token_987654321',
            'analytics.clarity.project_id' => 'sibima99x',
            'analytics.clarity.strict_masking' => true,
            'analytics.sentry.js_loader_url' => 'https://js.sentry-cdn.com/deadbeef1234.min.js',
        ]);

        $student = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'email_verified_at' => now(),
            'email' => 'rahasia.mahasiswa@unsub.ac.id',
        ]);

        $response = $this->actingAs($student)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertSee('data-clarity-mask="true"', false);
        $response->assertSee('static.cloudflareinsights.com/beacon.min.js', false);
        $response->assertSee('cf_token_987654321', false);
        $response->assertSee('www.clarity.ms/tag/', false);
        $response->assertSee('sibima99x', false);
        $response->assertSee('js.sentry-cdn.com/deadbeef1234.min.js', false);
        $response->assertSee('sendDefaultPii: false', false);

        // Dynamic CSP must whitelist only enabled providers
        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('https://static.cloudflareinsights.com', $csp);
        $this->assertStringContainsString('https://www.clarity.ms', $csp);
        $this->assertStringContainsString('https://scripts.clarity.ms', $csp);
        $this->assertStringContainsString('https://js.sentry-cdn.com', $csp);
    }

    public function test_behavior_analytics_are_suppressed_during_impersonation_mode(): void
    {
        config([
            'analytics.enabled' => true,
            'analytics.exclude_impersonation' => true,
            'analytics.cloudflare.token' => 'cf_token_987654321',
            'analytics.clarity.project_id' => 'sibima99x',
            'analytics.sentry.js_loader_url' => 'https://js.sentry-cdn.com/deadbeef1234.min.js',
        ]);

        $student = User::factory()->create([
            'role' => 'mahasiswa',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($student)
            ->withSession([
                ImpersonationController::SESSION_IMPERSONATOR_ID => 999,
                ImpersonationController::SESSION_IMPERSONATOR_NAME => 'Admin Utama',
                ImpersonationController::SESSION_IMPERSONATOR_ROLE => 'admin',
            ])
            ->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertDontSee('static.cloudflareinsights.com/beacon.min.js', false);
        $response->assertDontSee('www.clarity.ms/tag/', false);
        // Sentry JS still reports technical crashes with impersonating tag
        $response->assertSee('js.sentry-cdn.com/deadbeef1234.min.js', false);
        $response->assertSee("impersonating: 'true'", false);
    }

    public function test_behavior_analytics_respect_excluded_roles_and_reject_malformed_ids(): void
    {
        config([
            'analytics.enabled' => true,
            'analytics.exclude_roles' => ['admin'],
            'analytics.cloudflare.token' => 'cf_token_987654321',
            'analytics.clarity.project_id' => 'sibima99x',
        ]);

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));
        $response->assertStatus(200);
        $response->assertDontSee('static.cloudflareinsights.com/beacon.min.js', false);
        $response->assertDontSee('www.clarity.ms/tag/', false);

        // Switch back to guest session before testing /login
        auth()->logout();

        // Malformed script injection attempt in config must be ignored
        config([
            'analytics.exclude_roles' => [],
            'analytics.clarity.project_id' => 'bad"id<script>',
            'analytics.sentry.js_loader_url' => 'https://evil.example.com/sentry.js',
        ]);

        $guestRes = $this->get(route('login'));
        $guestRes->assertStatus(200);
        $guestRes->assertDontSee('www.clarity.ms/tag/', false);
        $guestRes->assertDontSee('evil.example.com', false);

        // Regional EU Sentry CDN loader (js-de.sentry-cdn.com) must be accepted & whitelisted in CSP
        config([
            'analytics.clarity.project_id' => '',
            'analytics.sentry.js_loader_url' => 'https://js-de.sentry-cdn.com/abcdef1234567890abcdef1234567890.min.js',
        ]);

        $euRes = $this->get(route('login'));
        $euRes->assertStatus(200);
        $euRes->assertSee('https://js-de.sentry-cdn.com/abcdef1234567890abcdef1234567890.min.js', false);
        $this->assertStringContainsString('https://js-de.sentry-cdn.com', (string) $euRes->headers->get('Content-Security-Policy'));
    }

    public function test_sentry_reporter_parses_dsn_filters_4xx_sends_valid_envelope_and_deduplicates(): void
    {
        Cache::flush();

        config([
            'analytics.sentry.dsn' => 'https://publickey123@o456789.ingest.us.sentry.io/987654',
            'analytics.sentry.environment' => 'production',
            'analytics.sentry.send_default_pii' => false,
            'analytics.sentry.dedup_seconds' => 60,
        ]);

        $reporter = app(SentryReporter::class);

        $parsed = $reporter->parseDsn();
        $this->assertNotNull($parsed);
        $this->assertSame('https://o456789.ingest.us.sentry.io/api/987654/envelope/', $parsed['endpoint']);
        $this->assertSame('publickey123', $parsed['public_key']);
        $this->assertSame('987654', $parsed['project_id']);

        $this->assertNull($reporter->parseDsn('not-a-valid-dsn'));
        $this->assertNull($reporter->parseDsn('https://key@sentry.io/non-numeric-project'));

        // Non-500 exceptions must NOT be reported
        $this->assertFalse($reporter->shouldReport(ValidationException::withMessages(['field' => 'invalid'])));
        $this->assertFalse($reporter->shouldReport(new AuthenticationException()));
        $this->assertFalse($reporter->shouldReport(new AuthorizationException()));
        $this->assertFalse($reporter->shouldReport(new ModelNotFoundException()));
        $this->assertFalse($reporter->shouldReport(new TokenMismatchException()));
        $this->assertFalse($reporter->shouldReport(new HttpException(404, 'Not Found')));
        $this->assertTrue($reporter->shouldReport(new HttpException(500, 'Server Crash')));
        $this->assertTrue($reporter->shouldReport(new \RuntimeException('DB failure')));

        Http::fake([
            'https://o456789.ingest.us.sentry.io/api/987654/envelope/' => Http::response(['id' => 'ok'], 200),
        ]);

        $exception = new \RuntimeException('Crash for student@unsub.ac.id in mentoring flow');
        $eventId = $reporter->captureException($exception);
        $this->assertNotNull($eventId);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $eventId);

        // Second identical exception within dedup window must be skipped
        $duplicateEventId = $reporter->captureException($exception);
        $this->assertNull($duplicateEventId);

        Http::assertSentCount(1);
        Http::assertSent(function (HttpClientRequest $request) use ($eventId) {
            $authHeader = $request->header('X-Sentry-Auth')[0] ?? '';
            $lines = explode("\n", trim($request->body()));
            if (count($lines) !== 3) {
                return false;
            }
            $envelopeHeader = json_decode($lines[0], true);
            $itemHeader = json_decode($lines[1], true);
            $payload = json_decode($lines[2], true);

            return $request->url() === 'https://o456789.ingest.us.sentry.io/api/987654/envelope/'
                && str_contains($authHeader, 'sentry_version=7')
                && str_contains($authHeader, 'sentry_key=publickey123')
                && ($envelopeHeader['event_id'] ?? null) === $eventId
                && ($itemHeader['length'] ?? 0) === strlen($lines[2])
                && ($payload['platform'] ?? null) === 'php'
                && ($payload['environment'] ?? null) === 'production'
                && str_contains((string) ($payload['exception']['values'][0]['value'] ?? ''), '[email]')
                && !str_contains((string) ($payload['exception']['values'][0]['value'] ?? ''), 'student@unsub.ac.id');
        });
    }

    public function test_artisan_analytics_test_sentry_command_handles_missing_and_valid_dsn(): void
    {
        config(['analytics.sentry.dsn' => '']);
        $this->artisan('analytics:test-sentry')->assertExitCode(1);

        config(['analytics.sentry.dsn' => 'https://pubkey999@o123.ingest.sentry.io/555']);
        Http::fake([
            'https://o123.ingest.sentry.io/api/555/envelope/' => Http::response(['id' => 'ok'], 200),
        ]);

        $this->artisan('analytics:test-sentry')
            ->expectsOutputToContain('Berhasil! Event terkirim ke Sentry')
            ->assertExitCode(0);
    }
}
