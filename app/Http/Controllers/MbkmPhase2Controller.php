<?php

namespace App\Http\Controllers;

use App\Exports\MbkmConversionsExport;
use App\Exports\MbkmImportTemplateExport;
use App\Exports\MbkmLogbookTemplateExport;
use App\Exports\MbkmReportExport;
use App\Models\AcademicPeriod;
use App\Models\ActivityLog;
use App\Models\MbkmCourseConversion;
use App\Models\MbkmLogbook;
use App\Models\MbkmPartner;
use App\Models\MbkmRegistration;
use App\Models\User;
use App\Services\FasilkomPartnerSyncService;
use App\Services\MbkmLogbookImportService;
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

    public function syncPartnersFromFasilkom(FasilkomPartnerSyncService $service): RedirectResponse
    {
        $this->authorizeManager();

        try {
            $result = $service->sync();
        } catch (\Throwable $e) {
            return redirect()->route('mbkm.partners.index')
                ->with('error', 'Gagal menarik data dari web Fasilkom: ' . $e->getMessage());
        }

        $msg = "Sinkronisasi dari web fasilkom.unsub.ac.id/kerjasama selesai ({$result['pages_scanned']} halaman): "
            . "{$result['imported']} mitra baru ditambahkan, {$result['skipped']} mitra sudah ada dilewati.";

        ActivityLog::log('Sinkron Mitra Fasilkom', $msg, 'MBKM');

        return redirect()->route('mbkm.partners.index')
            ->with('success', $msg);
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

    public function exportConversionsExcel(Request $request)
    {
        $this->authorizeManager();

        $periodId = trim((string) $request->input('period_id', ''));
        $programType = trim((string) $request->input('program_type', ''));
        $status = trim((string) $request->input('status', ''));
        $search = trim((string) $request->input('search', ''));

        $rows = MbkmCourseConversion::query()
            ->whereHas('registration', function ($q) use ($periodId, $programType, $status, $search) {
                $q->when($periodId !== '', fn ($sub) => $sub->where('academic_period_id', (int) $periodId))
                    ->when($programType !== '', fn ($sub) => $sub->where('program_type', $programType))
                    ->when($status !== '', fn ($sub) => $sub->where('status', $status))
                    ->when($search !== '', function ($sub) use ($search) {
                        $sub->where(function ($inner) use ($search) {
                            $inner->where('partner_name', 'like', "%{$search}%")
                                ->orWhere('activity_title', 'like', "%{$search}%")
                                ->orWhereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('identifier', 'like', "%{$search}%"));
                        });
                    });
            })
            ->with([
                'registration:id,student_id,academic_period_id,program_type,partner_name,mbkm_partner_id,status',
                'registration.academicPeriod:id,name',
                'registration.student:id,name,identifier',
                'registration.partner:id,name',
            ])
            ->orderBy('mbkm_registration_id')
            ->orderBy('id')
            ->get();

        return Excel::download(
            new MbkmConversionsExport($rows),
            'konversi-sks-mbkm-' . now()->format('Ymd') . '.xlsx'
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

    public function downloadLogbookImportTemplate()
    {
        $this->authorizeManager();

        return Excel::download(new MbkmLogbookTemplateExport(), 'template-import-logbook-mbkm.xlsx');
    }

    public function importLogbooks(Request $request, MbkmRegistration $registration, MbkmLogbookImportService $service): RedirectResponse
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'default_status' => ['required', Rule::in([MbkmLogbook::STATUS_APPROVED, MbkmLogbook::STATUS_PENDING])],
            'replace_existing' => ['nullable', 'boolean'],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt,docx', 'max:10240'],
        ]);

        $replacedCount = 0;
        if ($request->boolean('replace_existing')) {
            $replacedCount = MbkmLogbook::where('mbkm_registration_id', $registration->id)->delete();
        }

        try {
            $result = $service->import(
                $registration,
                $request->file('file'),
                $validated['default_status'],
                (int) Auth::id()
            );
        } catch (\Throwable $e) {
            return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'logbooks'])
                ->with('error', 'Gagal mengimpor logbook: ' . $e->getMessage());
        }

        $msg = "Import logbook selesai: {$result['imported']} entri ditambahkan, {$result['skipped']} duplikat dilewati"
            . ($replacedCount > 0 ? ", {$replacedCount} entri lama dihapus" : '')
            . ($result['invalid'] > 0 ? ", {$result['invalid']} baris tanggal tidak valid dilewati." : '.');

        ActivityLog::log('Import Logbook MBKM', $msg, 'MBKM', $registration);

        return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'logbooks'])
            ->with('success', $msg);
    }

    public function clearLogbooks(MbkmRegistration $registration): RedirectResponse
    {
        $this->authorizeManager();

        $deleted = MbkmLogbook::where('mbkm_registration_id', $registration->id)->delete();

        ActivityLog::log(
            'Clear Logbook MBKM',
            "Menghapus seluruh {$deleted} entri logbook mahasiswa {$registration->student?->name}.",
            'MBKM',
            $registration
        );

        return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'logbooks'])
            ->with('success', "Seluruh {$deleted} entri logbook berhasil dihapus.");
    }

    public function destroyLogbook(MbkmLogbook $logbook): RedirectResponse
    {
        $this->authorizeManager();

        $registration = $logbook->registration;
        $dateLabel = $logbook->log_date?->format('d/m/Y') ?? '-';
        $logbook->delete();

        ActivityLog::log(
            'Hapus Logbook MBKM',
            "Menghapus 1 entri logbook ({$dateLabel}) mahasiswa {$registration?->student?->name}.",
            'MBKM',
            $registration
        );

        return redirect()->route('mbkm.registrations.show', ['registration' => $registration, 'tab' => 'logbooks'])
            ->with('success', '1 entri logbook berhasil dihapus.');
    }

    public function downloadImportTemplate()
    {
        $this->authorizeManager();

        return Excel::download(new MbkmImportTemplateExport(), 'template-import-mbkm.xlsx');
    }

    public function importExcel(Request $request): RedirectResponse
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'default_status' => ['required', Rule::in([MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_PENDING, MbkmRegistration::STATUS_COMPLETED])],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ]);

        $period = AcademicPeriod::findOrFail((int) $validated['academic_period_id']);
        $sheets = Excel::toArray([], $request->file('file'));
        $rows = $sheets[0] ?? [];

        if (count($rows) < 2) {
            return redirect()->route('mbkm.index')
                ->with('error', 'Berkas Excel kosong atau tidak memiliki baris data.');
        }

        $headerRow = array_map(fn ($h) => strtolower(trim((string) preg_replace('/[^a-zA-Z0-9_]+/', '_', (string) $h), '_')), $rows[0]);
        $colIndex = array_flip($headerRow);

        if (! isset($colIndex['npm'])) {
            return redirect()->route('mbkm.index')
                ->with('error', 'Kolom wajib "npm" tidak ditemukan pada baris header.');
        }

        $studentsByNormNim = User::where('role', 'mahasiswa')
            ->whereNotNull('identifier')
            ->get(['id', 'identifier', 'name'])
            ->keyBy(fn (User $u) => preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim((string) $u->identifier))));

        $advisors = User::whereIn('role', ['dosen', 'kaprodi'])
            ->where('is_active', true)
            ->get(['id', 'identifier', 'name', 'role']);

        $allSupervisors = User::whereIn('role', ['dosen', 'kaprodi', 'mitra'])
            ->where('is_active', true)
            ->get(['id', 'identifier', 'name', 'role']);

        $buildLookup = function ($users): array {
            $byId = [];
            $byName = [];
            foreach ($users as $u) {
                if (! empty($u->identifier)) {
                    $byId[preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim((string) $u->identifier)))] = $u;
                }
                $byName[preg_replace('/\s+/', ' ', mb_strtolower(trim((string) $u->name)))] = $u;
            }

            return [$byId, $byName];
        };

        [$advisorByNormId, $advisorByNormName] = $buildLookup($advisors);
        [$sup2ByNormId, $sup2ByNormName] = $buildLookup($allSupervisors);

        $resolveUser = function (string $raw, array $byId, array $byName): ?User {
            if ($raw === '') {
                return null;
            }
            $normId = preg_replace('/[^a-z0-9]/', '', mb_strtolower($raw));
            $normName = preg_replace('/\s+/', ' ', mb_strtolower($raw));
            if (isset($byId[$normId])) {
                return $byId[$normId];
            }
            if (isset($byName[$normName])) {
                return $byName[$normName];
            }
            foreach ($byName as $nameKey => $u) {
                if ($normName !== '' && str_contains($nameKey, $normName)) {
                    return $u;
                }
            }

            return null;
        };

        $partnersByNormName = MbkmPartner::all(['id', 'name'])
            ->keyBy(fn (MbkmPartner $p) => mb_strtolower(trim($p->name)));

        $existingKeys = MbkmRegistration::where('academic_period_id', $period->id)
            ->get(['student_id', 'partner_name'])
            ->mapWithKeys(fn (MbkmRegistration $r) => [$r->student_id . '|' . mb_strtolower(trim($r->partner_name)) => true])
            ->all();

        $imported = 0;
        $skippedDuplicate = 0;
        $notFoundNims = [];

        $getVal = function (array $row, string $key) use ($colIndex): string {
            if (! isset($colIndex[$key])) {
                return '';
            }

            return trim((string) ($row[$colIndex[$key]] ?? ''));
        };

        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $rawNim = $getVal($row, 'npm');
            if ($rawNim === '') {
                continue;
            }

            $normNim = preg_replace('/[^a-z0-9]/', '', mb_strtolower($rawNim));
            $student = $studentsByNormNim->get($normNim);
            if (! $student) {
                $notFoundNims[] = $rawNim;
                continue;
            }

            $partnerName = $getVal($row, 'nama_mitra') ?: 'Mitra MBKM';
            $dedupKey = $student->id . '|' . mb_strtolower($partnerName);
            if (isset($existingKeys[$dedupKey])) {
                $skippedDuplicate++;
                continue;
            }

            $programType = $this->resolveMbkmProgramCode($getVal($row, 'program_bkp'));
            $activityTitle = $getVal($row, 'judul_kegiatan') ?: 'Kegiatan ' . ucfirst(str_replace('_', ' ', $programType));

            $advisorRaw = $getVal($row, 'pembimbing_1') ?: $getVal($row, 'dosen_pembimbing');
            $supervisor1 = $resolveUser($advisorRaw, $advisorByNormId, $advisorByNormName);
            $supervisorId = $supervisor1?->id;

            $supervisor2Raw = $getVal($row, 'pembimbing_2');
            $supervisor2 = $resolveUser($supervisor2Raw, $sup2ByNormId, $sup2ByNormName);
            $supervisor2Id = $supervisor2?->id;
            $mitraUserId = ($supervisor2 && $supervisor2->role === 'mitra') ? $supervisor2->id : null;

            $partnerModel = $partnersByNormName->get(mb_strtolower($partnerName));

            $startDate = $this->parseImportDate($getVal($row, 'tanggal_mulai'), $period->start_date?->toDateString() ?? now()->toDateString());
            $endDate = $this->parseImportDate($getVal($row, 'tanggal_selesai'), $period->end_date?->toDateString() ?? now()->addMonths(4)->toDateString());
            if ($endDate < $startDate) {
                $endDate = $startDate;
            }

            $statusRaw = mb_strtolower($getVal($row, 'status'));
            $status = match (true) {
                in_array($statusRaw, ['pending', 'menunggu', 'menunggu verifikasi'], true) => MbkmRegistration::STATUS_PENDING,
                in_array($statusRaw, ['completed', 'selesai'], true) => MbkmRegistration::STATUS_COMPLETED,
                in_array($statusRaw, ['approved', 'aktif', 'aktif berjalan'], true) => MbkmRegistration::STATUS_APPROVED,
                default => $validated['default_status'],
            };

            $linkBerkas = $getVal($row, 'link_berkas');
            $externalDocsUrl = ($linkBerkas !== '' && filter_var($linkBerkas, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $linkBerkas))
                ? $linkBerkas
                : null;

            MbkmRegistration::create([
                'academic_period_id' => $period->id,
                'student_id' => $student->id,
                'supervisor_id' => $supervisorId,
                'supervisor2_id' => $supervisor2Id,
                'mitra_user_id' => $mitraUserId,
                'mbkm_partner_id' => $partnerModel?->id,
                'program_type' => $programType,
                'partner_name' => $partnerName,
                'partner_location' => $getVal($row, 'lokasi_mitra') ?: null,
                'partner_mentor_name' => $getVal($row, 'pembimbing_lapangan') ?: null,
                'partner_mentor_contact' => $getVal($row, 'kontak_pembimbing_lapangan') ?: null,
                'activity_title' => $activityTitle,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'external_docs_url' => $externalDocsUrl,
                'status' => $status,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
                'completed_at' => $status === MbkmRegistration::STATUS_COMPLETED ? now() : null,
            ]);

            $existingKeys[$dedupKey] = true;
            $imported++;
        }

        $msg = "Import MBKM selesai ({$period->name}): {$imported} data berhasil diimpor, {$skippedDuplicate} duplikat dilewati"
            . (! empty($notFoundNims) ? ', ' . count($notFoundNims) . ' NPM tidak ditemukan (' . implode(', ', array_slice($notFoundNims, 0, 5)) . ').' : '.');

        ActivityLog::log('Import Excel MBKM', $msg, 'MBKM', $period);

        return redirect()->route('mbkm.index')
            ->with('success', $msg);
    }

    private function resolveMbkmProgramCode(string $raw): string
    {
        $programs = config('modules.mbkm_programs', []);
        $codes = collect($programs)->pluck('code')->all();
        $lower = mb_strtolower(trim($raw));

        if ($lower !== '' && in_array($lower, $codes, true)) {
            return $lower;
        }

        return match (true) {
            str_contains($lower, 'proyek') && str_contains($lower, 'independen') => 'proyek_independen',
            str_contains($lower, 'studi') || str_contains($lower, 'independen') => 'studi_independen',
            str_contains($lower, 'pertukaran') || str_contains($lower, 'pmm') => 'pertukaran_mahasiswa',
            str_contains($lower, 'mengajar') || str_contains($lower, 'asistensi') => 'asistensi_mengajar',
            str_contains($lower, 'riset') || str_contains($lower, 'penelitian') => 'riset',
            str_contains($lower, 'kemanusiaan') => 'proyek_kemanusiaan',
            str_contains($lower, 'wirausaha') => 'wirausaha',
            str_contains($lower, 'desa') || str_contains($lower, 'kkn') => 'kkn_tematik',
            default => 'magang',
        };
    }

    private function parseImportDate(string $raw, string $fallback): string
    {
        if ($raw === '') {
            return $fallback;
        }

        if (is_numeric($raw)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $raw)->format('Y-m-d');
            } catch (\Throwable $e) {
                return $fallback;
            }
        }

        try {
            return \Carbon\Carbon::parse($raw)->toDateString();
        } catch (\Throwable $e) {
            return $fallback;
        }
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
                'supervisor2:id,name',
                'mitraUser:id,name',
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
            'supervisor2' => $reg->second_supervisor_name,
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
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'geofence_radius_m' => ['nullable', 'integer', 'min:25', 'max:5000'],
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
        if (empty($validated['geofence_radius_m'])) {
            $validated['geofence_radius_m'] = 200;
        }

        return $validated;
    }

    public function remindOverdueLogbooks(Request $request, \App\Services\MbkmWhatsAppNotifier $notifier): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }

        if (! \App\Models\Setting::isWhatsAppEnabled()) {
            return redirect()->route('mbkm.students.index')
                ->with('error', 'Notifikasi WhatsApp sedang dinonaktifkan oleh Admin.');
        }

        if (\App\Models\Setting::isWhatsAppCircuitTripped()) {
            $reason = \App\Models\Setting::getWhatsAppCircuitReason() ?? 'Gateway WhatsApp dijeda sementara untuk mencegah pemblokiran.';

            return redirect()->route('mbkm.students.index')
                ->with('error', "Pengiriman pengingat dijeda otomatis: {$reason}");
        }

        $days = max(1, (int) $request->input('days', 7));
        $maxBatch = max(1, min(50, (int) $request->input('limit', 30)));
        $cutoff = \Carbon\Carbon::today()->subDays($days);

        $activeRegs = \App\Models\MbkmRegistration::where('status', \App\Models\MbkmRegistration::STATUS_APPROVED)
            ->with(['student'])
            ->withMax('logbooks', 'log_date')
            ->get();

        $sent = 0;
        $skippedCooldown = 0;
        $deferredLimit = 0;
        $circuitTrippedMidRun = false;

        foreach ($activeRegs as $reg) {
            if (\App\Models\Setting::isWhatsAppCircuitTripped()) {
                $circuitTrippedMidRun = true;
                break;
            }

            if ($reg->start_date && $reg->start_date->gt(\Carbon\Carbon::today())) {
                continue;
            }

            $lastLogDate = $reg->logbooks_max_log_date
                ? \Carbon\Carbon::parse($reg->logbooks_max_log_date)->startOfDay()
                : null;

            if ($lastLogDate) {
                if ($lastLogDate->gt($cutoff)) {
                    continue;
                }
                $daysSince = (int) $lastLogDate->diffInDays(\Carbon\Carbon::today());
                $formattedLast = $lastLogDate->translatedFormat('d M Y');
            } else {
                $baseline = ($reg->start_date ?? $reg->created_at)?->copy()->startOfDay();
                if (! $baseline || $baseline->gt($cutoff)) {
                    continue;
                }
                $daysSince = (int) $baseline->diffInDays(\Carbon\Carbon::today());
                $formattedLast = null;
            }

            if ($notifier->isLogbookRecentlyReminded($reg)) {
                $skippedCooldown++;
                continue;
            }

            if ($sent >= $maxBatch) {
                $deferredLimit++;
                continue;
            }

            if ($notifier->logbookOverdue($reg, $formattedLast, $daysSince, true)) {
                $sent++;
            }
        }

        if ($circuitTrippedMidRun && $sent === 0) {
            return redirect()->route('mbkm.students.index')
                ->with('error', 'Pengiriman dihentikan otomatis karena gateway WhatsApp mendeteksi batasan/gangguan.');
        }

        if ($sent > 0) {
            $notes = [];
            if ($skippedCooldown > 0) {
                $notes[] = "{$skippedCooldown} dilewati (jeda 3 hari)";
            }
            if ($deferredLimit > 0) {
                $notes[] = "{$deferredLimit} ditunda ke batch berikutnya (batas {$maxBatch}/klik)";
            }
            if ($circuitTrippedMidRun) {
                $notes[] = 'sisanya dijeda otomatis karena peringatan gateway';
            }
            $suffix = $notes !== [] ? ' (' . implode(', ', $notes) . ').' : '.';

            return redirect()->route('mbkm.students.index')
                ->with('success', "Pengingat WhatsApp tunggakan logbook dijadwalkan bertahap dengan jeda acak 30–55 detik ke {$sent} mahasiswa MBKM{$suffix}");
        }

        if ($skippedCooldown > 0) {
            return redirect()->route('mbkm.students.index')
                ->with('success', "Seluruh mahasiswa yang menunggak ({$skippedCooldown} mahasiswa) sudah menerima pengingat dalam 3 hari terakhir (jeda anti-spam aktif).");
        }

        return redirect()->route('mbkm.students.index')
            ->with('success', "Tidak ada mahasiswa MBKM aktif yang menunggak logbook lebih dari {$days} hari (atau nomor/gateway WA belum aktif).");
    }
}
