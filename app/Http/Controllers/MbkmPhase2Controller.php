<?php

namespace App\Http\Controllers;

use App\Exports\MbkmReportExport;
use App\Models\AcademicPeriod;
use App\Models\ActivityLog;
use App\Models\MbkmPartner;
use App\Models\MbkmRegistration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class MbkmPhase2Controller extends Controller
{
    private function authorizeManager(): void
    {
        if (! in_array(Auth::user()?->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Hanya kaprodi atau admin yang dapat mengakses fitur manajemen MBKM ini.');
        }
    }

    public function partners(Request $request): View
    {
        $this->authorizeManager();
        $request->session()->put('active_module', 'mbkm');

        $filters = [
            'search' => trim((string) $request->input('search', '')),
            'category' => trim((string) $request->input('category', '')),
        ];

        $allPartners = MbkmPartner::withCount('registrations')->get();
        $today = now()->startOfDay();

        $stats = [
            'total' => $allPartners->count(),
            'mou_active' => $allPartners->filter(fn ($p) => ($p->mou_number || $p->mou_end_date) && ($p->mou_end_date === null || $p->mou_end_date->gte($today)))->count(),
            'mou_expiring' => $allPartners->filter(fn ($p) => $p->mou_end_date !== null && $p->mou_end_date->gte($today) && $p->mou_end_date->lte($today->copy()->addDays(60)))->count(),
            'total_placements' => (int) $allPartners->sum('registrations_count'),
        ];

        $partners = MbkmPartner::query()
            ->withCount('registrations')
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $s = $filters['search'];
                $q->where(function ($sub) use ($s) {
                    $sub->where('name', 'like', "%{$s}%")
                        ->orWhere('city', 'like', "%{$s}%")
                        ->orWhere('mou_number', 'like', "%{$s}%")
                        ->orWhere('contact_person', 'like', "%{$s}%");
                });
            })
            ->when($filters['category'] !== '', fn ($q) => $q->where('category', $filters['category']))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $categories = MbkmPartner::CATEGORIES;

        return view('mbkm.partners', compact('partners', 'filters', 'stats', 'categories'));
    }

    public function storePartner(Request $request): RedirectResponse
    {
        $this->authorizeManager();
        $validated = $this->validatePartner($request);

        $partner = MbkmPartner::create($validated);

        ActivityLog::log(
            'Tambah Mitra MBKM',
            "Menambahkan mitra MBKM/KP: {$partner->name}.",
            'MBKM',
            $partner
        );

        return redirect()->route('mbkm.partners.index')
            ->with('success', "Data mitra \"{$partner->name}\" berhasil ditambahkan.");
    }

    public function updatePartner(Request $request, MbkmPartner $partner): RedirectResponse
    {
        $this->authorizeManager();
        $validated = $this->validatePartner($request);

        $partner->update($validated);

        ActivityLog::log(
            'Perbarui Mitra MBKM',
            "Memperbarui data mitra MBKM/KP: {$partner->name}.",
            'MBKM',
            $partner
        );

        return redirect()->route('mbkm.partners.index')
            ->with('success', "Data mitra \"{$partner->name}\" berhasil diperbarui.");
    }

    public function destroyPartner(MbkmPartner $partner): RedirectResponse
    {
        $this->authorizeManager();
        $name = $partner->name;
        $partner->delete();

        ActivityLog::log(
            'Hapus Mitra MBKM',
            "Menghapus data mitra MBKM/KP: {$name}.",
            'MBKM'
        );

        return redirect()->route('mbkm.partners.index')
            ->with('success', "Data mitra \"{$name}\" berhasil dihapus.");
    }

    public function analytics(Request $request): View
    {
        $this->authorizeManager();
        $request->session()->put('active_module', 'mbkm');

        $periods = AcademicPeriod::orderByDesc('is_active')->orderByDesc('start_date')->get();
        $programs = config('modules.mbkm_programs', []);
        $programCodes = collect($programs)->pluck('code')->all();

        $filters = [
            'period_id' => trim((string) $request->input('period_id', '')),
            'program_type' => trim((string) $request->input('program_type', '')),
            'entry_year' => trim((string) $request->input('entry_year', '')),
        ];

        $entryYears = MbkmRegistration::query()
            ->join('users', 'mbkm_registrations.student_id', '=', 'users.id')
            ->whereNotNull('users.entry_year')
            ->distinct()
            ->orderByDesc('users.entry_year')
            ->pluck('users.entry_year');

        $rows = MbkmRegistration::query()
            ->with('student:id,name,entry_year')
            ->withSum('conversions as total_sks', 'sks')
            ->when($filters['period_id'] !== '', fn ($q) => $q->where('academic_period_id', (int) $filters['period_id']))
            ->when($filters['program_type'] !== '' && in_array($filters['program_type'], $programCodes, true), fn ($q) => $q->where('program_type', $filters['program_type']))
            ->when($filters['entry_year'] !== '', fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('entry_year', (int) $filters['entry_year'])))
            ->get();

        $totalRegistrations = $rows->count();
        $completedCount = $rows->where('status', MbkmRegistration::STATUS_COMPLETED)->count();
        $totalSks = (int) $rows->sum('total_sks');
        $scoredRows = $rows->whereNotNull('final_score');
        $avgScore = $scoredRows->isNotEmpty() ? round((float) $scoredRows->avg('final_score'), 2) : null;

        $kpis = [
            'total' => $totalRegistrations,
            'active_and_completed' => $rows->whereIn('status', [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED])->count(),
            'completed' => $completedCount,
            'total_sks' => $totalSks,
            'avg_score' => $avgScore,
            'unique_partners' => $rows->pluck('partner_name')->filter()->unique()->count(),
        ];

        // Chart 1: By 8 BKP Program
        $programLabels = [];
        $programCounts = [];
        foreach ($programs as $prog) {
            $programLabels[] = $prog['name'];
            $programCounts[] = $rows->where('program_type', $prog['code'])->count();
        }

        // Chart 2: By Status
        $statusLabels = [];
        $statusCounts = [];
        foreach (MbkmRegistration::STATUSES as $code => $label) {
            $statusLabels[] = $label;
            $statusCounts[] = $rows->where('status', $code)->count();
        }

        // Chart 3: By Cohort
        $cohortGroups = $rows->groupBy(fn ($r) => $r->student?->entry_year ? (string) $r->student->entry_year : 'Lainnya')->sortKeys();
        $cohortLabels = $cohortGroups->keys()->all();
        $cohortCounts = $cohortGroups->map->count()->values()->all();

        // Chart 4: Top 10 Partners
        $partnerGroups = $rows->groupBy('partner_name')->map->count()->sortDesc()->take(10);
        $topPartnerLabels = $partnerGroups->keys()->all();
        $topPartnerCounts = $partnerGroups->values()->all();

        // Chart 5: Grade Distribution
        $grades = ['A', 'B+', 'B', 'C+', 'C', 'D', 'E', 'Belum Dinilai'];
        $gradeCounts = [];
        foreach ($grades as $g) {
            $gradeCounts[] = $g === 'Belum Dinilai'
                ? $rows->whereNull('final_grade')->count()
                : $rows->where('final_grade', $g)->count();
        }

        $charts = [
            'byProgram' => ['labels' => $programLabels, 'data' => $programCounts],
            'byStatus' => ['labels' => $statusLabels, 'data' => $statusCounts],
            'byCohort' => ['labels' => $cohortLabels, 'data' => $cohortCounts],
            'topPartners' => ['labels' => $topPartnerLabels, 'data' => $topPartnerCounts],
            'gradeDistribution' => ['labels' => $grades, 'data' => $gradeCounts],
        ];

        return view('mbkm.analytics', compact(
            'periods',
            'programs',
            'entryYears',
            'filters',
            'kpis',
            'charts'
        ));
    }

    public function exportExcel(Request $request)
    {
        $this->authorizeManager();
        $payload = $this->buildExportRows($request);

        return Excel::download(
            new MbkmReportExport($payload['rows']),
            'rekap-mbkm-kp-' . $payload['slug'] . '.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $this->authorizeManager();
        $payload = $this->buildExportRows($request);

        $pdf = Pdf::loadView('mbkm.pdf_recap', [
            'rows' => $payload['rows'],
            'periodName' => $payload['period_name'],
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('rekap-mbkm-kp-' . $payload['slug'] . '.pdf');
    }

    private function buildExportRows(Request $request): array
    {
        $periodId = trim((string) $request->input('period_id', ''));
        $programType = trim((string) $request->input('program_type', ''));
        $status = trim((string) $request->input('status', ''));
        $search = trim((string) $request->input('search', ''));

        $period = $periodId !== '' ? AcademicPeriod::find((int) $periodId) : null;

        $registrations = MbkmRegistration::query()
            ->with([
                'academicPeriod:id,name,code',
                'student:id,name,identifier,study_program,entry_year',
                'supervisor:id,name',
            ])
            ->withCount('logbooks')
            ->withSum('conversions as total_sks', 'sks')
            ->when($periodId !== '', fn ($q) => $q->where('academic_period_id', (int) $periodId))
            ->when($programType !== '', fn ($q) => $q->where('program_type', $programType))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('partner_name', 'like', "%{$search}%")
                        ->orWhere('activity_title', 'like', "%{$search}%")
                        ->orWhereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('identifier', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('created_at')
            ->get();

        $rows = $registrations->map(fn (MbkmRegistration $reg) => [
            'npm' => $reg->student?->identifier ?? '-',
            'name' => $reg->student?->name ?? '-',
            'study_program' => $reg->student?->study_program ?? '-',
            'entry_year' => $reg->student?->entry_year ?? '-',
            'period' => $reg->academicPeriod?->name ?? '-',
            'program' => $reg->program_label,
            'partner_name' => $reg->partner_name,
            'partner_location' => $reg->partner_location ?? '-',
            'activity_title' => $reg->activity_title,
            'start_date' => $reg->start_date->format('d/m/Y'),
            'end_date' => $reg->end_date->format('d/m/Y'),
            'supervisor' => $reg->supervisor?->name ?? '-',
            'logbooks_count' => (int) $reg->logbooks_count,
            'supervisor_score' => $reg->supervisor_score !== null ? number_format($reg->supervisor_score, 1) : '-',
            'mitra_score' => $reg->mitra_score !== null ? number_format($reg->mitra_score, 1) : '-',
            'final_score' => $reg->final_score !== null ? number_format($reg->final_score, 1) : '-',
            'final_grade' => $reg->final_grade ?? '-',
            'total_sks' => (int) ($reg->total_sks ?? 0),
            'status' => $reg->status_badge['label'],
        ]);

        return [
            'rows' => $rows,
            'period_name' => $period?->name ?? 'Semua Periode',
            'slug' => $period?->code ?? 'semua',
        ];
    }

    private function validatePartner(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', Rule::in(MbkmPartner::CATEGORIES)],
            'city' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:1000'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:60'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'mou_number' => ['nullable', 'string', 'max:120'],
            'mou_start_date' => ['nullable', 'date'],
            'mou_end_date' => ['nullable', 'date', 'after_or_equal:mou_start_date'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        return $validated;
    }
}
