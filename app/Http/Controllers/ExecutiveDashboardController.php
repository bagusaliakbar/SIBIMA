<?php

namespace App\Http\Controllers;

use App\Exports\ExecutiveAccreditationExport;
use App\Services\ExecutiveAnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ExecutiveDashboardController extends Controller
{
    public function __construct(protected ExecutiveAnalyticsService $analytics)
    {
    }

    private function extractFilters(Request $request): array
    {
        return [
            'period_id' => $request->input('period_id'),
            'study_program' => $request->input('study_program'),
            'entry_year' => $request->input('entry_year'),
        ];
    }

    public function index(Request $request)
    {
        $data = $this->analytics->build($this->extractFilters($request));

        return view('executive.index', $data);
    }

    public function workload(Request $request)
    {
        $data = $this->analytics->build($this->extractFilters($request));

        return view('executive.workload', $data);
    }

    public function accreditation(Request $request)
    {
        $data = $this->analytics->build($this->extractFilters($request));

        return view('executive.accreditation', $data);
    }

    public function exportPdf(Request $request)
    {
        $data = $this->analytics->build($this->extractFilters($request));
        $data['generatedAt'] = now();

        $pdf = Pdf::loadView('executive.pdf', $data)->setPaper('a4', 'portrait');

        return $pdf->stream('laporan-eksekutif-sibima.pdf');
    }

    public function exportExcel(Request $request)
    {
        $data = $this->analytics->build($this->extractFilters($request));

        return Excel::download(
            new ExecutiveAccreditationExport($data['cohortTable']),
            'rekap-eksekutif-ami-lkps.xlsx'
        );
    }
}
