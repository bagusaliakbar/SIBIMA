<?php

namespace App\Http\Controllers;

use App\Services\ExecutiveMonitoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
        $allowed = ['funnel', 'bimbingan', 'kritis', 'seminar-sidang', 'kelulusan', 'beban'];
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
}
