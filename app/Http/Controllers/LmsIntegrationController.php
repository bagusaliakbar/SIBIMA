<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\ActivityLog;
use App\Services\MoodleLmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LmsIntegrationController extends Controller
{
    private function authorizeManager(): void
    {
        if (! in_array(Auth::user()?->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }
    }

    public function index(Request $request, MoodleLmsService $lmsService)
    {
        $this->authorizeManager();
        $request->session()->put('active_module', 'sistem');

        $config = $lmsService->getConfig();
        $periods = AcademicPeriod::orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();
        $activePeriod = AcademicPeriod::activeFor('perwalian') ?? $periods->first();

        return view('system-management.lms', compact('config', 'periods', 'activePeriod'));
    }

    public function update(Request $request, MoodleLmsService $lmsService)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'lms_url' => ['required', 'url', 'max:255'],
            'lms_service' => ['required', 'string', 'max:100'],
            'lms_token' => ['nullable', 'string', 'max:255'],
            'lms_category_id' => ['nullable', 'integer', 'min:1'],
            'lms_enabled' => ['nullable', 'boolean'],
            'clear_token' => ['nullable', 'boolean'],
        ]);

        $lmsService->saveConfig([
            'url' => $validated['lms_url'],
            'service' => $validated['lms_service'],
            'token' => $validated['lms_token'] ?? null,
            'category_id' => $validated['lms_category_id'] ?? null,
            'enabled' => $request->boolean('lms_enabled'),
            'clear_token' => $request->boolean('clear_token'),
        ]);

        ActivityLog::log(
            'Perbarui Pengaturan LMS Unsub',
            'Memperbarui konfigurasi integrasi API Moodle LMS Universitas Subang.',
            'Sistem',
            null,
            [
                'url' => rtrim(trim($validated['lms_url']), '/'),
                'service' => trim($validated['lms_service']),
                'enabled' => $request->boolean('lms_enabled') ? 'Aktif' : 'Nonaktif',
                'token_updated' => ! empty($validated['lms_token']) ? 'Ya' : ($request->boolean('clear_token') ? 'Dihapus' : 'Tidak diubah'),
            ]
        );

        return redirect()->route('system-management.lms.index')
            ->with('success', 'Konfigurasi integrasi LMS Universitas Subang berhasil disimpan.');
    }

    public function generateToken(Request $request, MoodleLmsService $lmsService)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'lms_url' => ['required', 'url', 'max:255'],
            'lms_service' => ['required', 'string', 'max:100'],
            'moodle_username' => ['required', 'string', 'max:150'],
            'moodle_password' => ['required', 'string', 'max:255'],
        ]);

        try {
            $result = $lmsService->requestTokenWithCredentials(
                $validated['lms_url'],
                $validated['moodle_username'],
                $validated['moodle_password'],
                $validated['lms_service']
            );

            $current = $lmsService->getConfig();
            $lmsService->saveConfig([
                'url' => $validated['lms_url'],
                'service' => $validated['lms_service'],
                'token' => $result['token'],
                'category_id' => $current['category_id'] ?? null,
                'enabled' => true,
            ]);

            $siteInfo = $lmsService->testConnection();

            ActivityLog::log(
                'Generate Token LMS Unsub',
                'Membuat dan memverifikasi token API Moodle LMS Universitas Subang.',
                'Sistem',
                null,
                [
                    'url' => rtrim(trim($validated['lms_url']), '/'),
                    'sitename' => $siteInfo['sitename'] ?? '-',
                    'moodle_user' => $siteInfo['username'] ?? '-',
                ]
            );

            return redirect()->route('system-management.lms.index')
                ->with('success', 'Token API LMS berhasil diambil, dienkripsi, dan koneksi terverifikasi (' . ($siteInfo['fullname'] ?? $siteInfo['username']) . ').');
        } catch (\Throwable $e) {
            return redirect()->route('system-management.lms.index')
                ->with('error', 'Gagal mengambil token LMS: ' . $e->getMessage());
        }
    }

    public function testConnection(Request $request, MoodleLmsService $lmsService)
    {
        $this->authorizeManager();

        try {
            $info = $lmsService->testConnection();

            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'data' => $info]);
            }

            return redirect()->route('system-management.lms.index')
                ->with('success', 'Koneksi LMS berhasil! Terhubung ke ' . ($info['sitename'] ?? 'Moodle') . ' sebagai ' . ($info['fullname'] ?? $info['username']) . '.');
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->route('system-management.lms.index')
                ->with('error', 'Uji koneksi LMS gagal: ' . $e->getMessage());
        }
    }

    public function exploreCategories(MoodleLmsService $lmsService)
    {
        $this->authorizeManager();

        return response()->json($lmsService->getCategories());
    }

    public function exploreCourses(Request $request, MoodleLmsService $lmsService)
    {
        $this->authorizeManager();

        $categoryId = $request->filled('category_id') ? (int) $request->input('category_id') : null;
        $search = $request->input('search');

        return response()->json($lmsService->getCourses($categoryId, is_string($search) ? $search : null));
    }

    public function exploreCourseDetail(int $courseId, MoodleLmsService $lmsService)
    {
        $this->authorizeManager();

        return response()->json($lmsService->getCourseDetail($courseId));
    }

    public function syncPerwalian(Request $request, MoodleLmsService $lmsService)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'category_id' => ['required', 'integer', 'min:1'],
            'category_name' => ['nullable', 'string', 'max:191'],
        ]);

        @set_time_limit(180);

        try {
            $stats = $lmsService->syncStudentsForPeriod(
                (int) $validated['academic_period_id'],
                (int) $validated['category_id'],
                $validated['category_name'] ?? null
            );

            ActivityLog::log(
                'Sinkronisasi LMS ke Perwalian',
                'Menarik data keaktifan LMS mahasiswa ke modul Perwalian.',
                'Sistem',
                null,
                $stats
            );

            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'stats' => $stats]);
            }

            return redirect()->route('system-management.lms.index')
                ->with('success', "Sinkronisasi selesai: {$stats['matched_students']} mahasiswa cocok NPM dari {$stats['courses_scanned']} kelas LMS.");
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->route('system-management.lms.index')
                ->with('error', 'Sinkronisasi LMS ke Perwalian gagal: ' . $e->getMessage());
        }
    }
}
