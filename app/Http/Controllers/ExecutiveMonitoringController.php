<?php

namespace App\Http\Controllers;

use App\Exports\LmsPbmAuditExport;
use App\Models\ActivityLog;
use App\Services\ExecutiveMonitoringService;
use App\Services\MoodleLmsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class ExecutiveMonitoringController extends Controller
{
    public function __construct(protected ExecutiveMonitoringService $monitoring)
    {
    }

    private function authorizeManager(): void
    {
        if (! in_array(Auth::user()?->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }
    }

    private function extractFilters(Request $request): array
    {
        return [
            'period_id' => $request->input('period_id'),
            'study_program' => $request->input('study_program'),
            'entry_year' => $request->input('entry_year'),
        ];
    }

    public function tugasAkhir(Request $request, string $section = 'funnel')
    {
        $this->authorizeManager();
        $allowed = ['funnel', 'bimbingan', 'kritis', 'seminar-sidang', 'kelulusan', 'beban', 'masa-studi', 'belum-judul'];
        if (! in_array($section, $allowed, true)) {
            abort(404);
        }

        $request->session()->put('active_module', 'executive');
        $data = $this->monitoring->buildTugasAkhir($this->extractFilters($request), $section);

        return view('executive.monitoring.tugas_akhir', $data);
    }

    public function mbkm(Request $request, string $section = 'ringkasan')
    {
        $this->authorizeManager();
        $allowed = ['ringkasan', 'logbook-absensi', 'bimbingan-seminar', 'nilai-konversi', 'mitra-mou', 'beban'];
        if (! in_array($section, $allowed, true)) {
            abort(404);
        }

        $request->session()->put('active_module', 'executive');
        $data = $this->monitoring->buildMbkm($this->extractFilters($request), $section);

        return view('executive.monitoring.mbkm', $data);
    }

    public function perwalian(Request $request, string $section = 'cakupan')
    {
        $this->authorizeManager();
        $allowed = ['cakupan', 'ews', 'krs-ipk', 'kinerja-pa', 'wilayah', 'tren'];
        if (! in_array($section, $allowed, true)) {
            abort(404);
        }

        $request->session()->put('active_module', 'executive');
        $data = $this->monitoring->buildPerwalian($this->extractFilters($request), $section);

        return view('executive.monitoring.perwalian', $data);
    }

    public function perkuliahan(Request $request, string $section = 'audit-kelas')
    {
        $this->authorizeManager();
        $allowed = ['audit-kelas', 'dosen', 'mahasiswa', 'evaluasi', 'progres', 'feeder-vs-lms', 'export'];
        if (! in_array($section, $allowed, true)) {
            abort(404);
        }

        $request->session()->put('active_module', 'executive');
        $data = $this->monitoring->buildPerkuliahan($this->extractFilters($request), $section);

        return view('executive.monitoring.perkuliahan', $data);
    }

    public function syncPerkuliahanAudit(Request $request, MoodleLmsService $lmsService)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'category_id' => ['required', 'integer', 'min:1'],
            'category_name' => ['nullable', 'string', 'max:191'],
        ]);

        @set_time_limit(180);

        try {
            $stats = $lmsService->syncCourseAuditsForPeriod(
                (int) $validated['academic_period_id'],
                (int) $validated['category_id'],
                $validated['category_name'] ?? null
            );

            ActivityLog::log(
                'Audit Perkuliahan LMS (AMI)',
                'Menarik data audit kelengkapan kelas LMS Universitas Subang.',
                'Eksekutif',
                null,
                $stats
            );

            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'stats' => $stats]);
            }

            return redirect()->route('executive.pbm.index', ['section' => 'audit-kelas', 'period_id' => $validated['academic_period_id']])
                ->with('success', "Audit PBM selesai: {$stats['courses_audited']} kelas diaudit (rata-rata skor {$stats['avg_score']}%).");
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->route('executive.pbm.index', ['section' => 'audit-kelas'])
                ->with('error', 'Audit PBM LMS gagal: ' . $e->getMessage());
        }
    }

    public function syncFeederTeaching(Request $request, \App\Services\NeoFeederService $feederService)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
        ]);

        try {
            $setting = \App\Models\NeoFeederSetting::current();
            $period = \App\Models\AcademicPeriod::findOrFail((int) $validated['academic_period_id']);
            $stats = $feederService->syncTeachingRealizationsForPeriod($setting, $period);

            ActivityLog::log(
                'Tarik Realisasi Tatap Muka Neo Feeder',
                "Menarik rekap kelas & aktivitas ajar dosen semester {$stats['semester_code']} dari Neo Feeder.",
                'Eksekutif',
                null,
                $stats
            );

            if ($request->expectsJson()) {
                return response()->json(['ok' => true, 'stats' => $stats]);
            }

            return redirect()->route('executive.pbm.index', ['section' => 'feeder-vs-lms', 'period_id' => $period->id])
                ->with('success', "Sinkronisasi Feeder selesai: {$stats['synced']} kelas berhasil ditarik.");
        } catch (\Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->route('executive.pbm.index', ['section' => 'feeder-vs-lms'])
                ->with('error', 'Sinkronisasi Feeder gagal: ' . $e->getMessage());
        }
    }

    public function exportPerkuliahanExcel(Request $request)
    {
        $this->authorizeManager();
        $data = $this->monitoring->buildPerkuliahan($this->extractFilters($request), 'export');

        return Excel::download(
            new LmsPbmAuditExport($data['audits']),
            'audit-perkuliahan-lms-ami.xlsx'
        );
    }

    public function exportPerkuliahanPdf(Request $request)
    {
        $this->authorizeManager();
        $data = $this->monitoring->buildPerkuliahan($this->extractFilters($request), 'export');
        $data['generatedAt'] = now();

        $pdf = Pdf::loadView('executive.monitoring.pbm_audit_pdf', $data)->setPaper('a4', 'landscape');

        return $pdf->stream('audit-perkuliahan-lms-ami.pdf');
    }

    public function alumniKepuasan(Request $request, string $section = 'alumni')
    {
        $this->authorizeManager();
        $allowed = ['alumni', 'tracer', 'kepuasan', 'masukan'];
        if (! in_array($section, $allowed, true)) {
            abort(404);
        }

        $request->session()->put('active_module', 'executive');
        $data = $this->monitoring->buildAlumniKepuasan($this->extractFilters($request), $section);

        return view('executive.monitoring.alumni_kepuasan', $data);
    }
}
