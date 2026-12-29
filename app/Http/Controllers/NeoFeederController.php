<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\ActivityLog;
use App\Models\NeoFeederSetting;
use App\Models\StudentAcademicSnapshot;
use App\Models\User;
use App\Services\NeoFeederService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NeoFeederController extends Controller
{
    private function authorizeManager(): void
    {
        if (! in_array(Auth::user()?->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }
    }

    public function index(Request $request)
    {
        $this->authorizeManager();
        $request->session()->put('active_module', 'perwalian');

        $setting = NeoFeederSetting::current();
        $periods = AcademicPeriod::orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();
        $activePeriod = AcademicPeriod::activeFor('perwalian') ?? $periods->first();

        $prodiOptions = session('feeder_prodi_options', []);

        $totalLocalStudents = User::where('role', 'mahasiswa')->where('is_active', true)->count();
        $snapshotStats = [
            'period_name' => $activePeriod?->name ?? 'Belum ada periode',
            'total_local' => $totalLocalStudents,
            'synced_count' => 0,
            'krs_submitted' => 0,
            'krs_not_submitted' => $totalLocalStudents,
        ];

        if ($activePeriod) {
            $syncedQuery = StudentAcademicSnapshot::where('academic_period_id', $activePeriod->id);
            $krsYes = (clone $syncedQuery)->where('krs_submitted', true)->count();
            $syncedCount = (clone $syncedQuery)->count();

            $snapshotStats['synced_count'] = $syncedCount;
            $snapshotStats['krs_submitted'] = $krsYes;
            $snapshotStats['krs_not_submitted'] = max(0, $totalLocalStudents - $krsYes);
        }

        return view('perwalian.neo_feeder', compact(
            'setting',
            'periods',
            'activePeriod',
            'prodiOptions',
            'snapshotStats'
        ));
    }

    public function update(Request $request)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'ws_url' => ['required', 'url', 'max:255'],
            'username' => ['nullable', 'string', 'max:150'],
            'password' => ['nullable', 'string', 'max:255'],
            'prodi_ids_text' => ['nullable', 'string', 'max:1000'],
            'prodi_ids' => ['nullable', 'array'],
            'prodi_ids.*' => ['string', 'max:100'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        $setting = NeoFeederSetting::current();

        $prodiIds = collect($validated['prodi_ids'] ?? [])
            ->merge(preg_split('/[\r\n,;]+/', (string) ($validated['prodi_ids_text'] ?? '')) ?: [])
            ->map(fn ($id) => trim((string) $id))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $updateData = [
            'ws_url' => trim($validated['ws_url']),
            'username' => isset($validated['username']) ? trim($validated['username']) : null,
            'prodi_ids' => ! empty($prodiIds) ? $prodiIds : null,
            'is_enabled' => $request->boolean('is_enabled'),
        ];

        if (! empty($validated['password'])) {
            $updateData['password'] = $validated['password'];
        }

        $setting->update($updateData);

        ActivityLog::log(
            'Perbarui Pengaturan Neo Feeder',
            'Memperbarui konfigurasi Web Service Neo Feeder PDDIKTI.',
            'Perwalian',
            $setting,
            [
                'ws_url' => $setting->ws_url,
                'is_enabled' => $setting->is_enabled ? 'Aktif' : 'Nonaktif',
                'prodi_filter_count' => count($prodiIds),
            ]
        );

        return redirect()->route('perwalian.neo-feeder.index')
            ->with('success', 'Konfigurasi Web Service Neo Feeder berhasil disimpan.');
    }

    public function testConnection(NeoFeederService $neoFeederService)
    {
        $this->authorizeManager();

        $setting = NeoFeederSetting::current();

        try {
            $result = $neoFeederService->testConnection($setting);
            $message = "Koneksi berhasil! Ditemukan {$result['prodi_count']} program studi di Neo Feeder.";

            $setting->update([
                'last_tested_at' => now(),
                'last_test_status' => 'ok',
                'last_test_message' => $message,
            ]);

            session(['feeder_prodi_options' => $result['prodi_list']]);

            return redirect()->route('perwalian.neo-feeder.index')
                ->with('success', $message);
        } catch (\Throwable $e) {
            $setting->update([
                'last_tested_at' => now(),
                'last_test_status' => 'error',
                'last_test_message' => mb_substr($e->getMessage(), 0, 480),
            ]);

            return redirect()->route('perwalian.neo-feeder.index')
                ->with('error', 'Gagal terhubung ke Neo Feeder: ' . $e->getMessage());
        }
    }

    public function sync(Request $request, NeoFeederService $neoFeederService)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
        ]);

        $setting = NeoFeederSetting::current();
        $period = AcademicPeriod::findOrFail($validated['academic_period_id']);

        try {
            $summary = $neoFeederService->syncPeriod($setting, $period);
            $khsPart = ($summary['khs_updated'] ?? 0) > 0
                ? ", {$summary['khs_updated']} data KHS/nilai diperbarui"
                : '';
            $skippedNote = ! empty($summary['khs_skipped'])
                ? ' (Catatan: penarikan KHS dilewati sementara karena respon server Neo Feeder sedang lambat)'
                : '';
            $summaryText = "Periode {$period->name} ({$period->code}): {$summary['krs_submitted']} sudah isi KRS, {$summary['krs_not_submitted']} belum KRS, {$summary['akm_updated']} data IPS/IPK diperbarui{$khsPart}.{$skippedNote}";

            $setting->update([
                'last_synced_at' => now(),
                'last_sync_summary' => $summaryText,
            ]);

            ActivityLog::log(
                'Sinkronisasi KRS Neo Feeder',
                $summaryText,
                'Perwalian',
                $period
            );

            return redirect()->route('perwalian.neo-feeder.index')
                ->with('success', 'Sinkronisasi Neo Feeder selesai. ' . $summaryText);
        } catch (\Throwable $e) {
            return redirect()->route('perwalian.neo-feeder.index')
                ->with('error', 'Sinkronisasi Neo Feeder gagal: ' . $e->getMessage());
        }
    }

    public function recalculateLocalIpk(NeoFeederService $neoFeederService)
    {
        $this->authorizeManager();

        $summary = $neoFeederService->recalculateLocalIpk();
        $msg = "Hitung ulang IPK lokal selesai: {$summary['snapshots_updated']} snapshot pada {$summary['students_updated']} mahasiswa diperbarui (dari {$summary['students_checked']} mahasiswa diperiksa).";

        ActivityLog::log(
            'Hitung Ulang IPK Lokal',
            $msg,
            'Perwalian'
        );

        return redirect()->route('perwalian.neo-feeder.index')
            ->with('success', $msg);
    }

    public function syncHistory(Request $request, NeoFeederService $neoFeederService)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'period_codes_text' => ['required', 'string', 'max:500'],
        ]);

        $codes = preg_split('/[\r\n,;]+/', (string) $validated['period_codes_text']) ?: [];
        $setting = NeoFeederSetting::current();

        if ($request->expectsJson()) {
            $firstValidCode = collect($codes)
                ->map(fn ($c) => preg_replace('/[^0-9]/', '', trim((string) $c)))
                ->first(fn ($c) => (bool) preg_match('/^\d{4}[123]$/', $c));

            if (! $firstValidCode) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Kode periode PDDIKTI tidak valid (harus 5 digit, misal 20241).',
                ], 422);
            }

            try {
                $period = $neoFeederService->resolveOrCreatePeriod($firstValidCode);
                $summary = $neoFeederService->syncPeriod($setting, $period);
                $khsPart = ($summary['khs_updated'] ?? 0) > 0
                    ? ", {$summary['khs_updated']} KHS"
                    : '';
                $summaryText = "Periode {$period->name} ({$period->code}): {$summary['krs_submitted']} KRS, {$summary['akm_updated']} AKM{$khsPart}.";

                $setting->update([
                    'last_synced_at' => now(),
                    'last_sync_summary' => $summaryText,
                ]);

                ActivityLog::log(
                    'Sinkronisasi Riwayat Semester Neo Feeder',
                    $summaryText,
                    'Perwalian',
                    $period
                );

                return response()->json([
                    'ok' => true,
                    'period_code' => $period->code,
                    'period_name' => $period->name,
                    'summary' => $summary,
                    'message' => $summaryText,
                ]);
            } catch (\Throwable $e) {
                return response()->json([
                    'ok' => false,
                    'period_code' => $firstValidCode,
                    'message' => $e->getMessage(),
                ], 422);
            }
        }

        try {
            $summary = $neoFeederService->syncMultiplePeriods($setting, $codes);
            $codesLabel = implode(', ', $summary['period_codes']);
            $summaryText = "Riwayat {$summary['periods_count']} semester ({$codesLabel}) selesai disinkronkan ({$summary['total_krs_records']} catatan KRS mahasiswa).";

            $setting->update([
                'last_synced_at' => now(),
                'last_sync_summary' => $summaryText,
            ]);

            ActivityLog::log(
                'Sinkronisasi Riwayat KRS Multi-Semester',
                $summaryText,
                'Perwalian',
                $setting
            );

            return redirect()->route('perwalian.neo-feeder.index')
                ->with('success', $summaryText);
        } catch (\Throwable $e) {
            return redirect()->route('perwalian.neo-feeder.index')
                ->with('error', 'Sinkronisasi riwayat multi-semester gagal: ' . $e->getMessage());
        }
    }

    public function syncStudents(NeoFeederService $neoFeederService)
    {
        $this->authorizeManager();

        $setting = NeoFeederSetting::current();

        try {
            $summary = $neoFeederService->syncStudentStatuses($setting);
            $summaryText = "Status & Biodata PDDIKTI: {$summary['matched']} mahasiswa cocok, {$summary['deactivated']} dinonaktifkan (Lulus/DO/Keluar), {$summary['profile_updated']} biodata & {$summary['address_updated']} alamat dilengkapi.";

            $setting->update([
                'last_synced_at' => now(),
                'last_sync_summary' => $summaryText,
            ]);

            ActivityLog::log(
                'Sinkronisasi Status Mahasiswa Neo Feeder',
                $summaryText,
                'Perwalian',
                $setting
            );

            return redirect()->route('perwalian.neo-feeder.index')
                ->with('success', $summaryText);
        } catch (\Throwable $e) {
            return redirect()->route('perwalian.neo-feeder.index')
                ->with('error', 'Sinkronisasi status mahasiswa gagal: ' . $e->getMessage());
        }
    }

    public function importStudents(Request $request, NeoFeederService $neoFeederService)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'entry_year' => ['required', 'integer', 'min:2010', 'max:2035'],
        ]);

        $setting = NeoFeederSetting::current();
        $year = (int) $validated['entry_year'];

        try {
            $summary = $neoFeederService->importStudentsByCohort($setting, $year);
            $summaryText = "Angkatan {$year}: {$summary['total_feeder']} di Feeder (+{$summary['created']} akun baru, {$summary['updated_existing']} dilengkapi, {$summary['skipped_existing']} dilewati; {$summary['active_count']} aktif, {$summary['inactive_count']} lulus/nonaktif).";

            $setting->update([
                'last_synced_at' => now(),
                'last_sync_summary' => $summaryText,
            ]);

            ActivityLog::log(
                'Impor Mahasiswa Neo Feeder',
                $summaryText,
                'Perwalian',
                $setting,
                $summary
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => $summaryText,
                    'summary' => $summary,
                ]);
            }

            return redirect()->route('perwalian.neo-feeder.index')
                ->with('success', $summaryText);
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->route('perwalian.neo-feeder.index')
                ->with('error', 'Impor mahasiswa angkatan ' . $year . ' gagal: ' . $e->getMessage());
        }
    }

    public function syncThesisTitles(Request $request, NeoFeederService $neoFeederService)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2015', 'max:2035'],
        ]);

        $setting = NeoFeederSetting::current();
        $year = (int) $validated['year'];

        try {
            $summary = $neoFeederService->syncThesisTitlesByYear($setting, $year);
            $summaryText = "Riwayat Judul {$year}: {$summary['activities_found']} aktivitas skripsi (+{$summary['created']} judul baru, {$summary['updated_existing']} pembimbing dilengkapi, {$summary['skipped_duplicate']} duplikat dilewati).";

            $setting->update([
                'last_synced_at' => now(),
                'last_sync_summary' => $summaryText,
            ]);

            ActivityLog::log(
                'Sinkronisasi Riwayat Judul Skripsi Neo Feeder',
                $summaryText,
                'Perwalian',
                $setting,
                $summary
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'message' => $summaryText,
                    'summary' => $summary,
                ]);
            }

            return redirect()->route('perwalian.neo-feeder.index')
                ->with('success', $summaryText);
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->route('perwalian.neo-feeder.index')
                ->with('error', 'Tarik riwayat judul tahun ' . $year . ' gagal: ' . $e->getMessage());
        }
    }
}
