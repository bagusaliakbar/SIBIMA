<?php

namespace App\Http\Controllers;

use App\Exports\SatisfactionSurveyExport;
use App\Exports\SatisfactionSurveyTemplateExport;
use App\Exports\TracerStudyImportTemplateExport;
use App\Exports\TracerStudyKemdiktiExport;
use App\Models\AcademicPeriod;
use App\Models\AlumniProfile;
use App\Models\EmployerSatisfactionSurvey;
use App\Models\Graduation;
use App\Models\SatisfactionSurvey;
use App\Models\SatisfactionSurveyQuestion;
use App\Models\TracerStudyResponse;
use App\Models\User;
use App\Rules\Turnstile;
use App\Services\WhatsAppService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class TracerStudyController extends Controller
{
    private function ensureModuleAccess(): User
    {
        $user = Auth::user();
        $allowedRoles = config('modules.items.tracer_study.roles', ['mahasiswa', 'dosen', 'kaprodi', 'admin', 'mitra']);
        if (! $user || ! in_array($user->role, $allowedRoles, true)) {
            abort(403, 'Anda tidak memiliki akses ke modul Tracer Study & Survei Kepuasan.');
        }

        return $user;
    }

    private function canFillSatisfactionCategory(User $user, string $category): bool
    {
        return match ($category) {
            'mahasiswa', 'mahasiswa_pendidikan' => $user->role === 'mahasiswa' && ! $user->isAlumniEligible(),
            'dosen' => $user->role === 'dosen',
            'tendik' => in_array($user->role, ['tendik', 'staff'], true),
            'mitra' => $user->role === 'mitra',
            'alumni' => $user->role === 'mahasiswa' && $user->isAlumniEligible(),
            default => false,
        };
    }

    private function ensureManager(): User
    {
        $user = $this->ensureModuleAccess();
        if (! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Hanya Admin atau Kaprodi yang dapat melakukan tindakan ini.');
        }

        return $user;
    }

    private function resolveSelectedPeriod(Request $request): array
    {
        $activePeriod = null;
        $periods = collect();

        try {
            $activePeriod = AcademicPeriod::activeFor('tracer');
            $periods = AcademicPeriod::orderByDesc('code')->get();
        } catch (\Throwable $e) {
            $activePeriod = null;
            $periods = collect();
        }

        $requested = $request->query('academic_period_id');
        if ($requested === 'all') {
            $selectedPeriodId = null;
        } elseif ($requested !== null && $requested !== '' && is_numeric($requested)) {
            $selectedPeriodId = (int) $requested;
        } else {
            $selectedPeriodId = $activePeriod?->id;
        }

        return [$activePeriod, $periods, $selectedPeriodId];
    }

    public function dashboard(Request $request)
    {
        $user = $this->ensureManager();
        [$activePeriod, $periods, $selectedPeriodId] = $this->resolveSelectedPeriod($request);

        $tracerQuery = TracerStudyResponse::query();
        if ($selectedPeriodId !== null) {
            $tracerQuery->where('academic_period_id', $selectedPeriodId);
        }

        $allTracers = (clone $tracerQuery)->orderByDesc('created_at')->orderByDesc('id')->get();
        $totalResponses = $allTracers->count();
        $verifiedResponses = $allTracers->where('status', 'verified')->count();
        $absorbedCount = $allTracers->whereIn('f8', [1, 3, 4])->count();
        $absorptionRate = $totalResponses > 0 ? round(($absorbedCount / $totalResponses) * 100, 1) : 0.0;

        $waitingValues = $allTracers->pluck('f502')->filter(fn ($v) => $v !== null && is_numeric($v) && (float) $v >= 0);
        $avgWaitingMonths = $waitingValues->isNotEmpty() ? round((float) $waitingValues->avg(), 1) : 0.0;

        $f8Distribution = collect(TracerStudyResponse::F8_OPTIONS)->map(function (string $label, int $code) use ($allTracers, $totalResponses) {
            $count = $allTracers->where('f8', $code)->count();
            return [
                'code' => $code,
                'label' => $label,
                'count' => $count,
                'pct' => $totalResponses > 0 ? round(($count / $totalResponses) * 100, 1) : 0.0,
            ];
        })->values();

        $surveyQuery = SatisfactionSurvey::query();
        if ($selectedPeriodId !== null) {
            $surveyQuery->where('academic_period_id', $selectedPeriodId);
        }
        $allSurveys = $surveyQuery->get(['id', 'category', 'score_reliability', 'score_responsiveness', 'score_assurance', 'score_empathy', 'score_tangibles']);
        $employerSurveyCount = EmployerSatisfactionSurvey::query()->count();

        $categorySummaries = collect(SatisfactionSurvey::CATEGORIES)->map(function (array $meta, string $key) use ($allSurveys) {
            $sub = $allSurveys->where('category', $key);
            $scores = $sub->map(function ($s) {
                $vals = collect([
                    $s->score_reliability,
                    $s->score_responsiveness,
                    $s->score_assurance,
                    $s->score_empathy,
                    $s->score_tangibles,
                ])->filter(fn ($v) => $v !== null && $v > 0);
                return $vals->isNotEmpty() ? $vals->avg() : null;
            })->filter();

            return [
                'key' => $key,
                'label' => $meta['short_label'] ?? $meta['label'] ?? ucfirst($key),
                'count' => $sub->count(),
                'avg_score' => $scores->isNotEmpty() ? round((float) $scores->avg(), 2) : 0.0,
            ];
        })->values();

        $recentTracers = $allTracers->take(8)->values();

        return view('tracer-study.dashboard', compact(
            'user',
            'activePeriod',
            'periods',
            'selectedPeriodId',
            'totalResponses',
            'verifiedResponses',
            'absorbedCount',
            'absorptionRate',
            'avgWaitingMonths',
            'f8Distribution',
            'allSurveys',
            'employerSurveyCount',
            'categorySummaries',
            'recentTracers'
        ));
    }

    private function buildFilteredQuery(Request $request, ?int $selectedPeriodId = null): Builder
    {
        $query = TracerStudyResponse::query()->with(['alumniProfile', 'verifier', 'academicPeriod']);

        if ($selectedPeriodId !== null) {
            $query->where('academic_period_id', $selectedPeriodId);
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $like = '%' . $search . '%';
            $query->where(function (Builder $sub) use ($like) {
                $sub->where('nim', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('company_name', 'like', $like)
                    ->orWhere('f5a2', 'like', $like);
            });
        }

        if ($surveyYear = $request->query('survey_year')) {
            $query->where('survey_year', (int) $surveyYear);
        }

        if ($academicYear = trim((string) $request->query('academic_year', ''))) {
            $query->where('academic_year', $academicYear);
        }

        if ($gradYear = $request->query('graduation_year')) {
            $query->where('graduation_year', (int) $gradYear);
        }

        if ($prodi = trim((string) $request->query('study_program', ''))) {
            $query->where('study_program', $prodi);
        }

        if ($f8 = $request->query('f8')) {
            $query->where('f8', (int) $f8);
        }

        return $query->orderByDesc('survey_year')->orderByDesc('updated_at');
    }

    public function index(Request $request)
    {
        $user = $this->ensureModuleAccess();
        if (in_array($user->role, ['dosen', 'mitra'], true) || ($user->role === 'mahasiswa' && ! $user->isAlumniEligible())) {
            return redirect()->route('tracer-study.employer-surveys');
        }
        if ($user->role === 'mahasiswa') {
            return redirect()->route('tracer-study.questionnaire');
        }

        $canManage = in_array($user->role, ['admin', 'kaprodi'], true);
        [$activePeriod, $periods, $selectedPeriodId] = $this->resolveSelectedPeriod($request);

        $filteredQuery = $this->buildFilteredQuery($request, $selectedPeriodId);
        $allResponses = (clone $filteredQuery)->get();
        $responses = $filteredQuery->paginate(15)->withQueryString();

        $totalRespondents = $allResponses->count();
        $ikuAbsorbed = $allResponses->whereIn('f8', [1, 3, 4])->count();
        $ikuAbsorptionRate = $totalRespondents > 0 ? round(($ikuAbsorbed / $totalRespondents) * 100, 1) : 0.0;

        $waitingList = $allResponses->pluck('f502')->filter(fn ($v) => $v !== null);
        $avgWaitingMonths = $waitingList->isNotEmpty() ? round($waitingList->avg(), 1) : 0.0;

        $employerAll = EmployerSatisfactionSurvey::query()
            ->when($selectedPeriodId !== null, fn ($q) => $q->where('academic_period_id', $selectedPeriodId))
            ->get();
        $employerCount = $employerAll->count();
        $employerAvgScore = $employerCount > 0
            ? round($employerAll->avg(fn (EmployerSatisfactionSurvey $s) => $s->averageScore()), 2)
            : 0.0;

        $approvedCount = $allResponses->where('status', 'approved')->count();
        $workingRespondents = $allResponses->whereIn('f8', [1, 3]);
        $underSixMonthsCount = $workingRespondents->filter(function (TracerStudyResponse $r) {
            $extra = is_array($r->extra_answers) ? $r->extra_answers : [];

            return (string) ($extra['f504'] ?? '') === '1' || ($r->f502 !== null && $r->f502 <= 6);
        })->count();
        $underSixMonthsRate = $workingRespondents->isNotEmpty()
            ? round(($underSixMonthsCount / $workingRespondents->count()) * 100, 1)
            : 0.0;

        $salaryList = $allResponses->pluck('f505')->filter(fn ($v) => $v !== null && $v > 0);
        $avgSalary = $salaryList->isNotEmpty() ? (int) round($salaryList->avg()) : 0;

        $f14Filled = $allResponses->filter(fn (TracerStudyResponse $r) => $r->f14 !== null);
        $f14RelevantCount = $f14Filled->filter(fn (TracerStudyResponse $r) => in_array((int) $r->f14, [1, 2], true))->count();
        $f14RelevantRate = $f14Filled->isNotEmpty()
            ? round(($f14RelevantCount / $f14Filled->count()) * 100, 1)
            : 0.0;

        $kpis = [
            'total_respondents' => $totalRespondents,
            'approved_count' => $approvedCount,
            'iku_absorption_rate' => $ikuAbsorptionRate,
            'avg_waiting_months' => $avgWaitingMonths,
            'under_six_months_rate' => $underSixMonthsRate,
            'avg_salary' => $avgSalary,
            'f14_relevant_rate' => $f14RelevantRate,
            'employer_count' => $employerCount,
            'employer_avg_score' => $employerAvgScore,
        ];

        $competencyShortLabels = [
            'etika' => 'Etika',
            'keahlian' => 'Keahlian Ilmu',
            'bahasa_inggris' => 'B. Inggris',
            'teknologi_informasi' => 'Tek. Informasi',
            'komunikasi' => 'Komunikasi',
            'kerja_sama' => 'Kerja Sama',
            'pengembangan_diri' => 'Peng. Diri',
        ];
        $competencyChart = [
            'labels' => [],
            'lulus' => [],
            'kerja' => [],
        ];
        foreach (TracerStudyResponse::F17_COMPETENCIES as $key => $meta) {
            $competencyChart['labels'][] = $competencyShortLabels[$key] ?? $meta['label'];
            $lulusScores = $allResponses->map(function (TracerStudyResponse $r) use ($key, $meta) {
                $val = $r->competencies[$key] ?? ($r->extra_answers[$meta['lulus_code']] ?? null);

                return is_numeric($val) ? (float) $val : null;
            })->filter(fn ($v) => $v !== null);
            $kerjaScores = $allResponses->map(function (TracerStudyResponse $r) use ($meta) {
                $val = $r->extra_answers[$meta['kerja_code']] ?? null;

                return is_numeric($val) ? (float) $val : null;
            })->filter(fn ($v) => $v !== null);

            $competencyChart['lulus'][] = $lulusScores->isNotEmpty() ? round($lulusScores->avg(), 2) : 0;
            $competencyChart['kerja'][] = $kerjaScores->isNotEmpty() ? round($kerjaScores->avg(), 2) : 0;
        }

        $f8Chart = [
            'labels' => array_values(TracerStudyResponse::F8_OPTIONS),
            'values' => array_map(
                fn ($code) => $allResponses->where('f8', $code)->count(),
                array_keys(TracerStudyResponse::F8_OPTIONS)
            ),
        ];

        $f14Chart = [
            'labels' => array_values(TracerStudyResponse::F14_OPTIONS),
            'values' => array_map(
                fn ($code) => $allResponses->where('f14', $code)->count(),
                array_keys(TracerStudyResponse::F14_OPTIONS)
            ),
        ];

        $employerAspectChart = [
            'labels' => array_values(EmployerSatisfactionSurvey::ASPECTS),
            'values' => array_map(
                fn ($col) => $employerCount > 0 ? round((float) $employerAll->avg($col), 2) : 0,
                array_keys(EmployerSatisfactionSurvey::ASPECTS)
            ),
        ];

        $surveyYears = TracerStudyResponse::query()->distinct()->orderByDesc('survey_year')->pluck('survey_year');
        $academicYears = TracerStudyResponse::query()->whereNotNull('academic_year')->where('academic_year', '!=', '')->distinct()->orderByDesc('academic_year')->pluck('academic_year');
        $graduationYears = TracerStudyResponse::query()->whereNotNull('graduation_year')->distinct()->orderByDesc('graduation_year')->pluck('graduation_year');
        $studyPrograms = TracerStudyResponse::query()->whereNotNull('study_program')->where('study_program', '!=', '')->distinct()->orderBy('study_program')->pluck('study_program');

        $myResponse = null;
        if ($user->role === 'mahasiswa') {
            $myResponse = TracerStudyResponse::where('user_id', $user->id)
                ->when($user->identifier, fn ($q) => $q->orWhere('nim', $user->identifier))
                ->latest('survey_year')
                ->first();
        }

        $publicEmployerUrl = route('tracer-study.employer-survey.public');
        $publicTracerUrl = route('tracer-study.public.form');

        return view('tracer-study.index', compact(
            'user',
            'canManage',
            'responses',
            'kpis',
            'f8Chart',
            'f14Chart',
            'employerAspectChart',
            'competencyChart',
            'surveyYears',
            'academicYears',
            'graduationYears',
            'studyPrograms',
            'myResponse',
            'publicEmployerUrl',
            'publicTracerUrl',
            'activePeriod',
            'periods',
            'selectedPeriodId'
        ));
    }

    public function questionnaire()
    {
        $user = $this->ensureModuleAccess();
        if ($user->role !== 'mahasiswa') {
            abort(403, 'Pengisian kuesioner mandiri hanya untuk akun mahasiswa/alumni.');
        }
        if (! $user->isAlumniEligible()) {
            return redirect()->route('tracer-study.employer-surveys')
                ->with('info', 'Kuesioner Tracer Study hanya dapat diisi setelah Anda dinyatakan lulus / menjadi alumni.');
        }

        $currentYear = (int) date('Y');
        $nim = $user->identifier ?: ('USR-' . $user->id);
        $activePeriod = AcademicPeriod::activeFor('tracer');
        if (empty($validated['academic_year'])) {
            $validated['academic_year'] = TracerStudyResponse::defaultAcademicYear($activePeriod);
        }

        $response = TracerStudyResponse::query()
            ->when(
                $activePeriod,
                fn ($q) => $q->where('academic_period_id', $activePeriod->id),
                fn ($q) => $q->where('survey_year', $currentYear)
            )
            ->where(function ($q) use ($user, $nim) {
                $q->where('user_id', $user->id)->orWhere('nim', $nim);
            })
            ->first();

        if (! $response) {
            $profile = AlumniProfile::where('user_id', $user->id)
                ->orWhere('nim', $nim)
                ->first();
            $graduation = Graduation::where('student_id', $user->id)
                ->where('status', 'approved')
                ->latest('graduation_date')
                ->first();

            $response = new TracerStudyResponse([
                'survey_year' => $currentYear,
                'academic_year' => TracerStudyResponse::defaultAcademicYear($activePeriod),
                'nim' => $profile?->nim ?: $nim,
                'name' => $profile?->name ?: $user->name,
                'study_program' => $profile?->study_program ?: ($user->study_program ?: 'Sistem Informasi'),
                'graduation_year' => $profile?->graduation_year ?: $graduation?->graduation_date?->year,
                'email' => $profile?->email ?: $user->email,
                'phone_number' => $profile?->phone_number ?: $user->phone_number,
                'f8' => 1,
                'f502' => $profile?->waiting_period_months,
                'f5a2' => $profile?->current_city,
                'company_name' => $profile?->company_name,
                'job_title' => $profile?->job_title,
                'competencies' => [],
                'extra_answers' => [],
            ]);
        }

        $academicYearOptions = TracerStudyResponse::academicYearOptions();
        $defaultAcademicYear = TracerStudyResponse::defaultAcademicYear($activePeriod);

        return view('tracer-study.questionnaire', compact('user', 'response', 'activePeriod', 'academicYearOptions', 'defaultAcademicYear'));
    }

    public function submitQuestionnaire(Request $request)
    {
        $user = $this->ensureModuleAccess();
        if ($user->role !== 'mahasiswa') {
            abort(403, 'Pengisian kuesioner mandiri hanya untuk akun mahasiswa/alumni.');
        }
        if (! $user->isAlumniEligible()) {
            abort(403, 'Kuesioner Tracer Study hanya dapat diisi oleh mahasiswa yang sudah lulus / alumni.');
        }

        $validated = $request->validate([
            'survey_year' => ['required', 'integer', 'min:2015', 'max:2100'],
            'academic_year' => ['nullable', 'string', 'regex:/^\d{4}-\d{4}$/'],
            'nik' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:180'],
            'study_program' => ['nullable', 'string', 'max:120'],
            'graduation_year' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone_number' => ['nullable', 'string', 'max:40'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'f8' => ['required', Rule::in(array_keys(TracerStudyResponse::F8_OPTIONS))],
            'f502' => ['nullable', 'integer', 'min:0', 'max:120'],
            'f505' => ['nullable', 'integer', 'min:0'],
            'f5a1' => ['nullable', 'string', 'max:120'],
            'f5a2' => ['nullable', 'string', 'max:120'],
            'f1101' => ['nullable', Rule::in(array_keys(TracerStudyResponse::F1101_OPTIONS))],
            'company_name' => ['nullable', 'string', 'max:180'],
            'job_title' => ['nullable', 'string', 'max:150'],
            'f14' => ['nullable', Rule::in(array_keys(TracerStudyResponse::F14_OPTIONS))],
            'f15' => ['nullable', Rule::in(array_keys(TracerStudyResponse::F15_OPTIONS))],
            'competencies' => ['nullable', 'array'],
            'competencies.*' => ['nullable', 'integer', 'min:1', 'max:5'],
            'extra_answers' => ['nullable', 'array'],
            'suggestions' => ['nullable', 'string', 'max:2000'],
        ]);

        $validated = $this->normalizeQuestionnaireAnswers($validated);

        $nim = $user->identifier ?: ('USR-' . $user->id);
        $activePeriod = AcademicPeriod::activeFor('tracer');
        if (empty($validated['academic_year'])) {
            $validated['academic_year'] = TracerStudyResponse::defaultAcademicYear($activePeriod);
        }

        $response = DB::transaction(function () use ($validated, $user, $nim, $activePeriod) {
            $keys = $activePeriod
                ? ['nim' => $nim, 'academic_period_id' => $activePeriod->id]
                : ['nim' => $nim, 'survey_year' => (int) $validated['survey_year']];

            $record = TracerStudyResponse::updateOrCreate(
                $keys,
                array_merge($validated, [
                    'user_id' => $user->id,
                    'academic_period_id' => $activePeriod?->id,
                    'status' => 'submitted',
                    'source' => 'web',
                ])
            );

            $record->syncToAlumniProfile($user->id);

            return $record;
        });

        return redirect()
            ->route('tracer-study.questionnaire')
            ->with('success', "Kuesioner Tracer Study tahun {$response->survey_year} berhasil disimpan dan disinkronkan ke profil alumni.");
    }

    public function publicQuestionnaireForm()
    {
        $activePeriod = AcademicPeriod::activeFor('tracer');
        $academicYearOptions = TracerStudyResponse::academicYearOptions();
        $defaultAcademicYear = TracerStudyResponse::defaultAcademicYear($activePeriod);
        $response = new TracerStudyResponse([
            'survey_year' => (int) date('Y'),
            'academic_year' => $defaultAcademicYear,
            'study_program' => 'Sistem Informasi',
            'f8' => 1,
            'competencies' => [],
            'extra_answers' => [],
        ]);

        return view('tracer-study.public_questionnaire', compact('activePeriod', 'response', 'academicYearOptions', 'defaultAcademicYear'));
    }

    public function lookupPublicNim(Request $request)
    {
        $nim = strtoupper((string) preg_replace('/\s+/', '', trim((string) $request->query('nim', ''))));
        if ($nim === '' || strlen($nim) < 4) {
            return response()->json([
                'message' => 'Masukkan NPM / NIM yang valid (minimal 4 karakter).',
            ], 422);
        }

        $activePeriod = AcademicPeriod::activeFor('tracer');
        $maskEmail = static function (?string $email): ?string {
            if (! $email || ! str_contains($email, '@')) {
                return null;
            }
            [$local, $domain] = explode('@', $email, 2);
            $prefix = mb_substr($local, 0, min(2, mb_strlen($local)));

            return $prefix . '***@' . $domain;
        };
        $maskPhone = static function (?string $phone): ?string {
            if (! $phone || strlen($phone) < 6) {
                return null;
            }

            return substr($phone, 0, 4) . '****' . substr($phone, -4);
        };

        $existingResponse = TracerStudyResponse::query()
            ->whereRaw("REPLACE(UPPER(TRIM(nim)), ' ', '') = ?", [$nim])
            ->when(
                $activePeriod,
                fn ($q) => $q->orderByRaw('CASE WHEN academic_period_id = ? THEN 0 ELSE 1 END', [$activePeriod->id])
            )
            ->orderByDesc('survey_year')
            ->orderByDesc('updated_at')
            ->first();

        if ($existingResponse) {
            return response()->json([
                'status' => 'already_filled',
                'nim' => $existingResponse->nim,
                'name' => $existingResponse->name,
                'study_program' => $existingResponse->study_program ?: 'Sistem Informasi',
                'graduation_year' => $existingResponse->graduation_year,
                'masked_email' => $maskEmail($existingResponse->email),
                'masked_phone' => $maskPhone($existingResponse->phone_number),
                'existing_meta' => [
                    'survey_year' => $existingResponse->survey_year,
                    'academic_year' => $existingResponse->academic_year,
                    'status_label' => $existingResponse->status === 'approved' ? 'Disetujui' : 'Menunggu Verifikasi',
                    'f8_label' => $existingResponse->f8Label(),
                    'updated_at' => $existingResponse->updated_at?->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d M Y H:i'),
                ],
                'answers' => [
                    'survey_year' => $existingResponse->survey_year,
                    'academic_year' => $existingResponse->academic_year,
                    'f8' => $existingResponse->f8,
                    'f502' => $existingResponse->f502,
                    'f5a1' => $existingResponse->f5a1,
                    'f5a2' => $existingResponse->f5a2,
                    'f1101' => $existingResponse->f1101,
                    'company_name' => $existingResponse->company_name,
                    'job_title' => $existingResponse->job_title,
                    'f14' => $existingResponse->f14,
                    'f15' => $existingResponse->f15,
                    'competencies' => is_array($existingResponse->competencies) ? $existingResponse->competencies : [],
                    'extra_answers' => is_array($existingResponse->extra_answers) ? $existingResponse->extra_answers : [],
                    'suggestions' => $existingResponse->suggestions,
                ],
            ]);
        }

        $alumniProfile = AlumniProfile::query()
            ->whereRaw("REPLACE(UPPER(TRIM(nim)), ' ', '') = ?", [$nim])
            ->first();

        if ($alumniProfile) {
            return response()->json([
                'status' => 'found_alumni',
                'nim' => $alumniProfile->nim,
                'name' => $alumniProfile->name,
                'study_program' => $alumniProfile->study_program ?: 'Sistem Informasi',
                'graduation_year' => $alumniProfile->graduation_year,
                'masked_email' => $maskEmail($alumniProfile->email),
                'masked_phone' => $maskPhone($alumniProfile->phone_number),
                'existing_meta' => null,
            ]);
        }

        $user = User::query()
            ->where('role', 'mahasiswa')
            ->whereRaw("REPLACE(UPPER(TRIM(identifier)), ' ', '') = ?", [$nim])
            ->first();

        if ($user) {
            $graduation = Graduation::where('student_id', $user->id)
                ->where('status', 'approved')
                ->latest('graduation_date')
                ->first();

            return response()->json([
                'status' => 'found_alumni',
                'nim' => $user->identifier ?: $nim,
                'name' => $user->name,
                'study_program' => $user->study_program ?: 'Sistem Informasi',
                'graduation_year' => $graduation?->graduation_date?->year,
                'masked_email' => $maskEmail($user->email),
                'masked_phone' => $maskPhone($user->phone_number),
                'existing_meta' => null,
            ]);
        }

        return response()->json([
            'status' => 'not_found',
            'nim' => $nim,
            'name' => null,
            'study_program' => 'Sistem Informasi',
            'graduation_year' => null,
            'masked_email' => null,
            'masked_phone' => null,
            'existing_meta' => null,
        ]);
    }

    public function submitPublicQuestionnaire(Request $request)
    {
        $activePeriod = AcademicPeriod::activeFor('tracer');
        $rawNim = strtoupper((string) preg_replace('/\s+/', '', trim((string) $request->input('nim', ''))));
        $existingPreview = $rawNim !== ''
            ? TracerStudyResponse::query()
                ->whereRaw("REPLACE(UPPER(TRIM(nim)), ' ', '') = ?", [$rawNim])
                ->when(
                    $activePeriod,
                    fn ($q) => $q->orderByRaw('CASE WHEN academic_period_id = ? THEN 0 ELSE 1 END', [$activePeriod->id])
                )
                ->orderByDesc('survey_year')
                ->orderByDesc('updated_at')
                ->first()
            : null;

        $rules = [
            'nim' => ['required', 'string', 'max:50'],
            'nik' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:180'],
            'study_program' => ['nullable', 'string', 'max:120'],
            'graduation_year' => ['required', 'integer', 'min:1990', 'max:2100'],
            'survey_year' => ['required', 'integer', 'min:2015', 'max:2100'],
            'academic_year' => ['nullable', 'string', 'regex:/^\d{4}-\d{4}$/'],
            'email' => [$existingPreview && ! empty($existingPreview->email) ? 'nullable' : 'required', 'email', 'max:180'],
            'phone_number' => [$existingPreview && ! empty($existingPreview->phone_number) ? 'nullable' : 'required', 'string', 'max:40'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'f8' => ['required', Rule::in(array_keys(TracerStudyResponse::F8_OPTIONS))],
            'f502' => ['nullable', 'integer', 'min:0', 'max:120'],
            'f505' => ['nullable', 'integer', 'min:0'],
            'f5a1' => ['nullable', 'string', 'max:120'],
            'f5a2' => ['nullable', 'string', 'max:120'],
            'f1101' => ['nullable', Rule::in(array_keys(TracerStudyResponse::F1101_OPTIONS))],
            'company_name' => ['nullable', 'string', 'max:180'],
            'job_title' => ['nullable', 'string', 'max:150'],
            'f14' => ['nullable', Rule::in(array_keys(TracerStudyResponse::F14_OPTIONS))],
            'f15' => ['nullable', Rule::in(array_keys(TracerStudyResponse::F15_OPTIONS))],
            'competencies' => ['nullable', 'array'],
            'competencies.*' => ['nullable', 'integer', 'min:1', 'max:5'],
            'extra_answers' => ['nullable', 'array'],
            'suggestions' => ['nullable', 'string', 'max:2000'],
        ];

        if (config('services.turnstile.site_key') && config('services.turnstile.secret_key')) {
            $rules['cf-turnstile-response'] = ['required', new Turnstile()];
        }

        $validated = $request->validate($rules);
        $nim = strtoupper((string) preg_replace('/\s+/', '', trim((string) $validated['nim'])));
        unset($validated['cf-turnstile-response'], $validated['nim']);
        $validated = $this->normalizeQuestionnaireAnswers($validated);

        $linkedUserId = User::whereRaw("REPLACE(UPPER(TRIM(identifier)), ' ', '') = ?", [$nim])->value('id');
        if (empty($validated['academic_year'])) {
            $validated['academic_year'] = TracerStudyResponse::defaultAcademicYear($activePeriod);
        }

        $response = DB::transaction(function () use ($validated, $nim, $linkedUserId, $activePeriod) {
            $existing = TracerStudyResponse::query()
                ->whereRaw("REPLACE(UPPER(TRIM(nim)), ' ', '') = ?", [$nim])
                ->when(
                    $activePeriod,
                    fn ($q) => $q->orderByRaw('CASE WHEN academic_period_id = ? THEN 0 ELSE 1 END', [$activePeriod->id])
                )
                ->orderByDesc('survey_year')
                ->orderByDesc('updated_at')
                ->first();

            $payload = array_merge($validated, [
                'nim' => $nim,
                'user_id' => $linkedUserId,
                'academic_period_id' => $activePeriod?->id,
                'status' => 'submitted',
                'source' => 'public',
            ]);

            if ($existing) {
                foreach (['email', 'phone_number', 'nik', 'npwp', 'f505'] as $sensitiveField) {
                    if (! array_key_exists($sensitiveField, $payload) || $payload[$sensitiveField] === null || $payload[$sensitiveField] === '') {
                        $payload[$sensitiveField] = $existing->{$sensitiveField};
                    }
                }
                $existing->update($payload);
                $record = $existing;
            } else {
                $record = TracerStudyResponse::create(array_merge([
                    'survey_year' => (int) $validated['survey_year'],
                ], $payload));
            }

            $record->syncToAlumniProfile($linkedUserId);

            return $record;
        });

        return redirect()
            ->route('tracer-study.public.form')
            ->with('success', "Terima kasih {$response->name}! Kuesioner Tracer Study Anda berhasil dikirim dan disinkronkan ke data alumni.");
    }

    private function normalizeQuestionnaireAnswers(array $validated): array
    {
        $competencies = $validated['competencies'] ?? [];
        $extraAnswers = [];
        foreach (($validated['extra_answers'] ?? []) as $code => $value) {
            $cleanCode = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $code);
            if ($cleanCode === '') {
                continue;
            }
            if (is_array($value)) {
                $filtered = array_values(array_filter($value, fn ($v) => $v !== null && $v !== ''));
                if ($filtered !== []) {
                    $extraAnswers[$cleanCode] = $filtered;
                }
            } elseif ($value !== null && $value !== '') {
                $extraAnswers[$cleanCode] = is_string($value) ? trim($value) : $value;
            }
        }

        // Sinkronisasi dua arah antara competencies[key] dan extra_answers[f1761..f1773]
        foreach (TracerStudyResponse::F17_COMPETENCIES as $key => $meta) {
            $lulusCode = $meta['lulus_code'];
            if (isset($competencies[$key]) && is_numeric($competencies[$key])) {
                $extraAnswers[$lulusCode] = (int) $competencies[$key];
            } elseif (isset($extraAnswers[$lulusCode]) && is_numeric($extraAnswers[$lulusCode])) {
                $competencies[$key] = (int) $extraAnswers[$lulusCode];
            }
        }

        $validated['competencies'] = $competencies;
        $validated['extra_answers'] = $extraAnswers;

        return $validated;
    }

    public function edit(TracerStudyResponse $response)
    {
        $user = $this->ensureManager();
        $activePeriod = $response->academicPeriod ?? AcademicPeriod::activeFor('tracer');

        return view('tracer-study.questionnaire', [
            'user' => $user,
            'response' => $response,
            'activePeriod' => $activePeriod,
            'academicYearOptions' => TracerStudyResponse::academicYearOptions(),
            'defaultAcademicYear' => TracerStudyResponse::defaultAcademicYear($activePeriod),
            'isAdminEdit' => true,
            'formAction' => route('tracer-study.update', $response),
            'formMethod' => 'PUT',
            'backUrl' => route('tracer-study.index'),
        ]);
    }

    public function update(Request $request, TracerStudyResponse $response)
    {
        $manager = $this->ensureManager();

        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:50'],
            'nik' => ['nullable', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:180'],
            'study_program' => ['nullable', 'string', 'max:120'],
            'graduation_year' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'survey_year' => ['required', 'integer', 'min:2015', 'max:2100'],
            'academic_year' => ['nullable', 'string', 'regex:/^\d{4}-\d{4}$/'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone_number' => ['nullable', 'string', 'max:40'],
            'npwp' => ['nullable', 'string', 'max:30'],
            'f8' => ['required', Rule::in(array_keys(TracerStudyResponse::F8_OPTIONS))],
            'f502' => ['nullable', 'integer', 'min:0', 'max:120'],
            'f505' => ['nullable', 'integer', 'min:0'],
            'f5a1' => ['nullable', 'string', 'max:120'],
            'f5a2' => ['nullable', 'string', 'max:120'],
            'f1101' => ['nullable', Rule::in(array_keys(TracerStudyResponse::F1101_OPTIONS))],
            'company_name' => ['nullable', 'string', 'max:180'],
            'job_title' => ['nullable', 'string', 'max:150'],
            'f14' => ['nullable', Rule::in(array_keys(TracerStudyResponse::F14_OPTIONS))],
            'f15' => ['nullable', Rule::in(array_keys(TracerStudyResponse::F15_OPTIONS))],
            'competencies' => ['nullable', 'array'],
            'competencies.*' => ['nullable', 'integer', 'min:1', 'max:5'],
            'extra_answers' => ['nullable', 'array'],
            'suggestions' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', Rule::in(['submitted', 'approved'])],
        ]);

        $validated = $this->normalizeQuestionnaireAnswers($validated);

        if (($validated['status'] ?? $response->status) === 'approved') {
            $validated['status'] = 'approved';
            $validated['verified_by'] = $response->verified_by ?: $manager->id;
            $validated['verified_at'] = $response->verified_at ?: now();
        } else {
            $validated['status'] = $validated['status'] ?? $response->status;
        }

        $response->update($validated);
        $response->syncToAlumniProfile($manager->id);

        return redirect()
            ->route('tracer-study.index')
            ->with('success', "Data Tracer Study {$response->name} ({$response->nim}) berhasil diperbarui.");
    }

    public function verify(TracerStudyResponse $response)
    {
        $manager = $this->ensureManager();
        $response->update([
            'status' => 'approved',
            'verified_by' => $manager->id,
            'verified_at' => now(),
        ]);

        return back()->with('success', "Data Tracer Study {$response->name} telah disetujui.");
    }

    public function destroy(TracerStudyResponse $response)
    {
        $this->ensureManager();
        $response->delete();

        return back()->with('success', 'Respon Tracer Study berhasil dihapus.');
    }

    public function downloadImportTemplate()
    {
        $this->ensureManager();

        return Excel::download(new TracerStudyImportTemplateExport(), 'template_tracer_study_kemdiktisaintek.xlsx');
    }

    public function importExcel(Request $request)
    {
        $manager = $this->ensureManager();

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:25600'],
        ], [
            'file.required' => 'Pilih file Excel atau CSV terlebih dahulu sebelum melakukan import.',
            'file.file' => 'Dokumen yang diunggah tidak valid.',
            'file.mimes' => 'Format file harus berupa .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran file import maksimal 25 MB.',
        ]);

        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        try {
            $rows = $this->readImportRows($request->file('file'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file Excel/CSV: ' . $e->getMessage() . '. Pastikan file tidak rusak, tidak dikunci password, dan berformat .xlsx/.xls/.csv valid.');
        }

        if (count($rows) < 2) {
            return back()->with('error', 'File import kosong atau tidak memiliki baris data (minimal harus ada 1 baris header dan 1 baris data).');
        }

        $headers = array_map(function ($h) {
            $clean = str_replace("\xEF\xBB\xBF", '', (string) $h);

            return Str::of($clean)->trim()->lower()->replace([' ', '-', '/'], '_')->toString();
        }, $rows[0]);

        $hasNimCol = count(array_intersect($headers, ['nimhsmsmh', 'nim', 'nim_mahasiswa'])) > 0;
        $hasNameCol = count(array_intersect($headers, ['nmmhsmsmh', 'nama', 'name', 'nama_lengkap', 'nama_mahasiswa'])) > 0;

        if (! $hasNimCol || ! $hasNameCol) {
            $missing = [];
            if (! $hasNimCol) {
                $missing[] = 'nimhsmsmh (atau nim)';
            }
            if (! $hasNameCol) {
                $missing[] = 'nmmhsmsmh (atau nama)';
            }
            $detected = implode(', ', array_filter($headers)) ?: '(kosong)';

            return back()->with('error', 'Header kolom wajib tidak ditemukan: ' . implode(' dan ', $missing) . '. Kolom yang terbaca pada baris pertama: ' . $detected . '. Gunakan Template Excel Tracer Study yang tersedia.');
        }

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $rowErrors = [];
        $activePeriod = AcademicPeriod::activeFor('tracer');

        $nimColIndices = array_keys(array_filter(
            $headers,
            fn ($h) => in_array($h, ['nimhsmsmh', 'nim', 'nim_mahasiswa'], true)
        ));
        $allNims = [];
        foreach (array_slice($rows, 1) as $r) {
            foreach ($nimColIndices as $ni) {
                $val = isset($r[$ni]) ? trim((string) $r[$ni]) : '';
                if ($val !== '') {
                    $allNims[] = $val;
                }
            }
        }
        $userIdsByNim = $allNims !== []
            ? User::whereIn('identifier', array_values(array_unique($allNims)))->pluck('id', 'identifier')->all()
            : [];

        foreach (array_slice($rows, 1) as $index => $row) {
            $excelRowNumber = $index + 2;
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $assoc = [];
            foreach ($headers as $idx => $key) {
                if ($key !== '') {
                    $assoc[$key] = isset($row[$idx]) ? trim((string) $row[$idx]) : null;
                }
            }

            $nim = $assoc['nimhsmsmh'] ?? ($assoc['nim'] ?? ($assoc['nim_mahasiswa'] ?? null));
            $name = $assoc['nmmhsmsmh'] ?? ($assoc['nama'] ?? ($assoc['name'] ?? ($assoc['nama_lengkap'] ?? ($assoc['nama_mahasiswa'] ?? null))));

            if (! $nim) {
                $skipped++;
                $rowErrors[] = "Baris {$excelRowNumber}: Kolom NIM (nimhsmsmh) kosong.";
                continue;
            }

            if (! $name) {
                $skipped++;
                $rowErrors[] = "Baris {$excelRowNumber} (NIM {$nim}): Kolom Nama (nmmhsmsmh) kosong.";
                continue;
            }

            $rawF8 = $assoc['f8'] ?? null;
            if ($rawF8 !== null && $rawF8 !== '') {
                if (! is_numeric($rawF8) || ! array_key_exists((int) $rawF8, TracerStudyResponse::F8_OPTIONS)) {
                    $skipped++;
                    $rowErrors[] = "Baris {$excelRowNumber} (NIM {$nim}): Nilai f8 '{$rawF8}' tidak valid (harus angka 1 sampai 5).";
                    continue;
                }
                $f8 = (int) $rawF8;
            } else {
                $f8 = 1;
            }

            $rawSurveyYear = $assoc['tahun_survei'] ?? null;
            $surveyYear = is_numeric($rawSurveyYear) ? (int) $rawSurveyYear : (int) date('Y');
            if ($surveyYear < 2015 || $surveyYear > 2100) {
                $skipped++;
                $rowErrors[] = "Baris {$excelRowNumber} (NIM {$nim}): Nilai tahun_survei '{$rawSurveyYear}' tidak valid (2015–2100).";
                continue;
            }

            $linkedUserId = $userIdsByNim[$nim] ?? null;

            $extraKeys = [
                'f504', 'f5c', 'f5d', 'f1102', 'f18a', 'f18b', 'f18c', 'f18d', 'f1201', 'f1202',
                'f1761', 'f1762', 'f1763', 'f1764', 'f1765', 'f1766', 'f1767', 'f1768',
                'f1769', 'f1770', 'f1771', 'f1772', 'f1773', 'f1774',
                'f21', 'f22', 'f23', 'f24', 'f25', 'f26', 'f27',
                'f301', 'f302', 'f303',
                'f401', 'f402', 'f403', 'f404', 'f405', 'f406', 'f407', 'f408',
                'f409', 'f410', 'f411', 'f412', 'f413', 'f414', 'f415', 'f416',
                'f6', 'f7', 'f7a',
                'f901', 'f902', 'f903', 'f904', 'f905', 'f906',
                'f1001', 'f1002',
                'f1601', 'f1602', 'f1603', 'f1604', 'f1605', 'f1606', 'f1607',
                'f1608', 'f1609', 'f1610', 'f1611', 'f1612', 'f1613', 'f1614',
            ];
            $extraAnswers = [];
            foreach ($extraKeys as $ek) {
                if (isset($assoc[$ek]) && $assoc[$ek] !== null && $assoc[$ek] !== '') {
                    $extraAnswers[$ek] = $assoc[$ek];
                }
            }
            $competencies = [];
            foreach (TracerStudyResponse::F17_COMPETENCIES as $key => $meta) {
                $lulusCode = $meta['lulus_code'];
                if (isset($extraAnswers[$lulusCode]) && is_numeric($extraAnswers[$lulusCode])) {
                    $competencies[$key] = (int) $extraAnswers[$lulusCode];
                }
            }

            $rawAcademicYear = trim((string) ($assoc['periode_ta'] ?? ($assoc['tahun_akademik'] ?? ($assoc['academic_year'] ?? ($assoc['ta'] ?? '')))));
            $rawAcademicYear = str_replace('/', '-', $rawAcademicYear);
            $academicYear = preg_match('/^\d{4}-\d{4}$/', $rawAcademicYear)
                ? $rawAcademicYear
                : TracerStudyResponse::defaultAcademicYear($activePeriod);

            $payload = [
                'user_id' => $linkedUserId,
                'academic_period_id' => $activePeriod?->id,
                'academic_year' => $academicYear,
                'nik' => $assoc['nik'] ?? null,
                'name' => $name,
                'study_program' => $assoc['prodi'] ?? ($assoc['program_studi'] ?? ($assoc['kdpstmsmh'] ?? null)),
                'graduation_year' => is_numeric($assoc['tahun_lulus'] ?? null) ? (int) $assoc['tahun_lulus'] : null,
                'email' => $assoc['emailmsmh'] ?? ($assoc['email'] ?? null),
                'phone_number' => $assoc['telpomsmh'] ?? ($assoc['no_hp'] ?? null),
                'npwp' => $assoc['npwp'] ?? null,
                'f8' => $f8,
                'f502' => is_numeric($assoc['f502'] ?? null) ? (int) $assoc['f502'] : null,
                'f505' => is_numeric($assoc['f505'] ?? null) ? (int) $assoc['f505'] : null,
                'f5a1' => $assoc['f5a1'] ?? null,
                'f5a2' => $assoc['f5a2'] ?? null,
                'f1101' => is_numeric($assoc['f1101'] ?? null) ? (int) $assoc['f1101'] : null,
                'company_name' => $assoc['perusahaan'] ?? ($assoc['f5b'] ?? ($assoc['company_name'] ?? null)),
                'job_title' => $assoc['jabatan'] ?? ($assoc['job_title'] ?? null),
                'f14' => is_numeric($assoc['f14'] ?? null) ? (int) $assoc['f14'] : null,
                'f15' => is_numeric($assoc['f15'] ?? null) ? (int) $assoc['f15'] : null,
                'competencies' => $competencies,
                'extra_answers' => $extraAnswers,
                'suggestions' => $assoc['saran'] ?? ($assoc['suggestions'] ?? null),
                'status' => 'approved',
                'source' => 'import',
                'verified_by' => $manager->id,
                'verified_at' => now(),
            ];

            try {
                $existing = TracerStudyResponse::where('nim', $nim)
                    ->when(
                        $activePeriod,
                        fn ($q) => $q->where('academic_period_id', $activePeriod->id),
                        fn ($q) => $q->where('survey_year', $surveyYear)
                    )
                    ->first();

                if ($existing) {
                    $existing->update($payload);
                    $existing->syncToAlumniProfile($manager->id);
                    $updated++;
                } else {
                    $created = TracerStudyResponse::create(array_merge([
                        'nim' => $nim,
                        'survey_year' => $surveyYear,
                    ], $payload));
                    $created->syncToAlumniProfile($manager->id);
                    $imported++;
                }
            } catch (\Throwable $e) {
                $skipped++;
                $rowErrors[] = "Baris {$excelRowNumber} (NIM {$nim}): Gagal menyimpan data ({$e->getMessage()}).";
            }
        }

        if ($imported === 0 && $updated === 0) {
            return redirect()
                ->route('tracer-study.index')
                ->with('error', "Import gagal: tidak ada data yang berhasil disimpan ({$skipped} baris dilewati). Periksa rincian error di bawah.")
                ->with('import_errors', array_slice($rowErrors, 0, 25));
        }

        $message = "Import Tracer Study selesai: {$imported} data baru, {$updated} data diperbarui" . ($skipped > 0 ? ", {$skipped} baris dilewati." : '.');
        $redirect = redirect()->route('tracer-study.index')->with('success', $message);

        if ($rowErrors !== []) {
            $redirect->with('import_errors', array_slice($rowErrors, 0, 25));
        }

        return $redirect;
    }

    /**
     * Low-memory reader for large Tracer Study XLSX/XLS/CSV uploads.
     *
     * @return array<int, array<int, string|null>>
     */
    private function readImportRows(\Illuminate\Http\UploadedFile $file): array
    {
        $path = $file->getRealPath() ?: $file->getPathname();
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');

        if (in_array($ext, ['csv', 'txt'], true)) {
            $handle = fopen($path, 'rb');
            if (! $handle) {
                throw new \RuntimeException('File CSV tidak dapat dibuka.');
            }

            $firstLine = fgets($handle);
            if ($firstLine === false) {
                fclose($handle);

                return [];
            }

            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            rewind($handle);

            $rows = [];
            $isFirst = true;
            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                if ($isFirst && isset($row[0])) {
                    $row[0] = str_replace("\xEF\xBB\xBF", '', (string) $row[0]);
                    $isFirst = false;
                }
                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) > 0) {
                    $rows[] = $row;
                }
            }
            fclose($handle);

            return $rows;
        }

        if ($ext === 'xlsx' && class_exists(\XMLReader::class)) {
            if (! class_exists(\ZipArchive::class) && ! class_exists(\PclZip::class)) {
                $pclZipPath = base_path('vendor/phpoffice/phpword/src/PhpWord/Shared/PCLZip/pclzip.lib.php');
                if (is_file($pclZipPath)) {
                    require_once $pclZipPath;
                }
            }
            if (class_exists(\ZipArchive::class) || class_exists(\PclZip::class)) {
                return $this->readXlsxStreaming($path);
            }
        }

        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }
        if (method_exists($reader, 'setReadEmptyCells')) {
            $reader->setReadEmptyCells(false);
        }
        if (method_exists($reader, 'listWorksheetNames') && method_exists($reader, 'setLoadSheetsOnly')) {
            $sheetNames = $reader->listWorksheetNames($path);
            if (! empty($sheetNames)) {
                $reader->setLoadSheetsOnly([$sheetNames[0]]);
            }
        }

        $spreadsheet = $reader->load($path);
        $worksheet = $spreadsheet->getActiveSheet();
        $rows = [];

        foreach ($worksheet->getRowIterator() as $rowObj) {
            $cellIterator = $rowObj->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(true);

            $rowArr = [];
            $hasValue = false;
            foreach ($cellIterator as $cell) {
                $colIdx = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($cell->getColumn()) - 1;
                $val = $cell->getValue();
                if ($val !== null && trim((string) $val) !== '') {
                    $hasValue = true;
                }
                $rowArr[$colIdx] = $val === null ? null : (string) $val;
            }

            if ($hasValue) {
                $maxIdx = max(array_keys($rowArr));
                $normalized = [];
                for ($i = 0; $i <= $maxIdx; $i++) {
                    $normalized[] = $rowArr[$i] ?? null;
                }
                $rows[] = $normalized;
            }
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $rows;
    }

    /**
     * Stream-parse .xlsx files using ZipArchive + XMLReader so large files never trigger PHP OOM / 503.
     *
     * @return array<int, array<int, string|null>>
     */
    private function readXlsxStreaming(string $path): array
    {
        $tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sibima_xlsx_' . uniqid('', true);
        @mkdir($tmpDir, 0755, true);

        try {
            if (class_exists(\ZipArchive::class)) {
                $zip = new \ZipArchive();
                if ($zip->open($path) !== true) {
                    throw new \RuntimeException('File .xlsx tidak dapat dibuka sebagai arsip ZIP.');
                }

                $sheetEntry = 'xl/worksheets/sheet1.xml';
                if ($zip->locateName($sheetEntry) === false) {
                    $sheetEntry = null;
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $name = $zip->getNameIndex($i);
                        if (is_string($name) && preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $name)) {
                            $sheetEntry = $name;
                            break;
                        }
                    }
                }

                if (! $sheetEntry) {
                    $zip->close();
                    throw new \RuntimeException('Worksheet pertama tidak ditemukan di dalam file .xlsx.');
                }

                $toExtract = [$sheetEntry];
                if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                    $toExtract[] = 'xl/sharedStrings.xml';
                }
                $zip->extractTo($tmpDir, $toExtract);
                $zip->close();

                $sharedPath = $tmpDir . DIRECTORY_SEPARATOR . 'xl' . DIRECTORY_SEPARATOR . 'sharedStrings.xml';
                $sheetPath = $tmpDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $sheetEntry);
            } else {
                $pcl = new \PclZip($path);
                $list = $pcl->listContent();
                if (! is_array($list) || $list === []) {
                    throw new \RuntimeException('File .xlsx tidak dapat dibaca oleh PclZip.');
                }

                $sheetEntry = null;
                $hasShared = false;
                foreach ($list as $entry) {
                    $fn = $entry['filename'] ?? '';
                    if ($fn === 'xl/sharedStrings.xml') {
                        $hasShared = true;
                    } elseif ($fn === 'xl/worksheets/sheet1.xml' || ($sheetEntry === null && preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $fn))) {
                        $sheetEntry = $fn;
                    }
                }

                if (! $sheetEntry) {
                    throw new \RuntimeException('Worksheet pertama tidak ditemukan di dalam file .xlsx.');
                }

                $toExtract = $hasShared ? [$sheetEntry, 'xl/sharedStrings.xml'] : [$sheetEntry];
                $pcl->extract(\PCLZIP_OPT_BY_NAME, $toExtract, \PCLZIP_OPT_PATH, $tmpDir);

                $sharedPath = $tmpDir . DIRECTORY_SEPARATOR . 'xl' . DIRECTORY_SEPARATOR . 'sharedStrings.xml';
                $sheetPath = $tmpDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $sheetEntry);
            }

            $sharedStrings = [];
            if (is_file($sharedPath)) {
                $reader = new \XMLReader();
                if ($reader->open($sharedPath)) {
                    $inSi = false;
                    $inT = false;
                    $currentText = '';
                    while ($reader->read()) {
                        if ($reader->nodeType === \XMLReader::ELEMENT) {
                            if ($reader->localName === 'si') {
                                $inSi = true;
                                $currentText = '';
                            } elseif ($inSi && $reader->localName === 't') {
                                $inT = true;
                            }
                        } elseif (($reader->nodeType === \XMLReader::TEXT || $reader->nodeType === \XMLReader::CDATA || $reader->nodeType === \XMLReader::SIGNIFICANT_WHITESPACE) && $inSi && $inT) {
                            $currentText .= $reader->value;
                        } elseif ($reader->nodeType === \XMLReader::END_ELEMENT) {
                            if ($reader->localName === 't') {
                                $inT = false;
                            } elseif ($reader->localName === 'si') {
                                $sharedStrings[] = $currentText;
                                $inSi = false;
                                $inT = false;
                            }
                        }
                    }
                    $reader->close();
                }
            }

            if (! is_file($sheetPath)) {
                throw new \RuntimeException('File XML worksheet tidak ditemukan setelah ekstraksi.');
            }

            $rows = [];
            $reader = new \XMLReader();
            if (! $reader->open($sheetPath)) {
                throw new \RuntimeException('Gagal membaca XML worksheet .xlsx.');
            }

            $currentRow = [];
            $hasValue = false;
            $nextColIdx = 0;
            $inRow = false;
            $inCell = false;
            $cellType = '';
            $cellColIdx = 0;
            $cellValue = '';
            $captureValue = false;

            while ($reader->read()) {
                if ($reader->nodeType === \XMLReader::ELEMENT) {
                    $tag = $reader->localName;
                    if ($tag === 'row') {
                        $inRow = true;
                        $currentRow = [];
                        $hasValue = false;
                        $nextColIdx = 0;
                    } elseif ($inRow && $tag === 'c') {
                        $inCell = true;
                        $cellType = (string) $reader->getAttribute('t');
                        $ref = (string) $reader->getAttribute('r');
                        if ($ref !== '' && preg_match('/^([A-Z]+)/i', $ref, $m)) {
                            $cellColIdx = $this->colLettersToIndex(strtoupper($m[1]));
                            $nextColIdx = $cellColIdx + 1;
                        } else {
                            $cellColIdx = $nextColIdx++;
                        }
                        $cellValue = '';
                        $captureValue = false;
                    } elseif ($inCell && ($tag === 'v' || $tag === 't')) {
                        $captureValue = true;
                    }
                } elseif (($reader->nodeType === \XMLReader::TEXT || $reader->nodeType === \XMLReader::CDATA || $reader->nodeType === \XMLReader::SIGNIFICANT_WHITESPACE) && $inCell && $captureValue) {
                    $cellValue .= $reader->value;
                } elseif ($reader->nodeType === \XMLReader::END_ELEMENT) {
                    $tag = $reader->localName;
                    if ($inCell && ($tag === 'v' || $tag === 't')) {
                        $captureValue = false;
                    } elseif ($tag === 'c' && $inCell) {
                        $resolved = $cellValue;
                        if ($cellType === 's' && $cellValue !== '' && is_numeric($cellValue)) {
                            $resolved = $sharedStrings[(int) $cellValue] ?? '';
                        }
                        if ($resolved !== null && trim((string) $resolved) !== '') {
                            $hasValue = true;
                            $currentRow[$cellColIdx] = (string) $resolved;
                        }
                        $inCell = false;
                    } elseif ($tag === 'row' && $inRow) {
                        if ($hasValue && $currentRow !== []) {
                            $maxIdx = max(array_keys($currentRow));
                            $normalized = [];
                            for ($i = 0; $i <= $maxIdx; $i++) {
                                $normalized[] = $currentRow[$i] ?? null;
                            }
                            $rows[] = $normalized;
                        }
                        $inRow = false;
                    }
                }
            }

            $reader->close();

            return $rows;
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($tmpDir);
        }
    }

    private function colLettersToIndex(string $letters): int
    {
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }

    public function employerSurveys(Request $request)
    {
        $user = $this->ensureModuleAccess();
        $canManage = in_array($user->role, ['admin', 'kaprodi'], true);
        [$activePeriod, $periods, $selectedPeriodId] = $this->resolveSelectedPeriod($request);

        $all = EmployerSatisfactionSurvey::query()
            ->when($selectedPeriodId !== null, fn ($q) => $q->where('academic_period_id', $selectedPeriodId))
            ->get();
        $totalSurveys = $all->count();

        $lkpsTable = [];
        foreach (EmployerSatisfactionSurvey::ASPECTS as $col => $label) {
            $counts = [4 => 0, 3 => 0, 2 => 0, 1 => 0];
            foreach ($all as $item) {
                $score = (int) $item->{$col};
                if (isset($counts[$score])) {
                    $counts[$score]++;
                }
            }
            $lkpsTable[] = [
                'label' => $label,
                'avg' => $totalSurveys > 0 ? round((float) $all->avg($col), 2) : 0.0,
                'pct_4' => $totalSurveys > 0 ? round(($counts[4] / $totalSurveys) * 100, 1) : 0.0,
                'pct_3' => $totalSurveys > 0 ? round(($counts[3] / $totalSurveys) * 100, 1) : 0.0,
                'pct_2' => $totalSurveys > 0 ? round(($counts[2] / $totalSurveys) * 100, 1) : 0.0,
                'pct_1' => $totalSurveys > 0 ? round(($counts[1] / $totalSurveys) * 100, 1) : 0.0,
            ];
        }

        $surveys = EmployerSatisfactionSurvey::query()
            ->when($selectedPeriodId !== null, fn ($q) => $q->where('academic_period_id', $selectedPeriodId))
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $publicEmployerUrl = route('tracer-study.employer-survey.public');
        $currentYear = (int) date('Y');
        $allCategorySurveys = SatisfactionSurvey::query()
            ->when($selectedPeriodId !== null, fn ($q) => $q->where('academic_period_id', $selectedPeriodId))
            ->get()
            ->groupBy('category');
        $userSubmittedCategories = SatisfactionSurvey::where('user_id', $user->id)
            ->when(
                $activePeriod,
                fn ($q) => $q->where('academic_period_id', $activePeriod->id),
                fn ($q) => $q->where('survey_year', $currentYear)
            )
            ->pluck('category')
            ->all();

        $surveyCards = [];
        foreach (SatisfactionSurvey::CATEGORIES as $key => $meta) {
            if ($key === 'pengguna_lulusan_kompetensi') {
                $count = $totalSurveys;
                $avgScore = $totalSurveys > 0
                    ? round($all->avg(fn (EmployerSatisfactionSurvey $s) => $s->averageScore()), 2)
                    : 0.0;
                $publicUrl = $publicEmployerUrl;
            } else {
                $catCollection = $allCategorySurveys->get($key, collect());
                $count = $catCollection->count();
                $avgScore = $count > 0
                    ? round($catCollection->avg(fn (SatisfactionSurvey $s) => $s->averageScore()), 2)
                    : 0.0;
                $publicUrl = in_array($key, ['tendik', 'mitra', 'pengguna_lulusan'], true)
                    ? route('tracer-study.satisfaction.public', $key)
                    : null;
            }

            $surveyCards[] = [
                'key' => $key,
                'number' => $meta['number'],
                'short_label' => $meta['short_label'] ?? $meta['target_label'],
                'title' => $meta['title'],
                'target_label' => $meta['target_label'],
                'description' => $meta['description'],
                'count' => $count,
                'avg_score' => $avgScore,
                'can_fill' => $this->canFillSatisfactionCategory($user, $key),
                'already_submitted' => in_array($key, $userSubmittedCategories, true),
                'public_url' => $publicUrl,
            ];
        }

        if ($canManage) {
            $selectedCategory = (string) $request->query('category', 'all');
            if ($selectedCategory !== 'all' && ! array_key_exists($selectedCategory, SatisfactionSurvey::CATEGORIES)) {
                $selectedCategory = 'all';
            }

            $categorySurveyCount = $allCategorySurveys->flatten(1)->count();
            $totalAllRespondents = $categorySurveyCount + $totalSurveys;

            $allScores = collect();
            foreach ($allCategorySurveys->flatten(1) as $item) {
                $allScores->push($item->averageScore());
            }
            foreach ($all as $item) {
                $allScores->push($item->averageScore());
            }
            $globalAvgScore = $allScores->isNotEmpty() ? round((float) $allScores->avg(), 2) : 0.0;

            $categoryChart = [
                'labels' => array_map(fn ($c) => $c['short_label'], $surveyCards),
                'values' => array_map(fn ($c) => $c['avg_score'], $surveyCards),
            ];

            $breakdownCategory = ($selectedCategory !== 'all' && $selectedCategory !== 'pengguna_lulusan_kompetensi')
                ? $selectedCategory
                : 'dosen';
            $targetSurveys = $allCategorySurveys->get($breakdownCategory, collect());
            $dosenCount = $targetSurveys->count();
            $dynamicSections = SatisfactionSurveyQuestion::groupedActiveForCategory($breakdownCategory);

            $dosenBreakdown = [];
            foreach ($dynamicSections as $sectionTitle => $sectionQuestions) {
                $rows = [];
                foreach ($sectionQuestions as $q) {
                    $counts = [4 => 0, 3 => 0, 2 => 0, 1 => 0];
                    $sum = 0;
                    $answered = 0;
                    foreach ($targetSurveys as $ds) {
                        $val = is_array($ds->answers) && array_key_exists($q->question_key, $ds->answers)
                            ? (int) $ds->answers[$q->question_key]
                            : (int) ($ds->{$q->question_key} ?? 0);
                        if ($val >= 1) {
                            if (isset($counts[$val])) {
                                $counts[$val]++;
                            }
                            $sum += $val;
                            $answered++;
                        }
                    }
                    $rows[] = [
                        'label' => $q->question_text,
                        'count' => $answered,
                        'avg' => $answered > 0 ? round($sum / $answered, 2) : 0.0,
                        'pct_4' => $answered > 0 ? round(($counts[4] / $answered) * 100, 1) : 0.0,
                        'pct_3' => $answered > 0 ? round(($counts[3] / $answered) * 100, 1) : 0.0,
                        'pct_2' => $answered > 0 ? round(($counts[2] / $answered) * 100, 1) : 0.0,
                        'pct_1' => $answered > 0 ? round(($counts[1] / $answered) * 100, 1) : 0.0,
                    ];
                }
                $dosenBreakdown[] = [
                    'title' => $sectionTitle,
                    'rows' => $rows,
                ];
            }

            $categoryResponses = SatisfactionSurvey::query()
                ->with('academicPeriod')
                ->when($selectedPeriodId !== null, fn ($q) => $q->where('academic_period_id', $selectedPeriodId))
                ->when($selectedCategory !== 'all' && $selectedCategory !== 'pengguna_lulusan_kompetensi', fn ($q) => $q->where('category', $selectedCategory))
                ->latest('submitted_at')
                ->latest('id')
                ->limit(100)
                ->get();

            $dosenSubmittedByUser = $allCategorySurveys->get('dosen', collect())->keyBy('user_id');
            $allDosen = User::where('role', 'dosen')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'identifier', 'phone_number']);

            $dosenItems = [];
            $dosenSubmittedCount = 0;
            foreach ($allDosen as $d) {
                $submission = $dosenSubmittedByUser->get($d->id);
                $isSubmitted = $submission !== null;
                if ($isSubmitted) {
                    $dosenSubmittedCount++;
                }
                $dosenItems[] = [
                    'id' => $d->id,
                    'name' => $d->name,
                    'identifier' => $d->identifier ?: '-',
                    'has_phone' => ! empty($d->phone_number),
                    'submitted' => $isSubmitted,
                    'submitted_at' => $submission?->submitted_at?->translatedFormat('d M Y H:i'),
                ];
            }
            $dosenTotal = $allDosen->count();
            $dosenParticipation = [
                'total' => $dosenTotal,
                'submitted_count' => $dosenSubmittedCount,
                'pending_count' => max(0, $dosenTotal - $dosenSubmittedCount),
                'rate' => $dosenTotal > 0 ? round(($dosenSubmittedCount / $dosenTotal) * 100, 1) : 0.0,
                'items' => $dosenItems,
            ];

            $mhsKemahasiswaanByUser = $allCategorySurveys->get('mahasiswa', collect())->keyBy('user_id');
            $mhsPendidikanByUser = $allCategorySurveys->get('mahasiswa_pendidikan', collect())->keyBy('user_id');
            $allMahasiswa = User::where('role', 'mahasiswa')
                ->where('is_active', true)
                ->whereRaw("LOWER(COALESCE(pddikti_status, '')) NOT LIKE ?", ['%lulus%'])
                ->orderBy('name')
                ->get(['id', 'name', 'identifier', 'entry_year', 'phone_number']);

            $mhsItems = [];
            $mhsSubmittedCount = 0;
            foreach ($allMahasiswa as $m) {
                $hasKem = $mhsKemahasiswaanByUser->has($m->id);
                $hasPend = $mhsPendidikanByUser->has($m->id);
                $completed = $hasKem && $hasPend;
                if ($completed) {
                    $mhsSubmittedCount++;
                }
                $mhsItems[] = [
                    'id' => $m->id,
                    'name' => $m->name,
                    'identifier' => $m->identifier ?: '-',
                    'entry_year' => $m->entry_year,
                    'has_phone' => ! empty($m->phone_number),
                    'has_kemahasiswaan' => $hasKem,
                    'has_pendidikan' => $hasPend,
                    'completed' => $completed,
                ];
            }
            $mhsTotal = $allMahasiswa->count();
            $mahasiswaParticipation = [
                'total' => $mhsTotal,
                'submitted_count' => $mhsSubmittedCount,
                'pending_count' => max(0, $mhsTotal - $mhsSubmittedCount),
                'rate' => $mhsTotal > 0 ? round(($mhsSubmittedCount / $mhsTotal) * 100, 1) : 0.0,
                'items' => $mhsItems,
            ];

            $mitraSubmittedByUser = $allCategorySurveys->get('mitra', collect())->keyBy('user_id');
            $allMitra = User::where('role', 'mitra')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'identifier', 'email', 'phone_number']);

            $mitraItems = [];
            $mitraSubmittedCount = 0;
            foreach ($allMitra as $mt) {
                $submission = $mitraSubmittedByUser->get($mt->id);
                $isSubmitted = $submission !== null;
                if ($isSubmitted) {
                    $mitraSubmittedCount++;
                }
                $mitraItems[] = [
                    'id' => $mt->id,
                    'name' => $mt->name,
                    'identifier' => $mt->identifier ?: '-',
                    'email' => $mt->email,
                    'has_phone' => ! empty($mt->phone_number),
                    'submitted' => $isSubmitted,
                    'submitted_at' => $submission?->submitted_at?->translatedFormat('d M Y H:i'),
                ];
            }
            $mitraTotal = $allMitra->count();
            $mitraParticipation = [
                'total' => $mitraTotal,
                'submitted_count' => $mitraSubmittedCount,
                'pending_count' => max(0, $mitraTotal - $mitraSubmittedCount),
                'rate' => $mitraTotal > 0 ? round(($mitraSubmittedCount / $mitraTotal) * 100, 1) : 0.0,
                'items' => $mitraItems,
            ];

            return view('tracer-study.satisfaction_results', compact(
                'user',
                'canManage',
                'totalSurveys',
                'categorySurveyCount',
                'totalAllRespondents',
                'globalAvgScore',
                'categoryChart',
                'dosenCount',
                'dosenBreakdown',
                'dosenParticipation',
                'mahasiswaParticipation',
                'mitraParticipation',
                'lkpsTable',
                'surveys',
                'publicEmployerUrl',
                'surveyCards',
                'categoryResponses',
                'selectedCategory',
                'breakdownCategory',
                'activePeriod',
                'periods',
                'selectedPeriodId'
            ));
        }

        $categoryResponses = collect();

        return view('tracer-study.employer_surveys', compact(
            'user',
            'canManage',
            'totalSurveys',
            'lkpsTable',
            'surveys',
            'publicEmployerUrl',
            'surveyCards',
            'categoryResponses',
            'activePeriod',
            'periods',
            'selectedPeriodId'
        ));
    }

    public function exportSatisfactionExcel(Request $request, string $category)
    {
        $this->ensureManager();
        if (! array_key_exists($category, SatisfactionSurvey::CATEGORIES)) {
            abort(404);
        }

        [, , $selectedPeriodId] = $this->resolveSelectedPeriod($request);
        $questions = SatisfactionSurveyQuestion::groupedActiveForCategory($category)->flatten(1);

        if ($category === 'pengguna_lulusan_kompetensi') {
            $rows = EmployerSatisfactionSurvey::query()
                ->when($selectedPeriodId !== null, fn ($q) => $q->where('academic_period_id', $selectedPeriodId))
                ->orderByDesc('submitted_at')
                ->orderByDesc('id')
                ->get();
        } else {
            $rows = SatisfactionSurvey::query()
                ->where('category', $category)
                ->when($selectedPeriodId !== null, fn ($q) => $q->where('academic_period_id', $selectedPeriodId))
                ->orderByDesc('submitted_at')
                ->orderByDesc('id')
                ->get();
        }

        return Excel::download(
            new SatisfactionSurveyExport($category, $rows, $questions),
            "survei-kepuasan-{$category}-" . date('Ymd') . '.xlsx'
        );
    }

    public function downloadSatisfactionImportTemplate(string $category)
    {
        $this->ensureManager();
        if (! array_key_exists($category, SatisfactionSurvey::CATEGORIES)) {
            abort(404);
        }

        $questions = SatisfactionSurveyQuestion::groupedActiveForCategory($category)->flatten(1);

        return Excel::download(
            new SatisfactionSurveyTemplateExport($category, $questions),
            "template-import-survei-{$category}.xlsx"
        );
    }

    public function importSatisfactionExcel(Request $request, string $category)
    {
        $this->ensureManager();
        if (! array_key_exists($category, SatisfactionSurvey::CATEGORIES)) {
            abort(404);
        }

        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:xlsx,csv,txt'],
        ], [
            'file.required' => 'Pilih file Excel (.xlsx) atau CSV terlebih dahulu.',
            'file.max' => 'Ukuran file import maksimal 10 MB.',
            'file.mimes' => 'Format file harus .xlsx atau .csv.',
        ]);

        try {
            $rows = $this->readImportRows($request->file('file'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file import: ' . $e->getMessage());
        }

        if (count($rows) < 2) {
            return back()->with('error', 'File import kosong atau hanya berisi header tanpa baris data.');
        }

        $rawHeaders = array_shift($rows);
        $headers = array_map(function ($h) {
            $clean = strtolower(trim((string) $h));

            return preg_replace('/[^a-z0-9_]+/', '_', $clean);
        }, $rawHeaders);

        $questions = SatisfactionSurveyQuestion::groupedActiveForCategory($category)->flatten(1);
        $questionKeys = $questions->pluck('question_key')->values()->all();
        $activePeriod = AcademicPeriod::activeFor('tracer');
        $isEmployerCompetency = $category === 'pengguna_lulusan_kompetensi';

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $rowErrors = [];

        foreach ($rows as $idx => $row) {
            $excelRow = $idx + 2;
            $assoc = [];
            foreach ($headers as $colIdx => $hName) {
                if ($hName !== '') {
                    $assoc[$hName] = isset($row[$colIdx]) ? trim((string) $row[$colIdx]) : '';
                }
            }

            if ($isEmployerCompetency) {
                $respondentName = $assoc['nama_responden'] ?? ($assoc['respondent_name'] ?? '');
                $companyName = $assoc['perusahaan'] ?? ($assoc['company_name'] ?? '');
                if ($respondentName === '' || $companyName === '') {
                    $skipped++;
                    $rowErrors[] = "Baris {$excelRow}: nama_responden dan perusahaan wajib diisi.";
                    continue;
                }

                $answers = [];
                foreach ($questionKeys as $qKey) {
                    $score = $this->parseSatisfactionScore($assoc[$qKey] ?? null);
                    if ($score !== null) {
                        $answers[$qKey] = $score;
                    }
                }

                $fallbackAvg = count($answers) > 0 ? (int) round(array_sum($answers) / count($answers)) : 3;
                $aspectData = [];
                foreach (array_keys(EmployerSatisfactionSurvey::ASPECTS) as $aspectCol) {
                    $aspectData[$aspectCol] = $answers[$aspectCol] ?? $fallbackAvg;
                }

                EmployerSatisfactionSurvey::create(array_merge($aspectData, [
                    'token' => Str::random(32),
                    'academic_period_id' => $activePeriod?->id,
                    'respondent_name' => $respondentName,
                    'respondent_position' => $assoc['jabatan'] ?: null,
                    'company_name' => $companyName,
                    'company_sector' => $assoc['sektor'] ?: null,
                    'respondent_email' => $assoc['email'] ?: null,
                    'respondent_phone' => $assoc['no_hp'] ?: null,
                    'alumni_name' => $assoc['nama_alumni'] ?: null,
                    'alumni_nim' => $assoc['nim_alumni'] ?: null,
                    'study_program' => $assoc['prodi'] ?: 'Sistem Informasi',
                    'graduation_year' => is_numeric($assoc['tahun_lulus'] ?? null) ? (int) $assoc['tahun_lulus'] : null,
                    'answers' => $answers,
                    'feedback' => $assoc['saran_masukan'] ?: null,
                    'submitted_at' => now(),
                ]));
                $created++;
                continue;
            }

            $respondentName = $assoc['nama_responden'] ?? ($assoc['respondent_name'] ?? '');
            if ($respondentName === '') {
                $skipped++;
                $rowErrors[] = "Baris {$excelRow}: nama_responden wajib diisi.";
                continue;
            }

            $surveyYear = is_numeric($assoc['tahun_survei'] ?? null) ? (int) $assoc['tahun_survei'] : (int) date('Y');
            $identifier = trim((string) ($assoc['identifier'] ?? ($assoc['nim'] ?? ($assoc['nidn'] ?? ''))));
            $linkedUserId = $identifier !== ''
                ? User::whereRaw("REPLACE(UPPER(TRIM(identifier)), ' ', '') = ?", [strtoupper(str_replace(' ', '', $identifier))])->value('id')
                : null;

            $answers = [];
            foreach ($questionKeys as $qKey) {
                $score = $this->parseSatisfactionScore($assoc[$qKey] ?? null);
                if ($score !== null) {
                    $answers[$qKey] = $score;
                }
            }

            $avgInt = count($answers) > 0 ? max(1, min(4, (int) round(array_sum($answers) / count($answers)))) : 4;
            $payload = [
                'category' => $category,
                'survey_year' => $surveyYear,
                'academic_period_id' => $activePeriod?->id,
                'user_id' => $linkedUserId,
                'respondent_name' => $respondentName,
                'respondent_identifier' => $identifier !== '' ? $identifier : null,
                'faculty' => ($assoc['fakultas'] ?? '') !== '' ? $assoc['fakultas'] : 'Fakultas Ilmu Komputer',
                'respondent_unit' => ($assoc['unit_instansi'] ?? '') !== '' ? $assoc['unit_instansi'] : 'Program Studi Sistem Informasi',
                'score_reliability' => $avgInt,
                'score_responsiveness' => $avgInt,
                'score_assurance' => $avgInt,
                'score_empathy' => $avgInt,
                'score_tangibles' => $avgInt,
                'answers' => $answers,
                'feedback' => ($assoc['saran_masukan'] ?? '') !== '' ? $assoc['saran_masukan'] : null,
                'submitted_at' => now(),
            ];

            if ($linkedUserId) {
                $existing = SatisfactionSurvey::where('category', $category)
                    ->where('user_id', $linkedUserId)
                    ->when(
                        $activePeriod,
                        fn ($q) => $q->where('academic_period_id', $activePeriod->id),
                        fn ($q) => $q->where('survey_year', $surveyYear)
                    )
                    ->first();
                if ($existing) {
                    $existing->update($payload);
                    $updated++;
                    continue;
                }
            }

            SatisfactionSurvey::create($payload);
            $created++;
        }

        $categoryTitle = SatisfactionSurvey::CATEGORIES[$category]['short_label'] ?? $category;
        $msg = "Import {$categoryTitle} selesai: {$created} data baru ditambahkan, {$updated} diperbarui"
            . ($skipped > 0 ? ", {$skipped} baris dilewati." : '.');

        return back()
            ->with('success', $msg)
            ->with('import_errors', array_slice($rowErrors, 0, 20));
    }

    private function parseSatisfactionScore(mixed $raw): ?int
    {
        if ($raw === null) {
            return null;
        }
        $str = trim((string) $raw);
        if ($str === '') {
            return null;
        }
        if (is_numeric($str)) {
            $num = (int) round((float) $str);

            return ($num >= 1 && $num <= 4) ? $num : null;
        }

        $lower = mb_strtolower($str);

        return match (true) {
            str_contains($lower, 'sangat puas'), str_contains($lower, 'sangat baik') => 4,
            str_contains($lower, 'cukup') => 2,
            str_contains($lower, 'kurang') => 1,
            str_contains($lower, 'puas'), str_contains($lower, 'baik') => 3,
            default => null,
        };
    }

    public function satisfactionForm(Request $request, string $category)
    {
        $user = $this->ensureModuleAccess();
        if (! array_key_exists($category, SatisfactionSurvey::CATEGORIES) || $category === 'pengguna_lulusan') {
            abort(404);
        }

        if (! $this->canFillSatisfactionCategory($user, $category)) {
            abort(403, 'Anda tidak memiliki akses untuk mengisi kategori survei kepuasan ini.');
        }

        $meta = SatisfactionSurvey::CATEGORIES[$category];
        $activePeriod = AcademicPeriod::activeFor('tracer');
        $currentYear = (int) date('Y');
        $returnTo = in_array($request->query('return_to'), ['seminar', 'defense'], true)
            ? (string) $request->query('return_to')
            : null;

        $existing = SatisfactionSurvey::where('category', $category)
            ->where('user_id', $user->id)
            ->when(
                $activePeriod,
                fn ($q) => $q->where('academic_period_id', $activePeriod->id),
                fn ($q) => $q->where('survey_year', $currentYear)
            )
            ->first();

        $questionSections = SatisfactionSurveyQuestion::groupedActiveForCategory($category);

        return view('tracer-study.satisfaction_form', compact('user', 'category', 'meta', 'activePeriod', 'existing', 'questionSections', 'returnTo'));
    }

    public function submitSatisfactionSurvey(Request $request, string $category)
    {
        $user = $this->ensureModuleAccess();
        if (! array_key_exists($category, SatisfactionSurvey::CATEGORIES) || $category === 'pengguna_lulusan') {
            abort(404);
        }

        if (! $this->canFillSatisfactionCategory($user, $category)) {
            abort(403, 'Anda tidak memiliki akses untuk mengisi kategori survei kepuasan ini.');
        }

        $currentYear = (int) date('Y');
        $activePeriod = AcademicPeriod::activeFor('tracer');
        $keys = $activePeriod
            ? [
                'category' => $category,
                'academic_period_id' => $activePeriod->id,
                'user_id' => $user->id,
            ]
            : [
                'category' => $category,
                'survey_year' => $currentYear,
                'user_id' => $user->id,
            ];

        $activeQuestions = SatisfactionSurveyQuestion::groupedActiveForCategory($category)->flatten(1);

        if ($request->has('answers') || $category === 'dosen') {
            $rules = [
                'feedback' => ['nullable', 'string', 'max:2000'],
                'answers' => ['required', 'array'],
            ];

            if ($category === 'mitra') {
                $rules['respondent_name'] = ['nullable', 'string', 'max:180'];
                $rules['respondent_unit'] = ['nullable', 'string', 'max:150'];
                $rules['respondent_identifier'] = ['nullable', 'string', 'max:80'];
            }

            foreach ($activeQuestions as $question) {
                $allowedScores = array_map(
                    fn (array $opt) => (int) ($opt['score'] ?? 0),
                    $question->effectiveScaleOptions()
                );
                $rules["answers.{$question->question_key}"] = ['required', 'integer', Rule::in($allowedScores)];
            }

            $validated = $request->validate($rules);
            $answers = [];
            foreach ($activeQuestions as $question) {
                $answers[$question->question_key] = (int) $validated['answers'][$question->question_key];
            }

            $avgInt = count($answers) > 0
                ? max(1, min(4, (int) round(array_sum($answers) / count($answers))))
                : 4;

            $payload = [
                'survey_year' => $currentYear,
                'academic_period_id' => $activePeriod?->id,
                'respondent_name' => $category === 'mitra' && ! empty($validated['respondent_name'])
                    ? $validated['respondent_name']
                    : $user->name,
                'respondent_identifier' => $category === 'mitra' && array_key_exists('respondent_identifier', $validated)
                    ? ($validated['respondent_identifier'] ?: $user->identifier)
                    : $user->identifier,
                'faculty' => 'Fakultas Ilmu Komputer',
                'respondent_unit' => $category === 'mitra'
                    ? (! empty($validated['respondent_unit']) ? $validated['respondent_unit'] : ($user->study_program ?: 'Mitra Kerja Sama'))
                    : ($category === 'dosen'
                        ? 'Program Studi Sistem Informasi'
                        : ($user->study_program ?: 'Program Studi Sistem Informasi')),
                'score_reliability' => $answers['score_reliability'] ?? $avgInt,
                'score_responsiveness' => $answers['score_responsiveness'] ?? $avgInt,
                'score_assurance' => $answers['score_assurance'] ?? $avgInt,
                'score_empathy' => $answers['score_empathy'] ?? $avgInt,
                'score_tangibles' => $answers['score_tangibles'] ?? $avgInt,
                'answers' => $answers,
                'feedback' => $validated['feedback'] ?? null,
                'submitted_at' => now(),
            ];
        } else {
            $validated = $request->validate([
                'score_reliability' => ['required', 'integer', 'min:1', 'max:4'],
                'score_responsiveness' => ['required', 'integer', 'min:1', 'max:4'],
                'score_assurance' => ['required', 'integer', 'min:1', 'max:4'],
                'score_empathy' => ['required', 'integer', 'min:1', 'max:4'],
                'score_tangibles' => ['required', 'integer', 'min:1', 'max:4'],
                'feedback' => ['nullable', 'string', 'max:2000'],
            ]);

            $payload = array_merge($validated, [
                'survey_year' => $currentYear,
                'academic_period_id' => $activePeriod?->id,
                'respondent_name' => $user->name,
                'respondent_identifier' => $user->identifier,
                'faculty' => 'Fakultas Ilmu Komputer',
                'respondent_unit' => $user->study_program ?: 'Program Studi Sistem Informasi',
                'submitted_at' => now(),
            ]);
        }

        SatisfactionSurvey::updateOrCreate($keys, $payload);

        $title = SatisfactionSurvey::CATEGORIES[$category]['title'];
        $returnTo = in_array($request->input('return_to'), ['seminar', 'defense'], true)
            ? (string) $request->input('return_to')
            : null;

        if ($returnTo && $user->role === 'mahasiswa') {
            $gate = SatisfactionSurvey::getStudentSurveyGateStatus($user, $activePeriod, $returnTo);
            if ($gate['next_pending_category']) {
                return redirect()
                    ->route('tracer-study.satisfaction.form', [
                        'category' => $gate['next_pending_category'],
                        'return_to' => $returnTo,
                    ])
                    ->with('success', "Terima kasih! {$title} berhasil disimpan. Lengkapi 1 survei lagi untuk membuka formulir pendaftaran.");
            }

            $targetRoute = $returnTo === 'seminar'
                ? 'seminar-applications.index'
                : 'thesis-defense-applications.index';

            return redirect()
                ->route($targetRoute)
                ->with('success', 'Terima kasih! Seluruh survei kepuasan mahasiswa sudah lengkap. Formulir pendaftaran kini telah terbuka.');
        }

        return redirect()
            ->route('tracer-study.employer-surveys')
            ->with('success', "Terima kasih! Respon Anda untuk {$title} berhasil disimpan.");
    }

    private function turnstileValidationRules(): array
    {
        $enforced = filled(config('services.turnstile.secret_key'))
            && (! app()->environment('testing') || config('services.turnstile.enforce_in_testing'));

        return $enforced
            ? ['cf-turnstile-response' => ['required', new Turnstile()]]
            : [];
    }

    public function publicCategorySurveyForm(string $category)
    {
        if (! in_array($category, ['tendik', 'mitra', 'pengguna_lulusan'], true)) {
            abort(404);
        }

        $meta = SatisfactionSurvey::CATEGORIES[$category];
        $activePeriod = AcademicPeriod::activeFor('tracer');
        $questionSections = SatisfactionSurveyQuestion::groupedActiveForCategory($category);

        return view('tracer-study.public_category_form', compact('category', 'meta', 'activePeriod', 'questionSections'));
    }

    public function submitPublicCategorySurvey(Request $request, string $category)
    {
        if (! in_array($category, ['tendik', 'mitra', 'pengguna_lulusan'], true)) {
            abort(404);
        }

        $activeQuestions = SatisfactionSurveyQuestion::groupedActiveForCategory($category)->flatten(1);

        if ($request->has('answers')) {
            $rules = [
                'respondent_name' => ['required', 'string', 'max:180'],
                'respondent_identifier' => ['nullable', 'string', 'max:80'],
                'respondent_unit' => ['required', 'string', 'max:150'],
                'feedback' => ['nullable', 'string', 'max:2000'],
                'answers' => ['required', 'array'],
            ] + $this->turnstileValidationRules();

            foreach ($activeQuestions as $question) {
                $allowedScores = array_map(
                    fn (array $opt) => (int) ($opt['score'] ?? 0),
                    $question->effectiveScaleOptions()
                );
                $rules["answers.{$question->question_key}"] = ['required', 'integer', Rule::in($allowedScores)];
            }

            $validated = $request->validate($rules);
            $answers = [];
            foreach ($activeQuestions as $question) {
                $answers[$question->question_key] = (int) $validated['answers'][$question->question_key];
            }

            $avgInt = count($answers) > 0
                ? max(1, min(4, (int) round(array_sum($answers) / count($answers))))
                : 4;

            $payload = [
                'respondent_name' => $validated['respondent_name'],
                'respondent_identifier' => $validated['respondent_identifier'] ?? null,
                'faculty' => 'Fakultas Ilmu Komputer',
                'respondent_unit' => $validated['respondent_unit'],
                'score_reliability' => $answers['score_reliability'] ?? $avgInt,
                'score_responsiveness' => $answers['score_responsiveness'] ?? $avgInt,
                'score_assurance' => $answers['score_assurance'] ?? $avgInt,
                'score_empathy' => $answers['score_empathy'] ?? $avgInt,
                'score_tangibles' => $answers['score_tangibles'] ?? $avgInt,
                'answers' => $answers,
                'feedback' => $validated['feedback'] ?? null,
            ];
        } else {
            $payload = $request->validate([
                'respondent_name' => ['required', 'string', 'max:180'],
                'respondent_identifier' => ['nullable', 'string', 'max:80'],
                'respondent_unit' => ['required', 'string', 'max:150'],
                'score_reliability' => ['required', 'integer', 'min:1', 'max:4'],
                'score_responsiveness' => ['required', 'integer', 'min:1', 'max:4'],
                'score_assurance' => ['required', 'integer', 'min:1', 'max:4'],
                'score_empathy' => ['required', 'integer', 'min:1', 'max:4'],
                'score_tangibles' => ['required', 'integer', 'min:1', 'max:4'],
                'feedback' => ['nullable', 'string', 'max:2000'],
            ] + $this->turnstileValidationRules());
            unset($payload['cf-turnstile-response']);
            $payload['faculty'] = 'Fakultas Ilmu Komputer';
        }

        SatisfactionSurvey::create(array_merge($payload, [
            'category' => $category,
            'survey_year' => (int) date('Y'),
            'academic_period_id' => AcademicPeriod::activeFor('tracer')?->id,
            'submitted_at' => now(),
        ]));

        return redirect()
            ->route('tracer-study.satisfaction.public', $category)
            ->with('success', 'Terima kasih! Penilaian survei kepuasan Anda telah tersimpan.');
    }

    public function destroyEmployerSurvey(EmployerSatisfactionSurvey $survey)
    {
        $this->ensureManager();
        $survey->delete();

        return back()->with('success', 'Respon survei kepuasan pengguna berhasil dihapus.');
    }

    public function remindDosenSurvey(User $dosen, WhatsAppService $wa)
    {
        $this->ensureManager();
        if ($dosen->role !== 'dosen') {
            abort(404);
        }

        if (empty($dosen->phone_number)) {
            return back()->with('error', "Nomor WhatsApp {$dosen->name} belum terdaftar.");
        }

        $activePeriod = AcademicPeriod::activeFor('tracer');
        $periodLabel = $activePeriod ? "periode *{$activePeriod->name}*" : 'semester ini';
        $surveyUrl = route('tracer-study.satisfaction.form', 'dosen');

        $message = "Yth. Bapak/Ibu {$dosen->name},\n\n"
            . "Mohon kesediaan Bapak/Ibu untuk mengisi *Survei Kepuasan Dosen Terhadap Layanan Manajemen Fakultas* untuk {$periodLabel} melalui SIBIMA:\n"
            . "{$surveyUrl}\n\n"
            . "Terima kasih atas partisipasi Bapak/Ibu.";

        $sent = $wa->sendMessage($dosen->phone_number, $message);
        if (! $sent) {
            return back()->with('error', "Gagal mengirim pengingat WhatsApp ke {$dosen->name}. Pastikan gateway WA aktif.");
        }

        return back()->with('success', "Pengingat WhatsApp berhasil dikirim ke {$dosen->name}.");
    }

    public function remindMahasiswaSurvey(User $mahasiswa, WhatsAppService $wa)
    {
        $this->ensureManager();
        if ($mahasiswa->role !== 'mahasiswa') {
            abort(404);
        }

        if (empty($mahasiswa->phone_number)) {
            return back()->with('error', "Nomor WhatsApp {$mahasiswa->name} belum terdaftar.");
        }

        $activePeriod = AcademicPeriod::activeFor('tracer');
        $periodLabel = $activePeriod ? "periode *{$activePeriod->name}*" : 'semester ini';
        $surveyUrl = route('tracer-study.employer-surveys');

        $message = "Halo {$mahasiswa->name},\n\n"
            . "Mohon kesediaannya untuk melengkapi *Survei Kepuasan Mahasiswa* (Layanan Kemahasiswaan & Proses Pendidikan) untuk {$periodLabel} melalui SIBIMA:\n"
            . "{$surveyUrl}\n\n"
            . "Terima kasih atas partisipasinya.";

        $sent = $wa->sendMessage($mahasiswa->phone_number, $message);
        if (! $sent) {
            return back()->with('error', "Gagal mengirim pengingat WhatsApp ke {$mahasiswa->name}. Pastikan gateway WA aktif.");
        }

        return back()->with('success', "Pengingat WhatsApp berhasil dikirim ke {$mahasiswa->name}.");
    }

    public function publicEmployerSurveyForm()
    {
        $activePeriod = AcademicPeriod::activeFor('tracer');
        $questionSections = SatisfactionSurveyQuestion::groupedActiveForCategory('pengguna_lulusan_kompetensi');

        return view('tracer-study.public_employer_form', compact('activePeriod', 'questionSections'));
    }

    public function submitPublicEmployerSurvey(Request $request)
    {
        $activeQuestions = SatisfactionSurveyQuestion::groupedActiveForCategory('pengguna_lulusan_kompetensi')->flatten(1);

        if ($request->has('answers')) {
            $rules = [
                'alumni_name' => ['required', 'string', 'max:180'],
                'alumni_nim' => ['nullable', 'string', 'max:40'],
                'study_program' => ['nullable', 'string', 'max:120'],
                'graduation_year' => ['nullable', 'integer', 'min:1990', 'max:2100'],
                'respondent_name' => ['required', 'string', 'max:180'],
                'respondent_position' => ['required', 'string', 'max:150'],
                'company_name' => ['required', 'string', 'max:180'],
                'company_sector' => ['nullable', 'string', 'max:120'],
                'respondent_email' => ['nullable', 'email', 'max:180'],
                'respondent_phone' => ['nullable', 'string', 'max:40'],
                'feedback' => ['nullable', 'string', 'max:2000'],
                'answers' => ['required', 'array'],
            ] + $this->turnstileValidationRules();

            foreach ($activeQuestions as $question) {
                $allowedScores = array_map(
                    fn (array $opt) => (int) ($opt['score'] ?? 0),
                    $question->effectiveScaleOptions()
                );
                $rules["answers.{$question->question_key}"] = ['required', 'integer', Rule::in($allowedScores)];
            }

            $validated = $request->validate($rules);
            $answers = [];
            foreach ($activeQuestions as $question) {
                $answers[$question->question_key] = (int) $validated['answers'][$question->question_key];
            }

            $avgInt = count($answers) > 0
                ? max(1, min(4, (int) round(array_sum($answers) / count($answers))))
                : 4;

            $payload = [
                'alumni_name' => $validated['alumni_name'],
                'alumni_nim' => $validated['alumni_nim'] ?? null,
                'study_program' => ! empty($validated['study_program']) ? $validated['study_program'] : 'Program Studi Sistem Informasi',
                'graduation_year' => $validated['graduation_year'] ?? null,
                'respondent_name' => $validated['respondent_name'],
                'respondent_position' => $validated['respondent_position'],
                'company_name' => $validated['company_name'],
                'company_sector' => $validated['company_sector'] ?? null,
                'respondent_email' => $validated['respondent_email'] ?? null,
                'respondent_phone' => $validated['respondent_phone'] ?? null,
                'score_ethics' => $answers['score_ethics'] ?? $avgInt,
                'score_expertise' => $answers['score_expertise'] ?? $avgInt,
                'score_english' => $answers['score_english'] ?? $avgInt,
                'score_it' => $answers['score_it'] ?? $avgInt,
                'score_communication' => $answers['score_communication'] ?? $avgInt,
                'score_teamwork' => $answers['score_teamwork'] ?? $avgInt,
                'score_development' => $answers['score_development'] ?? $avgInt,
                'answers' => $answers,
                'feedback' => $validated['feedback'] ?? null,
            ];
        } else {
            $payload = $request->validate([
                'alumni_name' => ['required', 'string', 'max:180'],
                'alumni_nim' => ['nullable', 'string', 'max:40'],
                'study_program' => ['nullable', 'string', 'max:120'],
                'graduation_year' => ['nullable', 'integer', 'min:1990', 'max:2100'],
                'respondent_name' => ['required', 'string', 'max:180'],
                'respondent_position' => ['required', 'string', 'max:150'],
                'company_name' => ['required', 'string', 'max:180'],
                'company_sector' => ['nullable', 'string', 'max:120'],
                'respondent_email' => ['nullable', 'email', 'max:180'],
                'respondent_phone' => ['nullable', 'string', 'max:40'],
                'score_ethics' => ['required', 'integer', 'min:1', 'max:4'],
                'score_expertise' => ['required', 'integer', 'min:1', 'max:4'],
                'score_english' => ['required', 'integer', 'min:1', 'max:4'],
                'score_it' => ['required', 'integer', 'min:1', 'max:4'],
                'score_communication' => ['required', 'integer', 'min:1', 'max:4'],
                'score_teamwork' => ['required', 'integer', 'min:1', 'max:4'],
                'score_development' => ['required', 'integer', 'min:1', 'max:4'],
                'feedback' => ['nullable', 'string', 'max:2000'],
            ] + $this->turnstileValidationRules());
            unset($payload['cf-turnstile-response']);
        }

        $alumniProfileId = null;
        if (! empty($payload['alumni_nim'])) {
            $alumniProfileId = AlumniProfile::where('nim', $payload['alumni_nim'])->value('id');
        }

        EmployerSatisfactionSurvey::create(array_merge($payload, [
            'token' => Str::random(40),
            'academic_period_id' => AcademicPeriod::activeFor('tracer')?->id,
            'alumni_profile_id' => $alumniProfileId,
            'submitted_at' => now(),
        ]));

        return redirect()
            ->route('tracer-study.employer-survey.public')
            ->with('success', 'Terima kasih! Penilaian kepuasan pengguna lulusan Anda telah tersimpan untuk peningkatan mutu Fasilkom UNSUB.');
    }

    public function exportExcel(Request $request)
    {
        $this->ensureManager();
        [, , $selectedPeriodId] = $this->resolveSelectedPeriod($request);
        $responses = $this->buildFilteredQuery($request, $selectedPeriodId)->get();

        return Excel::download(
            new TracerStudyKemdiktiExport($responses),
            'tracer-study-kemdiktisaintek-' . now()->format('Ymd-His') . '.xlsx'
        );
    }

    public function exportPdf(Request $request)
    {
        $this->ensureManager();
        [, , $selectedPeriodId] = $this->resolveSelectedPeriod($request);
        $responses = $this->buildFilteredQuery($request, $selectedPeriodId)->get();
        $generatedAt = now();

        $total = $responses->count();
        $absorbed = $responses->whereIn('f8', [1, 3, 4])->count();
        $absorptionRate = $total > 0 ? round(($absorbed / $total) * 100, 1) : 0.0;
        $waitingList = $responses->pluck('f502')->filter(fn ($v) => $v !== null);
        $avgWaiting = $waitingList->isNotEmpty() ? round($waitingList->avg(), 1) : 0.0;

        $pdf = Pdf::loadView('tracer-study.pdf', compact(
            'responses',
            'generatedAt',
            'total',
            'absorptionRate',
            'avgWaiting'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('laporan-tracer-study-sibima-' . now()->format('Ymd-His') . '.pdf');
    }
}
