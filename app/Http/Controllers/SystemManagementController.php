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

        return view('system-management.index', compact(
            'user',
            'userStats',
            'activePeriod',
            'activeWave',
            'openBugCount',
            'maintenanceConfig',
            'announcementCount',
            'faqCount'
        ));
    }
}
