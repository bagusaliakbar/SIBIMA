<?php

namespace App\Http\Controllers;

use App\Exports\MbkmSeminarImportTemplateExport;
use App\Models\AcademicPeriod;
use App\Models\MbkmRegistration;
use App\Models\MbkmSeminar;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class MbkmSeminarController extends Controller
{
    /**
     * Display role-scoped MBKM Seminar (UTS & UAS) schedule and evaluations.
     */
    public function index(Request $request)
    {
        session(['active_module' => 'mbkm']);

        $user = Auth::user();
        if ($user->role === 'mitra') {
            return redirect()->route('mbkm.students.index');
        }

        $periods = AcademicPeriod::orderByDesc('code')->get();
        $activePeriod = $periods->firstWhere('is_active', true) ?? $periods->first();
        $selectedPeriodId = $request->filled('period_id')
            ? ($request->input('period_id') === 'all' ? null : (int) $request->input('period_id'))
            : ($activePeriod?->id);

        $activeStage = in_array($request->input('stage'), [MbkmSeminar::STAGE_UTS, MbkmSeminar::STAGE_UAS, 'all'], true)
            ? $request->input('stage')
            : MbkmSeminar::STAGE_UTS;
        $statusFilter = $request->input('status', 'all');
        $search = trim((string) $request->input('search', ''));

        $baseQuery = MbkmSeminar::query()
            ->with([
                'registration.academicPeriod',
                'registration.supervisor:id,name',
                'registration.supervisor2:id,name,role',
                'registration.mitraUser:id,name',
                'student' => fn ($q) => $q->selectRaw("id, name, identifier, study_program, entry_year, CASE WHEN avatar IS NOT NULL AND avatar != '' THEN 1 ELSE 0 END as has_avatar"),
                'examiner:id,name',
                'scheduler:id,name',
            ]);

        $this->applyRoleScope($baseQuery, $user);

        if ($selectedPeriodId) {
            $baseQuery->whereHas('registration', fn ($q) => $q->where('academic_period_id', $selectedPeriodId));
        }

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('room_or_link', 'like', "%{$search}%")
                    ->orWhereHas('student', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('identifier', 'like', "%{$search}%");
                    })
                    ->orWhereHas('registration', function ($rq) use ($search) {
                        $rq->where('partner_name', 'like', "%{$search}%")
                            ->orWhere('activity_title', 'like', "%{$search}%");
                    });
            });
        }

        $statsQuery = clone $baseQuery;
        $stats = [
            'total' => (clone $statsQuery)->count(),
            'uts' => (clone $statsQuery)->where('stage', MbkmSeminar::STAGE_UTS)->count(),
            'uas' => (clone $statsQuery)->where('stage', MbkmSeminar::STAGE_UAS)->count(),
            'completed' => (clone $statsQuery)->where('status', MbkmSeminar::STATUS_COMPLETED)->count(),
            'revision' => (clone $statsQuery)->where('status', MbkmSeminar::STATUS_REVISION)->count(),
        ];

        $listQuery = clone $baseQuery;
        if ($activeStage !== 'all') {
            $listQuery->where('stage', $activeStage);
        }
        if ($statusFilter !== 'all' && array_key_exists($statusFilter, MbkmSeminar::STATUSES)) {
            $listQuery->where('status', $statusFilter);
        }

        $seminars = $listQuery
            ->orderBy('seminar_date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);
        $eligibleRegistrations = collect();
        $examiners = collect();

        if ($isManager) {
            $regQuery = MbkmRegistration::query()
                ->with(['academicPeriod', 'student:id,name,identifier', 'supervisor:id,name', 'supervisor2:id,name'])
                ->whereIn('status', [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED]);

            if ($selectedPeriodId) {
                $regQuery->where('academic_period_id', $selectedPeriodId);
            }

            $eligibleRegistrations = $regQuery->orderByDesc('created_at')->get();
            $examiners = User::whereIn('role', ['dosen', 'kaprodi'])
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'role']);
        }

        return view('mbkm.seminars', compact(
            'user',
            'periods',
            'activePeriod',
            'selectedPeriodId',
            'activeStage',
            'statusFilter',
            'search',
            'stats',
            'seminars',
            'isManager',
            'eligibleRegistrations',
            'examiners'
        ));
    }

    /**
     * Batch or single schedule UTS / UAS seminar for approved MBKM students (admin/kaprodi).
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        if (! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Hanya Admin/Kaprodi yang dapat menjadwalkan Seminar MBKM.');
        }

        $validated = $request->validate([
            'mbkm_registration_ids' => ['required', 'array', 'min:1'],
            'mbkm_registration_ids.*' => ['integer', 'exists:mbkm_registrations,id'],
            'stage' => ['required', 'in:uts,uas'],
            'seminar_date' => ['required', 'date'],
            'start_time' => ['nullable', 'string', 'max:10'],
            'end_time' => ['nullable', 'string', 'max:10'],
            'delivery_mode' => ['required', 'in:' . implode(',', array_keys(MbkmSeminar::DELIVERY_MODES))],
            'room_or_link' => ['nullable', 'string', 'max:255'],
            'examiner_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $registrations = MbkmRegistration::whereIn('id', $validated['mbkm_registration_ids'])->get();
        $count = 0;
        $waNotifier = app(\App\Services\MbkmWhatsAppNotifier::class);

        foreach ($registrations as $registration) {
            $seminar = MbkmSeminar::updateOrCreate(
                [
                    'mbkm_registration_id' => $registration->id,
                    'stage' => $validated['stage'],
                ],
                [
                    'student_id' => $registration->student_id,
                    'seminar_date' => $validated['seminar_date'],
                    'start_time' => ($validated['start_time'] ?? null) ?: null,
                    'end_time' => ($validated['end_time'] ?? null) ?: null,
                    'delivery_mode' => $validated['delivery_mode'],
                    'room_or_link' => ($validated['room_or_link'] ?? null) ?: null,
                    'examiner_id' => $validated['examiner_id'] ?? null,
                    'scheduled_by' => $user->id,
                ]
            );
            if ($validated['stage'] === MbkmSeminar::STAGE_UAS) {
                $registration->syncScoresToUasSeminar();
            }
            $waNotifier->seminarScheduled($seminar);
            $count++;
        }

        $stageLabel = MbkmSeminar::STAGES[$validated['stage']];

        return redirect()->route('mbkm.seminars.index', ['stage' => $validated['stage']])
            ->with('success', "Jadwal {$stageLabel} berhasil disimpan untuk {$count} mahasiswa.");
    }

    /**
     * Update an existing MBKM seminar schedule (admin/kaprodi).
     */
    public function update(Request $request, MbkmSeminar $seminar)
    {
        $user = Auth::user();
        if (! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Hanya Admin/Kaprodi yang dapat mengubah jadwal Seminar MBKM.');
        }

        $validated = $request->validate([
            'seminar_date' => ['required', 'date'],
            'start_time' => ['nullable', 'string', 'max:10'],
            'end_time' => ['nullable', 'string', 'max:10'],
            'delivery_mode' => ['required', 'in:' . implode(',', array_keys(MbkmSeminar::DELIVERY_MODES))],
            'room_or_link' => ['nullable', 'string', 'max:255'],
            'examiner_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['nullable', 'in:' . implode(',', array_keys(MbkmSeminar::STATUSES))],
        ]);

        $updateData = [
            'seminar_date' => $validated['seminar_date'],
            'start_time' => ($validated['start_time'] ?? null) ?: null,
            'end_time' => ($validated['end_time'] ?? null) ?: null,
            'delivery_mode' => $validated['delivery_mode'],
            'room_or_link' => ($validated['room_or_link'] ?? null) ?: null,
            'examiner_id' => $validated['examiner_id'] ?? null,
        ];
        if (! empty($validated['status'])) {
            $updateData['status'] = $validated['status'];
        }

        $seminar->update($updateData);

        return back()->with('success', 'Jadwal Seminar MBKM berhasil diperbarui.');
    }

    /**
     * Allow student owner to submit Google Drive presentation link.
     */
    public function submitPresentation(Request $request, MbkmSeminar $seminar)
    {
        $user = Auth::user();
        if ($user->role !== 'mahasiswa' || (int) $seminar->student_id !== (int) $user->id) {
            abort(403, 'Anda tidak berhak mengunggah tautan presentasi untuk seminar ini.');
        }

        $validated = $request->validate([
            'presentation_url' => ['required', 'url', 'max:500'],
        ]);

        $seminar->update(['presentation_url' => $validated['presentation_url']]);

        return back()->with('success', 'Tautan slide / berkas presentasi seminar berhasil disimpan.');
    }

    /**
     * Evaluate seminar: UTS = revision notes only (scores forced null); UAS = notes + P1/P2/Examiner scores.
     */
    public function evaluate(Request $request, MbkmSeminar $seminar)
    {
        $user = Auth::user();
        $seminar->loadMissing('registration');
        $registration = $seminar->registration;

        if (! $registration) {
            abort(404);
        }

        $roles = $this->resolveEvaluatorRoles($seminar, $registration, $user);
        if (empty($roles)) {
            abort(403, 'Anda tidak terdaftar sebagai pembimbing atau penguji pada seminar ini.');
        }

        $rules = [
            'status' => ['nullable', 'in:' . implode(',', array_keys(MbkmSeminar::STATUSES))],
            'supervisor1_notes' => ['nullable', 'string', 'max:3000'],
            'supervisor2_notes' => ['nullable', 'string', 'max:3000'],
            'examiner_notes' => ['nullable', 'string', 'max:3000'],
        ];

        if ($seminar->stage === MbkmSeminar::STAGE_UAS) {
            $rules['supervisor1_score'] = ['nullable', 'numeric', 'min:0', 'max:100'];
            $rules['supervisor2_score'] = ['nullable', 'numeric', 'min:0', 'max:100'];
            $rules['examiner_score'] = ['nullable', 'numeric', 'min:0', 'max:100'];
        }

        $validated = $request->validate($rules);

        if ($roles['p1']) {
            if (array_key_exists('supervisor1_notes', $validated)) {
                $seminar->supervisor1_notes = $validated['supervisor1_notes'];
            }
            if ($seminar->stage === MbkmSeminar::STAGE_UAS && array_key_exists('supervisor1_score', $validated)) {
                $seminar->supervisor1_score = $validated['supervisor1_score'];
            }
        }

        if ($roles['p2']) {
            if ($registration->isSupervisor2Mitra()) {
                $seminar->supervisor2_notes = null;
            } elseif (array_key_exists('supervisor2_notes', $validated)) {
                $seminar->supervisor2_notes = $validated['supervisor2_notes'];
            }
            if ($seminar->stage === MbkmSeminar::STAGE_UAS && array_key_exists('supervisor2_score', $validated)) {
                $seminar->supervisor2_score = $validated['supervisor2_score'];
            }
        }

        if ($roles['examiner']) {
            if (array_key_exists('examiner_notes', $validated)) {
                $seminar->examiner_notes = $validated['examiner_notes'];
            }
            if ($seminar->stage === MbkmSeminar::STAGE_UAS && array_key_exists('examiner_score', $validated)) {
                $seminar->examiner_score = $validated['examiner_score'];
            }
        }

        $seminar->recalculateScore();
        $seminar->status = ! empty($validated['status'])
            ? $validated['status']
            : MbkmSeminar::STATUS_COMPLETED;

        $seminar->save();

        $hasScoreInput = array_key_exists('supervisor1_score', $validated)
            || array_key_exists('supervisor2_score', $validated)
            || array_key_exists('examiner_score', $validated);

        $msg = $seminar->stage === MbkmSeminar::STAGE_UTS
            ? 'Catatan revisi Seminar UTS berhasil disimpan.'
            : ($hasScoreInput
                ? 'Penilaian dan catatan Seminar UAS berhasil disimpan.'
                : 'Catatan revisi Seminar UAS berhasil disimpan.');

        return back()->with('success', $msg);
    }

    /**
     * Delete a seminar schedule (admin/kaprodi).
     */
    public function destroy(MbkmSeminar $seminar)
    {
        $user = Auth::user();
        if (! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Hanya Admin/Kaprodi yang dapat menghapus jadwal Seminar MBKM.');
        }

        $seminar->delete();

        return back()->with('success', 'Jadwal Seminar MBKM berhasil dihapus.');
    }

    /**
     * Stream A4 Landscape MBKM Seminar schedule PDF with full-width SIBIMA letterhead.
     */
    public function printSchedulePdf(Request $request)
    {
        $user = Auth::user();
        $stage = in_array($request->input('stage'), [MbkmSeminar::STAGE_UTS, MbkmSeminar::STAGE_UAS], true)
            ? $request->input('stage')
            : null;
        $periodId = $request->filled('period_id') && $request->input('period_id') !== 'all'
            ? (int) $request->input('period_id')
            : null;

        $query = MbkmSeminar::query()
            ->with([
                'registration.academicPeriod',
                'registration.supervisor:id,name',
                'registration.supervisor2:id,name,role',
                'registration.mitraUser:id,name',
                'student:id,name,identifier,study_program',
                'examiner:id,name',
            ]);

        $this->applyRoleScope($query, $user);

        if ($stage) {
            $query->where('stage', $stage);
        }
        if ($periodId) {
            $query->whereHas('registration', fn ($q) => $q->where('academic_period_id', $periodId));
        }

        $seminars = $query->orderBy('seminar_date')->orderBy('start_time')->orderBy('id')->get();
        $period = $periodId ? AcademicPeriod::find($periodId) : null;
        $kopAssets = $this->resolveKopAssets();

        $pdf = Pdf::loadView('mbkm.seminar_schedule_pdf', [
            'seminars' => $seminars,
            'stage' => $stage,
            'period' => $period,
            'logoBase64' => $kopAssets['logoBase64'],
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('jadwal-seminar-mbkm.pdf');
    }

    /**
     * Stream A4 Portrait Berita Acara Seminar MBKM PDF with standard SIBIMA letterhead.
     */
    public function printBeritaAcaraPdf(MbkmSeminar $seminar)
    {
        $user = Auth::user();
        $seminar->load([
            'registration.academicPeriod',
            'registration.supervisor:id,name,identifier',
            'registration.supervisor2:id,name,identifier,role',
            'registration.mitraUser:id,name',
            'student:id,name,identifier,study_program,entry_year',
            'examiner:id,name,identifier',
        ]);

        $registration = $seminar->registration;
        $isOwner = (int) $seminar->student_id === (int) $user->id;
        $roles = $registration ? $this->resolveEvaluatorRoles($seminar, $registration, $user) : [];

        if (! $isOwner && empty($roles)) {
            abort(403, 'Anda tidak memiliki akses ke Berita Acara Seminar MBKM ini.');
        }

        $kopAssets = $this->resolveKopAssets();

        $pdf = Pdf::loadView('mbkm.seminar_berita_acara_pdf', [
            'seminar' => $seminar,
            'registration' => $registration,
            'kopBase64' => $kopAssets['kopBase64'],
            'logoBase64' => $kopAssets['logoBase64'],
        ])->setPaper('a4', 'portrait');

        $npm = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($seminar->student?->identifier ?? 'mahasiswa'));

        return $pdf->stream("berita-acara-seminar-{$seminar->stage}-mbkm-{$npm}.pdf");
    }

    /**
     * Download Excel template for importing MBKM seminar schedules.
     */
    public function downloadImportTemplate()
    {
        $user = Auth::user();
        if (! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Hanya Admin/Kaprodi yang dapat mengunduh template import Seminar MBKM.');
        }

        return Excel::download(new MbkmSeminarImportTemplateExport(), 'template-import-seminar-mbkm.xlsx');
    }

    /**
     * Import MBKM seminar schedules from Excel/CSV idempotently (admin/kaprodi).
     */
    public function importExcel(Request $request)
    {
        $user = Auth::user();
        if (! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Hanya Admin/Kaprodi yang dapat mengimpor jadwal Seminar MBKM.');
        }

        $validated = $request->validate([
            'academic_period_id' => ['required', 'integer', 'exists:academic_periods,id'],
            'default_stage' => ['required', 'in:uts,uas'],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ]);

        $sheets = Excel::toArray([], $request->file('file'));
        $rows = $sheets[0] ?? [];

        if (count($rows) < 2) {
            return back()->with('error', 'Berkas Excel kosong atau tidak memiliki baris data.');
        }

        $headerRow = array_map(
            fn ($h) => strtolower(trim((string) preg_replace('/[^a-zA-Z0-9_]+/', '_', (string) $h), '_')),
            $rows[0]
        );
        $colIndex = array_flip($headerRow);

        $npmCol = $colIndex['npm'] ?? $colIndex['nim'] ?? null;
        if ($npmCol === null) {
            return back()->with('error', 'Kolom wajib "npm" tidak ditemukan pada baris header.');
        }

        $studentsByNormNim = User::where('role', 'mahasiswa')
            ->whereNotNull('identifier')
            ->get(['id', 'identifier'])
            ->keyBy(fn (User $u) => preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim((string) $u->identifier))));

        $examiners = User::whereIn('role', ['dosen', 'kaprodi'])
            ->where('is_active', true)
            ->get(['id', 'identifier', 'name']);

        $examinerById = [];
        $examinerByName = [];
        foreach ($examiners as $ex) {
            if (! empty($ex->identifier)) {
                $examinerById[preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim((string) $ex->identifier)))] = $ex->id;
            }
            $examinerByName[preg_replace('/\s+/', ' ', mb_strtolower(trim((string) $ex->name)))] = $ex->id;
        }

        $resolveExaminerId = function (string $raw) use ($examinerById, $examinerByName): ?int {
            if ($raw === '') {
                return null;
            }
            $normId = preg_replace('/[^a-z0-9]/', '', mb_strtolower($raw));
            $normName = preg_replace('/\s+/', ' ', mb_strtolower($raw));
            if (isset($examinerById[$normId])) {
                return $examinerById[$normId];
            }
            if (isset($examinerByName[$normName])) {
                return $examinerByName[$normName];
            }
            foreach ($examinerByName as $nameKey => $id) {
                if ($normName !== '' && str_contains($nameKey, $normName)) {
                    return $id;
                }
            }

            return null;
        };

        $cell = function (array $row, array $keys) use ($colIndex): string {
            foreach ($keys as $key) {
                if (isset($colIndex[$key]) && array_key_exists($colIndex[$key], $row)) {
                    $val = trim((string) ($row[$colIndex[$key]] ?? ''));
                    if ($val !== '') {
                        return $val;
                    }
                }
            }

            return '';
        };

        $parseDate = function ($raw): ?string {
            if ($raw === null || $raw === '') {
                return null;
            }
            if (is_numeric($raw)) {
                try {
                    return ExcelDate::excelToDateTimeObject((float) $raw)->format('Y-m-d');
                } catch (\Throwable) {
                    return null;
                }
            }
            try {
                return Carbon::parse(trim((string) $raw))->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        };

        $parseTime = function ($raw): ?string {
            if ($raw === null || $raw === '') {
                return null;
            }
            if (is_numeric($raw)) {
                try {
                    return ExcelDate::excelToDateTimeObject((float) $raw)->format('H:i');
                } catch (\Throwable) {
                    return null;
                }
            }
            $str = str_replace('.', ':', trim((string) $raw));
            if (preg_match('/^(\d{1,2}):(\d{2})/', $str, $m)) {
                return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
            }

            return null;
        };

        $saved = 0;
        $skipped = 0;

        foreach (array_slice($rows, 1) as $row) {
            $rawNpm = trim((string) ($row[$npmCol] ?? ''));
            $normNpm = preg_replace('/[^a-z0-9]/', '', mb_strtolower($rawNpm));
            if ($normNpm === '' || ! isset($studentsByNormNim[$normNpm])) {
                $skipped++;
                continue;
            }

            $student = $studentsByNormNim[$normNpm];
            $registration = MbkmRegistration::query()
                ->where('student_id', $student->id)
                ->where('academic_period_id', (int) $validated['academic_period_id'])
                ->where('status', '!=', MbkmRegistration::STATUS_REJECTED)
                ->orderByDesc('created_at')
                ->first();

            if (! $registration) {
                $skipped++;
                continue;
            }

            $rawStage = mb_strtolower($cell($row, ['tahap', 'stage']));
            $stage = in_array($rawStage, [MbkmSeminar::STAGE_UTS, MbkmSeminar::STAGE_UAS], true)
                ? $rawStage
                : $validated['default_stage'];

            $rawDate = isset($colIndex['tanggal_seminar']) ? ($row[$colIndex['tanggal_seminar']] ?? null)
                : (isset($colIndex['tanggal']) ? ($row[$colIndex['tanggal']] ?? null) : null);
            $seminarDate = $parseDate($rawDate);
            if (! $seminarDate) {
                $skipped++;
                continue;
            }

            $rawStart = isset($colIndex['jam_mulai']) ? ($row[$colIndex['jam_mulai']] ?? null) : null;
            $rawEnd = isset($colIndex['jam_selesai']) ? ($row[$colIndex['jam_selesai']] ?? null) : null;
            $rawMode = mb_strtolower($cell($row, ['metode', 'delivery_mode']));
            $deliveryMode = in_array($rawMode, ['daring', 'online'], true) ? 'daring' : 'luring';
            $roomOrLink = $cell($row, ['ruang_atau_link', 'ruangan', 'room_or_link']);
            $examinerId = $resolveExaminerId($cell($row, ['penguji', 'dosen_penguji', 'examiner']));

            MbkmSeminar::updateOrCreate(
                [
                    'mbkm_registration_id' => $registration->id,
                    'stage' => $stage,
                ],
                [
                    'student_id' => $registration->student_id,
                    'seminar_date' => $seminarDate,
                    'start_time' => $parseTime($rawStart),
                    'end_time' => $parseTime($rawEnd),
                    'delivery_mode' => $deliveryMode,
                    'room_or_link' => $roomOrLink !== '' ? $roomOrLink : null,
                    'examiner_id' => $examinerId,
                    'scheduled_by' => $user->id,
                ]
            );
            $saved++;
        }

        $msg = "Import jadwal Seminar MBKM selesai: {$saved} data disimpan/diperbarui";
        if ($skipped > 0) {
            $msg .= ", {$skipped} baris dilewati (NPM/registrasi/tanggal tidak valid)";
        }

        return redirect()->route('mbkm.seminars.index', ['stage' => $validated['default_stage']])
            ->with('success', $msg . '.');
    }

    private function applyRoleScope($query, User $user): void
    {
        if ($user->role === 'mahasiswa') {
            $query->where('student_id', $user->id);
        } elseif ($user->role === 'dosen') {
            $query->where(function ($q) use ($user) {
                $q->where('examiner_id', $user->id)
                    ->orWhereHas('registration', fn ($rq) => $rq->where('supervisor_id', $user->id)->orWhere('supervisor2_id', $user->id));
            });
        } elseif ($user->role === 'mitra') {
            $query->whereHas('registration', fn ($rq) => $rq->where('supervisor2_id', $user->id)->orWhere('mitra_user_id', $user->id));
        }
    }

    private function resolveEvaluatorRoles(MbkmSeminar $seminar, MbkmRegistration $registration, User $user): array
    {
        if ($user->role === 'mitra') {
            return [];
        }

        if (in_array($user->role, ['admin', 'kaprodi'], true)) {
            return ['p1' => true, 'p2' => true, 'examiner' => true];
        }

        $p1 = (int) $registration->supervisor_id === (int) $user->id;
        $p2 = (int) $registration->supervisor2_id === (int) $user->id
            || (int) $registration->mitra_user_id === (int) $user->id;
        $examiner = (int) $seminar->examiner_id === (int) $user->id;

        if (! $p1 && ! $p2 && ! $examiner) {
            return [];
        }

        return ['p1' => $p1, 'p2' => $p2, 'examiner' => $examiner];
    }

    private function resolveKopAssets(): array
    {
        $kopBase64 = null;
        $logoBase64 = null;

        if (! extension_loaded('gd')) {
            return ['kopBase64' => null, 'logoBase64' => null];
        }

        foreach ([
            public_path('images/kop_fasilkom.png'),
            public_path('kop_fasilkom.png'),
            base_path('public/images/kop_fasilkom.png'),
            base_path('public/kop_fasilkom.png'),
            resource_path('images/kop_fasilkom.png'),
        ] as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                $kopBase64 = base64_encode(file_get_contents($candidate));
                break;
            }
        }

        foreach ([public_path('logo_unsub.png'), base_path('logo_unsub.png')] as $candidate) {
            if (is_file($candidate) && is_readable($candidate)) {
                $logoBase64 = base64_encode(file_get_contents($candidate));
                break;
            }
        }

        return ['kopBase64' => $kopBase64, 'logoBase64' => $logoBase64];
    }
}
