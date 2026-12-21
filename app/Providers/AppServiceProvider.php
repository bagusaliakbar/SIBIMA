<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::useTailwind();

        if (request()->server('HTTP_X_FORWARDED_PROTO') === 'https' || request()->isSecure() || app()->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        View::composer(['layouts.partials.sidebar', 'layouts.partials.topbar'], function ($view) {
            $request = request();
            $systemRoutes = [
                'system-management.*',
                'admin.academic-periods.*',
                'users.*',
                'announcements.*',
                'faqs.manage',
                'waves.*',
                'admin.letter-settings.*',
                'wa-templates.*',
                'wa-broadcasts.*',
                'admin.maintenance.*',
                'admin.backups.*',
                'admin.logs*',
                'admin.bug-reports.*',
            ];

            $sharedRoutes = [
                'profile.*',
                'chat.*',
                'calendar.*',
                'repositories.*',
                'guidance-documents.*',
                'faqs.index',
                'notifications.*',
            ];

            $resolvedActiveModule = 'skripsi';

            $isManager = in_array($request->user()?->role, ['admin', 'kaprodi'], true);

            if ($isManager && ($request->routeIs('perwalian.map.*') || $request->routeIs('perwalian.analytics.*') || $request->routeIs('perwalian.monitoring.*') || $request->routeIs('mbkm.analytics.*') || $request->routeIs('alumni.analytics'))) {
                $resolvedActiveModule = 'executive';
                if ($request->hasSession()) {
                    $request->session()->put('active_module', 'executive');
                }
            } elseif ($request->routeIs('perwalian.*') && ! $request->routeIs('perwalian.neo-feeder.*')) {
                $resolvedActiveModule = 'perwalian';
                if ($request->hasSession()) {
                    $request->session()->put('active_module', 'perwalian');
                }
            } elseif ($request->routeIs('perwalian.neo-feeder.*')) {
                $candidate = $request->hasSession()
                    ? ($request->session()->get('active_module') ?? $request->cookie('sibima_last_module'))
                    : $request->cookie('sibima_last_module');
                $resolvedActiveModule = $candidate === 'sistem' ? 'sistem' : 'perwalian';
                if ($request->hasSession()) {
                    $request->session()->put('active_module', $resolvedActiveModule);
                }
            } elseif ($request->routeIs('mbkm.*')) {
                $resolvedActiveModule = 'mbkm';
                if ($request->hasSession()) {
                    $request->session()->put('active_module', 'mbkm');
                }
            } elseif ($request->routeIs('capstone.*')) {
                $resolvedActiveModule = 'capstone';
                if ($request->hasSession()) {
                    $request->session()->put('active_module', 'capstone');
                }
            } elseif ($request->routeIs('executive.*') || $request->routeIs('analytics.*') || $request->routeIs('monitoring.advanced-reporting') || $request->routeIs('monitoring.critical') || $request->routeIs('monitoring.weekly') || $request->routeIs('monitoring.activity*') || $request->routeIs('monitoring.uncompleted-mentoring*') || $request->routeIs('theses.unsubmitted-students*')) {
                $resolvedActiveModule = 'executive';
                if ($request->hasSession()) {
                    $request->session()->put('active_module', 'executive');
                }
            } elseif ($request->routeIs('alumni.*')) {
                $resolvedActiveModule = 'alumni';
                if ($request->hasSession()) {
                    $request->session()->put('active_module', 'alumni');
                }
            } elseif ($request->routeIs('tracer-study.*')) {
                $resolvedActiveModule = 'tracer_study';
                if ($request->hasSession()) {
                    $request->session()->put('active_module', 'tracer_study');
                }
            } elseif ($request->routeIs(...$systemRoutes)) {
                $resolvedActiveModule = 'sistem';
                if ($request->hasSession()) {
                    $request->session()->put('active_module', 'sistem');
                }
            } elseif ($request->routeIs(...$sharedRoutes)) {
                $candidate = $request->hasSession()
                    ? ($request->session()->get('active_module') ?? $request->cookie('sibima_last_module'))
                    : $request->cookie('sibima_last_module');
                $configured = config("modules.items.{$candidate}");
                $role = Auth::user()?->role ?? 'mahasiswa';

                if (
                    is_string($candidate)
                    && is_array($configured)
                    && ($configured['is_available'] ?? false)
                    && in_array($role, $configured['roles'] ?? [], true)
                ) {
                    $resolvedActiveModule = $candidate;
                }
            } else {
                if ($request->hasSession()) {
                    $request->session()->put('active_module', 'skripsi');
                }
            }

            $view->with('resolvedActiveModule', $resolvedActiveModule);
        });
    }
}
