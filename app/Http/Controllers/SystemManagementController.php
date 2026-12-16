<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\Announcement;
use App\Models\BugReport;
use App\Models\Faq;
use App\Models\Setting;
use App\Models\User;
use App\Models\Wave;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SystemManagementController extends Controller
{
    /**
     * Tampilkan halaman dashboard Manajemen Sistem khusus Admin & Kaprodi.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $userStats = [
            'total' => 0,
            'active' => 0,
            'mahasiswa' => 0,
            'dosen' => 0,
            'mitra' => 0,
            'kaprodi' => 0,
            'admin' => 0,
        ];

        try {
            if (Schema::hasTable('users')) {
                $roleCounts = User::selectRaw('role, COUNT(*) as total')
                    ->groupBy('role')
                    ->pluck('total', 'role');

                $userStats['total'] = User::count();
                $userStats['active'] = User::where('is_active', true)->count();
                $userStats['mahasiswa'] = (int) ($roleCounts['mahasiswa'] ?? 0);
                $userStats['dosen'] = (int) ($roleCounts['dosen'] ?? 0);
                $userStats['mitra'] = (int) ($roleCounts['mitra'] ?? 0);
                $userStats['kaprodi'] = (int) ($roleCounts['kaprodi'] ?? 0);
                $userStats['admin'] = (int) ($roleCounts['admin'] ?? 0);
            }
        } catch (\Throwable $e) {
            // Fallback safe stats
        }

        $activePeriod = null;
        try {
            $activePeriod = AcademicPeriod::active();
        } catch (\Throwable $e) {
            $activePeriod = null;
        }

        $activeWave = null;
        try {
            if (Schema::hasTable('waves')) {
                $activeWave = Wave::where('is_active', true)->first();
            }
        } catch (\Throwable $e) {
            $activeWave = null;
        }

        $openBugCount = 0;
        try {
            if (Schema::hasTable('bug_reports')) {
                $openBugCount = BugReport::where('status', 'open')->count();
            }
        } catch (\Throwable $e) {
            $openBugCount = 0;
        }

        $maintenanceConfig = [
            'enabled' => false,
            'mode' => 'banner',
            'target' => 'both',
        ];
        try {
            $maintenanceConfig = Setting::getMaintenanceConfig();
        } catch (\Throwable $e) {
            // Fallback safe defaults
        }

        $announcementCount = 0;
        try {
            if (Schema::hasTable('announcements')) {
                $announcementCount = Announcement::count();
            }
        } catch (\Throwable $e) {
            $announcementCount = 0;
        }

        $faqCount = 0;
        try {
            if (Schema::hasTable('faqs')) {
                $faqCount = Faq::count();
            }
        } catch (\Throwable $e) {
            $faqCount = 0;
        }

        $onlineSnapshot = $this->buildOnlineUsersPayload($user);

        return view('system-management.index', compact(
            'user',
            'userStats',
            'activePeriod',
            'activeWave',
            'openBugCount',
            'maintenanceConfig',
            'announcementCount',
            'faqCount',
            'onlineSnapshot'
        ));
    }

    /**
     * Endpoint JSON untuk pemantauan pengguna yang sedang online secara real-time.
     */
    public function onlineUsers(Request $request)
    {
        return response()->json($this->buildOnlineUsersPayload($request->user()));
    }

    private function buildOnlineUsersPayload(?User $viewer): array
    {
        $roleLabels = [
            'mahasiswa' => 'Mahasiswa',
            'dosen' => 'Dosen',
            'mitra' => 'Mitra',
            'kaprodi' => 'Kaprodi',
            'admin' => 'Admin',
        ];

        $byRole = [
            'mahasiswa' => 0,
            'dosen' => 0,
            'mitra' => 0,
            'kaprodi' => 0,
            'admin' => 0,
        ];

        try {
            $onlineUsers = User::getOnlineUsers(true);
            $index = Cache::get(User::ONLINE_INDEX_CACHE_KEY, []);
            if (! is_array($index)) {
                $index = [];
            }

            $onlineIds = $onlineUsers->pluck('id')->all();
            $lastLogins = $onlineIds !== []
                ? User::whereIn('id', $onlineIds)->pluck('last_login_at', 'id')
                : collect();

            $now = now()->timestamp;

            $mapped = $onlineUsers->map(function (User $u) use ($index, $lastLogins, $now, $viewer, $roleLabels, &$byRole) {
                $role = (string) $u->role;
                if (array_key_exists($role, $byRole)) {
                    $byRole[$role]++;
                }

                $expiresAt = isset($index[$u->id]) && is_numeric($index[$u->id]) ? (int) $index[$u->id] : ($now + 180);
                $lastActiveSeconds = max(0, $now - ($expiresAt - 180));

                if ($lastActiveSeconds < 30) {
                    $lastActiveLabel = 'Baru saja';
                } elseif ($lastActiveSeconds < 60) {
                    $lastActiveLabel = $lastActiveSeconds . ' dtk lalu';
                } else {
                    $lastActiveLabel = max(1, (int) floor($lastActiveSeconds / 60)) . ' mnt lalu';
                }

                $lastLoginRaw = $lastLogins[$u->id] ?? null;
                $lastLoginLabel = $lastLoginRaw
                    ? Carbon::parse($lastLoginRaw)->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d M H:i')
                    : '-';

                $parts = preg_split('/\s+/', trim((string) $u->name)) ?: [];
                $initials = collect($parts)
                    ->filter()
                    ->take(2)
                    ->map(fn (string $p) => mb_strtoupper(mb_substr($p, 0, 1)))
                    ->implode('') ?: 'U';

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'identifier' => $u->identifier,
                    'email' => $u->email,
                    'role' => $role,
                    'role_label' => $roleLabels[$role] ?? ucfirst($role),
                    'initials' => $initials,
                    'avatar_url' => $u->avatar_url,
                    'last_active_seconds' => $lastActiveSeconds,
                    'last_active_label' => $lastActiveLabel,
                    'last_login_label' => $lastLoginLabel,
                    'is_self' => $viewer !== null && (int) $viewer->id === (int) $u->id,
                    'manage_url' => route('users.index', ['search' => $u->identifier ?: $u->name]),
                ];
            })->sort(function (array $a, array $b) {
                if ($a['last_active_seconds'] !== $b['last_active_seconds']) {
                    return $a['last_active_seconds'] <=> $b['last_active_seconds'];
                }

                return strcasecmp($a['name'], $b['name']);
            })->values()->all();

            return [
                'total' => count($mapped),
                'by_role' => $byRole,
                'users' => $mapped,
                'updated_at' => now()->timezone(config('app.timezone', 'Asia/Jakarta'))->format('H:i:s'),
            ];
        } catch (\Throwable $e) {
            return [
                'total' => 0,
                'by_role' => $byRole,
                'users' => [],
                'updated_at' => now()->timezone(config('app.timezone', 'Asia/Jakarta'))->format('H:i:s'),
            ];
        }
    }
}
