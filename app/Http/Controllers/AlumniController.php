<?php

namespace App\Http\Controllers;

use App\Exports\AlumniExport;
use App\Exports\AlumniImportTemplateExport;
use App\Models\AlumniCareer;
use App\Models\AlumniProfile;
use App\Models\Graduation;
use App\Models\Thesis;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class AlumniController extends Controller
{
    private function ensureModuleAccess(): User
    {
        $user = Auth::user();
        $allowedRoles = config('modules.items.alumni.roles', ['mahasiswa', 'dosen', 'kaprodi', 'admin']);
        if (! $user || ! in_array($user->role, $allowedRoles, true)) {
            abort(403, 'Anda tidak memiliki akses ke modul Pengelolaan Alumni.');
        }

        if ($user->role === 'mahasiswa' && ! $user->isAlumniEligible()) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                redirect()->route('portal.index')
                    ->with('alumni_locked', true)
                    ->with('info', 'Modul Pengelolaan Alumni hanya aktif bagi mahasiswa yang sudah dinyatakan lulus / menjadi alumni.')
            );
        }

        return $user;
    }

    private function ensureManager(): User
    {
        $user = $this->ensureModuleAccess();
        if (! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Hanya Admin atau Kaprodi yang dapat melakukan tindakan ini.');
        }

        return $user;
    }

    private function buildFilteredQuery(Request $request): Builder
    {
        $query = AlumniProfile::query()->with(['user', 'careers']);

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function (Builder $sub) use ($search) {
                $like = '%' . $search . '%';
                $sub->where('nim', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('company_name', 'like', $like)
                    ->orWhere('job_title', 'like', $like)
                    ->orWhere('current_city', 'like', $like)
                    ->orWhere('industry_sector', 'like', $like);
            });
        }

        if ($gradYear = $request->query('graduation_year')) {
            $query->where('graduation_year', (int) $gradYear);
        }

        if ($entryYear = $request->query('entry_year')) {
            $query->where('entry_year', (int) $entryYear);
        }

        if ($prodi = trim((string) $request->query('study_program', ''))) {
            $query->where('study_program', $prodi);
        }

        if ($status = trim((string) $request->query('employment_status', ''))) {
            $query->where('employment_status', $status);
        }

        return $query->orderByDesc('graduation_year')->orderBy('name');
    }

    private function computeKpis(Builder $baseQuery): array
    {
        $all = (clone $baseQuery)->get([
            'id',
            'employment_status',
            'waiting_period_months',
            'field_relevance',
        ]);

        $total = $all->count();
        $absorbed = $all->whereIn('employment_status', ['working', 'entrepreneur', 'further_study'])->count();
        $absorptionRate = $total > 0 ? round(($absorbed / $total) * 100, 1) : 0.0;

        $waitingValues = $all->pluck('waiting_period_months')->filter(fn ($v) => $v !== null);
        $avgWaiting = $waitingValues->isNotEmpty() ? round($waitingValues->avg(), 1) : 0.0;

        $relevanceAnswered = $all->whereNotNull('field_relevance')->where('field_relevance', '!=', '');
        $highRelevance = $relevanceAnswered->where('field_relevance', 'tinggi')->count();
        $highRelevanceRate = $relevanceAnswered->isNotEmpty()
            ? round(($highRelevance / $relevanceAnswered->count()) * 100, 1)
            : 0.0;

        return [
            'total_alumni' => $total,
            'absorbed_count' => $absorbed,
            'absorption_rate' => $absorptionRate,
            'avg_waiting_months' => $avgWaiting,
            'high_relevance_rate' => $highRelevanceRate,
        ];
    }

    public function dashboard(Request $request)
    {
        $user = $this->ensureModuleAccess();
        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);

        $baseQuery = AlumniProfile::query();
        $kpis = $this->computeKpis($baseQuery);

        $allProfiles = AlumniProfile::query()
            ->select([
                'id', 'nim', 'name', 'study_program', 'graduation_year',
                'employment_status', 'company_name', 'job_title', 'current_city',
                'field_relevance', 'updated_at',
            ])
            ->get();

        $totalCareers = AlumniCareer::query()->count();
        $unsyncedGraduatesCount = 0;
        if ($isManager && \Illuminate\Support\Facades\Schema::hasTable('graduations')) {
            $syncedUserIds = AlumniProfile::whereNotNull('user_id')->pluck('user_id')->all();
            $unsyncedGraduatesCount = Graduation::where('status', 'approved')
                ->whereNotNull('student_id')
                ->when(! empty($syncedUserIds), fn ($q) => $q->whereNotIn('student_id', $syncedUserIds))
                ->count();
        }

        $statusDistribution = collect(AlumniProfile::EMPLOYMENT_STATUSES)->map(function (string $label, string $key) use ($allProfiles) {
            $count = $allProfiles->where('employment_status', $key)->count();
            $total = max(1, $allProfiles->count());
            return [
                'key' => $key,
                'label' => $label,
                'count' => $count,
                'pct' => round(($count / $total) * 100, 1),
            ];
        })->values();

        $graduationTrend = $allProfiles
            ->filter(fn ($a) => ! empty($a->graduation_year))
            ->groupBy('graduation_year')
            ->map(fn ($group, $year) => [
                'year' => (int) $year,
                'total' => $group->count(),
                'absorbed' => $group->whereIn('employment_status', ['working', 'entrepreneur', 'further_study'])->count(),
            ])
            ->sortByDesc('year')
            ->take(6)
            ->sortBy('year')
            ->values();

        $topCities = $allProfiles
            ->pluck('current_city')
            ->map(fn ($c) => trim((string) $c))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->take(6);

        $topCompanies = $allProfiles
            ->pluck('company_name')
            ->map(fn ($c) => trim((string) $c))
            ->filter()
            ->countBy()
            ->sortDesc()
            ->take(6);

        $recentAlumni = $allProfiles->sortByDesc('updated_at')->take(8)->values();

        $linkedAccountCount = AlumniProfile::query()->whereNotNull('user_id')->count();

        return view('alumni.dashboard', compact(
            'user',
            'isManager',
            'kpis',
            'totalCareers',
            'linkedAccountCount',
            'unsyncedGraduatesCount',
            'statusDistribution',
            'graduationTrend',
            'topCities',
            'topCompanies',
            'recentAlumni'
        ));
    }

    public function index(Request $request)
    {
        $user = $this->ensureModuleAccess();
        $canManage = in_array($user->role, ['admin', 'kaprodi'], true);

        $filteredQuery = $this->buildFilteredQuery($request);
        $kpis = $this->computeKpis($filteredQuery);
        $alumniList = $filteredQuery->paginate(15)->withQueryString();

        $graduationYears = AlumniProfile::query()
            ->whereNotNull('graduation_year')
            ->distinct()
            ->orderByDesc('graduation_year')
            ->pluck('graduation_year');

        $entryYears = AlumniProfile::query()
            ->whereNotNull('entry_year')
            ->distinct()
            ->orderByDesc('entry_year')
            ->pluck('entry_year');

        $studyPrograms = AlumniProfile::query()
            ->whereNotNull('study_program')
            ->where('study_program', '!=', '')
            ->distinct()
            ->orderBy('study_program')
            ->pluck('study_program');

        $myProfile = null;
        if ($user->role === 'mahasiswa') {
            $myProfile = AlumniProfile::where('user_id', $user->id)
                ->when($user->identifier, fn ($q) => $q->orWhere('nim', $user->identifier))
                ->first();
        }

        return view('alumni.index', compact(
            'user',
            'canManage',
            'alumniList',
            'kpis',
            'graduationYears',
            'entryYears',
            'studyPrograms',
            'myProfile'
        ));
    }

    public function myProfile()
    {
        $user = $this->ensureModuleAccess();
        if ($user->role !== 'mahasiswa') {
            abort(403, 'Halaman profil karier pribadi hanya untuk akun mahasiswa/alumni.');
        }

        $profile = AlumniProfile::where('user_id', $user->id)
            ->when($user->identifier, fn ($q) => $q->orWhere('nim', $user->identifier))
            ->first();

        if (! $profile) {
            $graduation = Graduation::with('thesis')
                ->where('student_id', $user->id)
                ->where('status', 'approved')
                ->latest('graduation_date')
                ->first();

            $thesis = $graduation?->thesis ?? Thesis::where('student_id', $user->id)->latest('id')->first();

            $profile = new AlumniProfile([
                'user_id' => $user->id,
                'nim' => $user->identifier ?: ('USR-' . $user->id),
                'name' => $user->name,
                'study_program' => $user->study_program,
                'entry_year' => $user->entry_year,
                'graduation_date' => $graduation?->graduation_date,
                'graduation_year' => $graduation?->graduation_date?->year,
                'gpa' => $graduation?->gpa,
                'predicate' => $graduation?->predicate,
                'thesis_title' => $thesis?->final_title ?: $thesis?->title,
                'email' => $user->email,
                'phone_number' => $user->phone_number,
                'employment_status' => 'other',
                'is_public_contact' => false,
            ]);
        }

        $careers = $profile->exists ? $profile->careers()->get() : collect();

        return view('alumni.my_profile', compact('user', 'profile', 'careers'));
    }

    public function updateMyProfile(Request $request)
    {
        $user = $this->ensureModuleAccess();
        if ($user->role !== 'mahasiswa') {
            abort(403, 'Halaman profil karier pribadi hanya untuk akun mahasiswa/alumni.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'study_program' => ['nullable', 'string', 'max:120'],
            'entry_year' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'graduation_year' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'gpa' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'predicate' => ['nullable', 'string', 'max:60'],
            'thesis_title' => ['nullable', 'string', 'max:1000'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone_number' => ['nullable', 'string', 'max:40'],
            'current_city' => ['nullable', 'string', 'max:120'],
            'employment_status' => ['required', Rule::in(array_keys(AlumniProfile::EMPLOYMENT_STATUSES))],
            'company_name' => ['nullable', 'string', 'max:180'],
            'job_title' => ['nullable', 'string', 'max:150'],
            'industry_sector' => ['nullable', 'string', 'max:120'],
            'company_scale' => ['nullable', Rule::in(array_keys(AlumniProfile::COMPANY_SCALES))],
            'field_relevance' => ['nullable', Rule::in(array_keys(AlumniProfile::FIELD_RELEVANCES))],
            'waiting_period_months' => ['nullable', 'integer', 'min:0', 'max:120'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'is_public_contact' => ['nullable', 'boolean'],
        ]);

        $profile = AlumniProfile::where('user_id', $user->id)
            ->when($user->identifier, fn ($q) => $q->orWhere('nim', $user->identifier))
            ->first();

        $nim = $profile?->nim ?: ($user->identifier ?: ('USR-' . $user->id));

        $payload = array_merge($validated, [
            'user_id' => $user->id,
            'nim' => $nim,
            'is_public_contact' => $request->boolean('is_public_contact'),
            'last_updated_by' => $user->id,
            'source' => $profile?->source ?: 'manual',
        ]);

        if ($profile) {
            $profile->update($payload);
        } else {
            AlumniProfile::create($payload);
        }

        return redirect()
            ->route('alumni.my-profile')
            ->with('success', 'Profil alumni dan status karier Anda berhasil diperbarui.');
    }

    public function storeCareer(Request $request)
    {
        $user = $this->ensureModuleAccess();
        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);

        $validated = $request->validate([
            'alumni_profile_id' => ['nullable', 'integer', 'exists:alumni_profiles,id'],
            'company_name' => ['required', 'string', 'max:180'],
            'job_title' => ['required', 'string', 'max:150'],
            'industry_sector' => ['nullable', 'string', 'max:120'],
            'company_scale' => ['nullable', Rule::in(array_keys(AlumniProfile::COMPANY_SCALES))],
            'city' => ['nullable', 'string', 'max:120'],
            'start_year' => ['required', 'integer', 'min:1990', 'max:2100'],
            'end_year' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'is_current' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($isManager && ! empty($validated['alumni_profile_id'])) {
            $profile = AlumniProfile::findOrFail($validated['alumni_profile_id']);
        } else {
            if ($user->role !== 'mahasiswa') {
                abort(403, 'Anda tidak memiliki izin menambahkan riwayat karier untuk profil ini.');
            }

            $profile = AlumniProfile::where('user_id', $user->id)
                ->when($user->identifier, fn ($q) => $q->orWhere('nim', $user->identifier))
                ->first();

            if (! $profile) {
                $profile = AlumniProfile::create([
                    'user_id' => $user->id,
                    'nim' => $user->identifier ?: ('USR-' . $user->id),
                    'name' => $user->name,
                    'study_program' => $user->study_program,
                    'entry_year' => $user->entry_year,
                    'email' => $user->email,
                    'phone_number' => $user->phone_number,
                    'employment_status' => 'working',
                    'source' => 'manual',
                    'last_updated_by' => $user->id,
                ]);
            }
        }

        $isCurrent = $request->boolean('is_current');

        DB::transaction(function () use ($profile, $validated, $isCurrent, $user) {
            if ($isCurrent) {
                $profile->careers()->update(['is_current' => false]);
            }

            AlumniCareer::create([
                'alumni_profile_id' => $profile->id,
                'company_name' => $validated['company_name'],
                'job_title' => $validated['job_title'],
                'industry_sector' => $validated['industry_sector'] ?? null,
                'company_scale' => $validated['company_scale'] ?? null,
                'city' => $validated['city'] ?? null,
                'start_year' => $validated['start_year'],
                'end_year' => $isCurrent ? null : ($validated['end_year'] ?? null),
                'is_current' => $isCurrent,
                'description' => $validated['description'] ?? null,
            ]);

            if ($isCurrent) {
                $profile->update([
                    'employment_status' => $profile->employment_status === 'other' ? 'working' : $profile->employment_status,
                    'company_name' => $validated['company_name'],
                    'job_title' => $validated['job_title'],
                    'industry_sector' => $validated['industry_sector'] ?? $profile->industry_sector,
                    'company_scale' => $validated['company_scale'] ?? $profile->company_scale,
                    'current_city' => $validated['city'] ?? $profile->current_city,
                    'last_updated_by' => $user->id,
                ]);
            }
        });

        return back()->with('success', 'Riwayat karier berhasil ditambahkan.');
    }

    public function destroyCareer(AlumniCareer $career)
    {
        $user = $this->ensureModuleAccess();
        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);
        $profile = $career->profile;

        if (! $isManager && (! $profile || (int) $profile->user_id !== (int) $user->id)) {
            abort(403, 'Anda tidak memiliki izin menghapus riwayat karier ini.');
        }

        $career->delete();

        return back()->with('success', 'Riwayat karier berhasil dihapus.');
    }

    public function store(Request $request)
    {
        $manager = $this->ensureManager();
        $validated = $this->validateAlumniPayload($request);

        $linkedUser = User::where('identifier', $validated['nim'])->first();
        AlumniProfile::create(array_merge($validated, [
            'user_id' => $linkedUser?->id,
            'is_public_contact' => $request->boolean('is_public_contact'),
            'source' => 'manual',
            'last_updated_by' => $manager->id,
        ]));

        return redirect()
            ->route('alumni.index')
            ->with('success', 'Data alumni berhasil ditambahkan.');
    }

    public function update(Request $request, AlumniProfile $alumni)
    {
        $manager = $this->ensureManager();
        $validated = $this->validateAlumniPayload($request, $alumni->id);

        $linkedUserId = $alumni->user_id ?: User::where('identifier', $validated['nim'])->value('id');
        $alumni->update(array_merge($validated, [
            'user_id' => $linkedUserId,
            'is_public_contact' => $request->boolean('is_public_contact'),
            'last_updated_by' => $manager->id,
        ]));

        return redirect()
            ->route('alumni.index')
            ->with('success', 'Data alumni berhasil diperbarui.');
    }

    public function destroy(AlumniProfile $alumni)
    {
        $this->ensureManager();
        $alumni->delete();

        return redirect()
            ->route('alumni.index')
            ->with('success', 'Data alumni berhasil dihapus.');
    }

    public function syncGraduates()
    {
        $manager = $this->ensureManager();

        $candidates = [];

        $graduations = Graduation::with(['student', 'thesis'])
            ->where('status', 'approved')
            ->get();

        foreach ($graduations as $grad) {
            $student = $grad->student;
            if (! $student) {
                continue;
            }
            $nim = trim((string) ($student->identifier ?: ('USR-' . $student->id)));
            $gradDate = $grad->graduation_date ?: $grad->approved_at;
            $candidates[$nim] = [
                'user_id' => $student->id,
                'nim' => $nim,
                'name' => $student->name,
                'study_program' => $student->study_program,
                'entry_year' => $student->entry_year,
                'graduation_date' => $gradDate ? Carbon::parse($gradDate)->toDateString() : null,
                'graduation_year' => $gradDate ? Carbon::parse($gradDate)->year : null,
                'gpa' => $grad->gpa,
                'predicate' => $grad->predicate,
                'thesis_title' => $grad->thesis?->final_title ?: $grad->thesis?->title,
                'email' => $student->email,
                'phone_number' => $student->phone_number,
            ];
        }

        $completedTheses = Thesis::with('student')
            ->where('status', 'completed')
            ->get();

        foreach ($completedTheses as $thesis) {
            $student = $thesis->student;
            if (! $student) {
                continue;
            }
            $nim = trim((string) ($student->identifier ?: ('USR-' . $student->id)));
            $existing = $candidates[$nim] ?? [];
            $candidates[$nim] = array_merge([
                'user_id' => $student->id,
                'nim' => $nim,
                'name' => $student->name,
                'study_program' => $student->study_program,
                'entry_year' => $student->entry_year,
                'graduation_date' => $thesis->updated_at?->toDateString(),
                'graduation_year' => $thesis->updated_at?->year,
                'gpa' => null,
                'predicate' => null,
                'thesis_title' => $thesis->final_title ?: $thesis->title,
                'email' => $student->email,
                'phone_number' => $student->phone_number,
            ], array_filter($existing, fn ($v) => $v !== null && $v !== ''));
        }

        $pddiktiGraduates = User::where('role', 'mahasiswa')
            ->whereRaw("LOWER(COALESCE(pddikti_status, '')) LIKE ?", ['%lulus%'])
            ->get();

        foreach ($pddiktiGraduates as $student) {
            $nim = trim((string) ($student->identifier ?: ('USR-' . $student->id)));
            $existing = $candidates[$nim] ?? [];
            $candidates[$nim] = array_merge([
                'user_id' => $student->id,
                'nim' => $nim,
                'name' => $student->name,
                'study_program' => $student->study_program,
                'entry_year' => $student->entry_year,
                'graduation_date' => null,
                'graduation_year' => null,
                'gpa' => null,
                'predicate' => null,
                'thesis_title' => null,
                'email' => $student->email,
                'phone_number' => $student->phone_number,
            ], array_filter($existing, fn ($v) => $v !== null && $v !== ''));
        }

        $createdCount = 0;
        $updatedCount = 0;

        DB::transaction(function () use ($candidates, $manager, &$createdCount, &$updatedCount) {
            foreach ($candidates as $nim => $data) {
                $profile = AlumniProfile::where('nim', $nim)
                    ->orWhere('user_id', $data['user_id'])
                    ->first();

                if (! $profile) {
                    AlumniProfile::create(array_merge($data, [
                        'employment_status' => 'other',
                        'source' => 'sync',
                        'last_updated_by' => $manager->id,
                    ]));
                    $createdCount++;
                    continue;
                }

                $patch = [];
                foreach (['user_id', 'study_program', 'entry_year', 'graduation_date', 'graduation_year', 'gpa', 'predicate', 'thesis_title', 'email', 'phone_number'] as $field) {
                    if (($profile->{$field} === null || $profile->{$field} === '') && ! empty($data[$field])) {
                        $patch[$field] = $data[$field];
                    }
                }

                if (! empty($patch)) {
                    $patch['last_updated_by'] = $manager->id;
                    $profile->update($patch);
                    $updatedCount++;
                }
            }
        });

        return redirect()
            ->route('alumni.index')
            ->with('success', "Sinkronisasi selesai: {$createdCount} alumni baru ditambahkan, {$updatedCount} profil dilengkapi.");
    }

    public function downloadImportTemplate()
    {
        $this->ensureManager();

        return Excel::download(new AlumniImportTemplateExport(), 'template_import_alumni_sibima.xlsx');
    }

    public function importExcel(Request $request)
    {
        $manager = $this->ensureManager();

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $sheets = Excel::toArray(new class {}, $request->file('file'));
        $rows = $sheets[0] ?? [];

        if (count($rows) < 2) {
            return back()->with('error', 'File import kosong atau tidak memiliki baris data.');
        }

        $headers = array_map(function ($h) {
            return Str::of((string) $h)->trim()->lower()->replace([' ', '-', '/'], '_')->toString();
        }, $rows[0]);

        $imported = 0;
        $updated = 0;

        DB::transaction(function () use ($rows, $headers, $manager, &$imported, &$updated) {
            foreach (array_slice($rows, 1) as $row) {
                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $assoc = [];
                foreach ($headers as $idx => $key) {
                    if ($key !== '') {
                        $assoc[$key] = isset($row[$idx]) ? trim((string) $row[$idx]) : null;
                    }
                }

                $nim = $assoc['nim'] ?? null;
                $name = $assoc['nama'] ?? ($assoc['name'] ?? null);
                if (! $nim || ! $name) {
                    continue;
                }

                $status = $this->normalizeEmploymentStatus($assoc['status_kerja'] ?? ($assoc['employment_status'] ?? null));
                $scale = $this->normalizeCompanyScale($assoc['skala_perusahaan'] ?? ($assoc['company_scale'] ?? null));
                $relevance = $this->normalizeFieldRelevance($assoc['kesesuaian_bidang'] ?? ($assoc['field_relevance'] ?? null));
                $linkedUser = User::where('identifier', $nim)->first();

                $payload = [
                    'user_id' => $linkedUser?->id,
                    'nim' => $nim,
                    'name' => $name,
                    'study_program' => $assoc['program_studi'] ?? ($assoc['study_program'] ?? null),
                    'entry_year' => is_numeric($assoc['angkatan'] ?? null) ? (int) $assoc['angkatan'] : null,
                    'graduation_year' => is_numeric($assoc['tahun_lulus'] ?? null) ? (int) $assoc['tahun_lulus'] : null,
                    'gpa' => is_numeric($assoc['ipk'] ?? null) ? (float) $assoc['ipk'] : null,
                    'predicate' => $assoc['predikat'] ?? null,
                    'thesis_title' => $assoc['judul_skripsi'] ?? null,
                    'email' => $assoc['email'] ?? null,
                    'phone_number' => $assoc['no_hp'] ?? ($assoc['phone_number'] ?? null),
                    'current_city' => $assoc['kota'] ?? ($assoc['current_city'] ?? null),
                    'employment_status' => $status,
                    'company_name' => $assoc['perusahaan'] ?? ($assoc['company_name'] ?? null),
                    'job_title' => $assoc['jabatan'] ?? ($assoc['job_title'] ?? null),
                    'industry_sector' => $assoc['sektor_industri'] ?? ($assoc['industry_sector'] ?? null),
                    'company_scale' => $scale,
                    'field_relevance' => $relevance,
                    'waiting_period_months' => is_numeric($assoc['masa_tunggu_bulan'] ?? null) ? (int) $assoc['masa_tunggu_bulan'] : null,
                    'linkedin_url' => $assoc['linkedin_url'] ?? null,
                    'source' => 'import',
                    'last_updated_by' => $manager->id,
                ];

                $existing = AlumniProfile::where('nim', $nim)->first();
                if ($existing) {
                    $existing->update(array_filter($payload, fn ($v) => $v !== null && $v !== ''));
                    $updated++;
                } else {
                    AlumniProfile::create($payload);
                    $imported++;
                }
            }
        });

        return redirect()
            ->route('alumni.index')
            ->with('success', "Import Excel alumni selesai: {$imported} data baru, {$updated} data diperbarui.");
    }

    public function analytics(Request $request)
    {
        $user = $this->ensureModuleAccess();
        $canManage = in_array($user->role, ['admin', 'kaprodi'], true);

        $query = AlumniProfile::query();
        if ($gradYear = $request->query('graduation_year')) {
            $query->where('graduation_year', (int) $gradYear);
        }
        if ($prodi = trim((string) $request->query('study_program', ''))) {
            $query->where('study_program', $prodi);
        }

        $kpis = $this->computeKpis($query);
        $records = (clone $query)->get();

        $statusLabels = [];
        $statusValues = [];
        foreach (AlumniProfile::EMPLOYMENT_STATUSES as $key => $label) {
            $statusLabels[] = $label;
            $statusValues[] = $records->where('employment_status', $key)->count();
        }

        $relevanceLabels = [];
        $relevanceValues = [];
        foreach (AlumniProfile::FIELD_RELEVANCES as $key => $label) {
            $relevanceLabels[] = $label;
            $relevanceValues[] = $records->where('field_relevance', $key)->count();
        }

        $scaleLabels = [];
        $scaleValues = [];
        foreach (AlumniProfile::COMPANY_SCALES as $key => $label) {
            $scaleLabels[] = $label;
            $scaleValues[] = $records->where('company_scale', $key)->count();
        }

        $byGradYear = $records->whereNotNull('graduation_year')
            ->groupBy('graduation_year')
            ->sortKeys();

        $graduationYearChart = [
            'labels' => $byGradYear->keys()->map(fn ($y) => (string) $y)->values()->all(),
            'values' => $byGradYear->map->count()->values()->all(),
        ];

        $statusChart = ['labels' => $statusLabels, 'values' => $statusValues];
        $relevanceChart = ['labels' => $relevanceLabels, 'values' => $relevanceValues];
        $scaleChart = ['labels' => $scaleLabels, 'values' => $scaleValues];

        $graduationYears = AlumniProfile::query()
            ->whereNotNull('graduation_year')
            ->distinct()
            ->orderByDesc('graduation_year')
            ->pluck('graduation_year');

        $studyPrograms = AlumniProfile::query()
            ->whereNotNull('study_program')
            ->where('study_program', '!=', '')
            ->distinct()
            ->orderBy('study_program')
            ->pluck('study_program');

        return view('alumni.analytics', compact(
            'user',
            'canManage',
            'kpis',
            'statusChart',
            'relevanceChart',
            'scaleChart',
            'graduationYearChart',
            'graduationYears',
            'studyPrograms'
        ));
    }

    public function exportExcel(Request $request)
    {
        $this->ensureManager();
        $profiles = $this->buildFilteredQuery($request)->get();
        $filename = 'data-alumni-sibima-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new AlumniExport($profiles), $filename);
    }

    public function exportPdf(Request $request)
    {
        $this->ensureManager();
        $filteredQuery = $this->buildFilteredQuery($request);
        $kpis = $this->computeKpis($filteredQuery);
        $alumniList = $filteredQuery->get();
        $generatedAt = now();

        $pdf = Pdf::loadView('alumni.pdf', compact('alumniList', 'kpis', 'generatedAt'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('laporan-alumni-sibima-' . now()->format('Ymd-His') . '.pdf');
    }

    private function validateAlumniPayload(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nim' => ['required', 'string', 'max:40', Rule::unique('alumni_profiles', 'nim')->ignore($ignoreId)],
            'name' => ['required', 'string', 'max:180'],
            'study_program' => ['nullable', 'string', 'max:120'],
            'entry_year' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'graduation_year' => ['nullable', 'integer', 'min:1990', 'max:2100'],
            'graduation_date' => ['nullable', 'date'],
            'gpa' => ['nullable', 'numeric', 'min:0', 'max:4'],
            'predicate' => ['nullable', 'string', 'max:60'],
            'thesis_title' => ['nullable', 'string', 'max:1000'],
            'email' => ['nullable', 'email', 'max:180'],
            'phone_number' => ['nullable', 'string', 'max:40'],
            'current_city' => ['nullable', 'string', 'max:120'],
            'employment_status' => ['required', Rule::in(array_keys(AlumniProfile::EMPLOYMENT_STATUSES))],
            'company_name' => ['nullable', 'string', 'max:180'],
            'job_title' => ['nullable', 'string', 'max:150'],
            'industry_sector' => ['nullable', 'string', 'max:120'],
            'company_scale' => ['nullable', Rule::in(array_keys(AlumniProfile::COMPANY_SCALES))],
            'field_relevance' => ['nullable', Rule::in(array_keys(AlumniProfile::FIELD_RELEVANCES))],
            'waiting_period_months' => ['nullable', 'integer', 'min:0', 'max:120'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'is_public_contact' => ['nullable', 'boolean'],
        ]);
    }

    private function normalizeEmploymentStatus(?string $raw): string
    {
        $value = Str::lower(trim((string) $raw));
        return match (true) {
            in_array($value, ['working', 'bekerja', 'kerja'], true) => 'working',
            in_array($value, ['entrepreneur', 'wirausaha', 'wiraswasta', 'usaha'], true) => 'entrepreneur',
            in_array($value, ['further_study', 'studi lanjut', 'kuliah', 's2', 's3'], true) => 'further_study',
            in_array($value, ['job_seeking', 'mencari kerja', 'belum bekerja'], true) => 'job_seeking',
            default => 'other',
        };
    }

    private function normalizeCompanyScale(?string $raw): ?string
    {
        $value = Str::lower(trim((string) $raw));
        if ($value === '') {
            return null;
        }

        return match (true) {
            str_contains($value, 'multi') || str_contains($value, 'inter') => 'multinasional',
            str_contains($value, 'nasional') => 'nasional',
            str_contains($value, 'lokal') || str_contains($value, 'daerah') => 'lokal',
            default => null,
        };
    }

    private function normalizeFieldRelevance(?string $raw): ?string
    {
        $value = Str::lower(trim((string) $raw));
        if ($value === '') {
            return null;
        }

        return match (true) {
            str_contains($value, 'tinggi') || str_contains($value, 'sangat') => 'tinggi',
            str_contains($value, 'sedang') || str_contains($value, 'cukup') => 'sedang',
            str_contains($value, 'rendah') || str_contains($value, 'tidak') => 'rendah',
            default => null,
        };
    }
}
