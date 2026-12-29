<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\CapstoneEvaluation;
use App\Models\CapstoneLecturer;
use App\Models\CapstonePresentation;
use App\Models\CapstoneProject;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class CapstonePresentationController extends Controller
{
    private function ensureModuleAccess(): User
    {
        $user = Auth::user();
        $allowedRoles = config('modules.items.capstone.roles', ['mahasiswa', 'dosen', 'kaprodi', 'admin']);
        if (! $user || ! in_array($user->role, $allowedRoles, true)) {
            abort(403, 'Anda tidak memiliki akses ke modul Bimbingan Capstone Project.');
        }

        if (! $user->isCapstoneEligible()) {
            abort(403, 'Anda belum memiliki akses ke modul Bimbingan Capstone Project.');
        }

        return $user;
    }

    private function canManage(User $user): bool
    {
        return in_array($user->role, ['admin', 'kaprodi'], true)
            || ($user->role === 'dosen' && $user->isCapstoneEligible());
    }

    public function index(Request $request)
    {
        $user = $this->ensureModuleAccess();
        $request->session()->put('active_module', 'capstone');

        $isManager = in_array($user->role, ['admin', 'kaprodi'], true);
        $isDosen = $user->role === 'dosen';
        $isMahasiswa = $user->role === 'mahasiswa';
        $canManage = $this->canManage($user);

        $activePeriod = AcademicPeriod::activeFor('capstone');
        $periods = AcademicPeriod::orderByDesc('start_date')->orderByDesc('id')->get();
        $periodFilter = $request->has('period_id') ? trim((string) $request->query('period_id', '')) : '';
        $stageFilter = (string) $request->query('stage', 'all');
        if (! in_array($stageFilter, ['all', CapstoneEvaluation::STAGE_UTS, CapstoneEvaluation::STAGE_UAS], true)) {
            $stageFilter = 'all';
        }
        $search = trim((string) $request->query('search', ''));

        $projectsQuery = CapstoneProject::query()
            ->with(['academicPeriod:id,name', 'members.student:id,name,identifier']);

        if ($isMahasiswa) {
            $projectsQuery->whereHas('members', fn ($q) => $q->where('student_id', $user->id));
        } else {
            if ($periodFilter !== '') {
                $projectsQuery->where('academic_period_id', (int) $periodFilter);
            } elseif (! $request->has('period_id') && $activePeriod) {
                $hasActive = (clone $projectsQuery)->where('academic_period_id', $activePeriod->id)->exists();
                if ($hasActive) {
                    $periodFilter = (string) $activePeriod->id;
                    $projectsQuery->where('academic_period_id', $activePeriod->id);
                }
            }
        }

        $projects = $projectsQuery
            ->orderByRaw('CASE WHEN group_number IS NULL THEN 1 ELSE 0 END')
            ->orderBy('group_number')
            ->orderByDesc('id')
            ->get();

        $projectIds = $projects->pluck('id')->all();

        $presentationsQuery = CapstonePresentation::query()
            ->with([
                'project.academicPeriod:id,name',
                'project.members.student:id,name,identifier',
                'examinerCapstone:id,name,identifier',
                'examinerApsi:id,name,identifier',
                'examinerWorkshop:id,name,identifier',
            ])
            ->whereIn('capstone_project_id', $projectIds);

        if ($stageFilter !== 'all') {
            $presentationsQuery->where('stage', $stageFilter);
        }

        if ($search !== '') {
            $presentationsQuery->where(function ($q) use ($search) {
                $q->where('location', 'like', "%{$search}%")
                    ->orWhereHas('project', function ($pq) use ($search) {
                        $pq->where('team_name', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%")
                            ->orWhereHas('members.student', fn ($m) => $m->where('name', 'like', "%{$search}%"));
                    });
            });
        }

        $presentations = $presentationsQuery
            ->orderBy('scheduled_date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $lecturers = User::query()
            ->whereIn('role', ['dosen', 'kaprodi'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'identifier']);

        $plotted = CapstoneLecturer::query()
            ->where('is_active', true)
            ->get(['dosen_id', 'course_key']);

        $defaultExaminers = [
            CapstoneEvaluation::COURSE_CAPSTONE => $plotted->firstWhere('course_key', CapstoneEvaluation::COURSE_CAPSTONE)?->dosen_id,
            CapstoneEvaluation::COURSE_APSI => $plotted->firstWhere('course_key', CapstoneEvaluation::COURSE_APSI)?->dosen_id,
            CapstoneEvaluation::COURSE_WORKSHOP => $plotted->firstWhere('course_key', CapstoneEvaluation::COURSE_WORKSHOP)?->dosen_id,
        ];

        $stats = [
            'total' => $presentations->count(),
            'uts' => $presentations->where('stage', CapstoneEvaluation::STAGE_UTS)->count(),
            'uas' => $presentations->where('stage', CapstoneEvaluation::STAGE_UAS)->count(),
            'completed' => $presentations->where('status', 'completed')->count(),
        ];

        return view('capstone.presentations', compact(
            'user',
            'isManager',
            'isDosen',
            'isMahasiswa',
            'canManage',
            'periods',
            'periodFilter',
            'stageFilter',
            'search',
            'projects',
            'presentations',
            'lecturers',
            'defaultExaminers',
            'stats'
        ));
    }

    public function store(Request $request)
    {
        $user = $this->ensureModuleAccess();
        if (! $this->canManage($user)) {
            abort(403, 'Hanya Dosen Capstone terplot atau Kaprodi/Admin yang dapat menjadwalkan presentasi.');
        }

        $validated = $request->validate([
            'capstone_project_id' => ['required', 'integer', 'exists:capstone_projects,id'],
            'stage' => ['required', Rule::in([CapstoneEvaluation::STAGE_UTS, CapstoneEvaluation::STAGE_UAS])],
            'scheduled_date' => ['required', 'date'],
            'start_time' => ['required', 'string', 'max:10'],
            'end_time' => ['nullable', 'string', 'max:10'],
            'mode' => ['required', Rule::in(array_keys(CapstonePresentation::MODES))],
            'location' => ['nullable', 'string', 'max:255'],
            'examiner_capstone_id' => ['nullable', 'integer', 'exists:users,id'],
            'examiner_apsi_id' => ['nullable', 'integer', 'exists:users,id'],
            'examiner_workshop_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['required', Rule::in(array_keys(CapstonePresentation::STATUSES))],
            'minutes_notes' => ['nullable', 'string', 'max:4000'],
        ], [
            'capstone_project_id.required' => 'Pilih kelompok proyek Capstone.',
            'scheduled_date.required' => 'Tanggal presentasi wajib diisi.',
            'start_time.required' => 'Jam mulai presentasi wajib diisi.',
        ]);

        $presentation = CapstonePresentation::updateOrCreate(
            [
                'capstone_project_id' => (int) $validated['capstone_project_id'],
                'stage' => $validated['stage'],
            ],
            [
                'scheduled_date' => $validated['scheduled_date'],
                'start_time' => trim($validated['start_time']),
                'end_time' => filled($validated['end_time'] ?? null) ? trim($validated['end_time']) : null,
                'mode' => $validated['mode'],
                'location' => filled($validated['location'] ?? null) ? trim($validated['location']) : null,
                'examiner_capstone_id' => $validated['examiner_capstone_id'] ?? null,
                'examiner_apsi_id' => $validated['examiner_apsi_id'] ?? null,
                'examiner_workshop_id' => $validated['examiner_workshop_id'] ?? null,
                'status' => $validated['status'],
                'minutes_notes' => filled($validated['minutes_notes'] ?? null) ? trim($validated['minutes_notes']) : null,
                'created_by' => $user->id,
            ]
        );

        $project = $presentation->project;
        if ($project && ($presentation->stage === CapstoneEvaluation::STAGE_UAS || ! $project->presentation_date)) {
            $project->update(['presentation_date' => $presentation->scheduled_date]);
        }

        $stageLabel = strtoupper($presentation->stage);

        return redirect()
            ->route('capstone.presentations.index', ['stage' => $request->input('redirect_stage', 'all')])
            ->with('success', "Jadwal presentasi {$stageLabel} untuk {$project->team_name} berhasil disimpan.");
    }

    public function destroy(CapstonePresentation $presentation)
    {
        $user = $this->ensureModuleAccess();
        if (! $this->canManage($user)) {
            abort(403, 'Hanya Dosen Capstone terplot atau Kaprodi/Admin yang dapat menghapus jadwal presentasi.');
        }

        $team = $presentation->project?->team_name ?? 'kelompok';
        $stageLabel = strtoupper($presentation->stage);
        $presentation->delete();

        return redirect()->route('capstone.presentations.index')
            ->with('success', "Jadwal presentasi {$stageLabel} untuk {$team} berhasil dihapus.");
    }

    public function beritaAcaraPdf(CapstonePresentation $presentation)
    {
        $user = $this->ensureModuleAccess();
        $presentation->load([
            'project.academicPeriod:id,name',
            'project.members.student:id,name,identifier',
            'examinerCapstone:id,name,identifier',
            'examinerApsi:id,name,identifier',
            'examinerWorkshop:id,name,identifier',
        ]);

        $project = $presentation->project;
        if (! $this->canManage($user)) {
            $isMember = $project && $project->members->contains('student_id', $user->id);
            if (! $isMember) {
                abort(403, 'Anda tidak memiliki akses ke Berita Acara presentasi ini.');
            }
        }

        $evaluations = CapstoneEvaluation::query()
            ->where('capstone_project_id', $presentation->capstone_project_id)
            ->where('stage', $presentation->stage)
            ->get()
            ->groupBy('capstone_member_id');

        $stageScoresByMember = [];
        foreach ($project->members as $member) {
            $mEvals = $evaluations->get($member->id, collect());
            $stageScoresByMember[$member->id] = [
                CapstoneEvaluation::COURSE_CAPSTONE => $mEvals->firstWhere('course_key', CapstoneEvaluation::COURSE_CAPSTONE),
                CapstoneEvaluation::COURSE_APSI => $mEvals->firstWhere('course_key', CapstoneEvaluation::COURSE_APSI),
                CapstoneEvaluation::COURSE_WORKSHOP => $mEvals->firstWhere('course_key', CapstoneEvaluation::COURSE_WORKSHOP),
            ];
        }

        $pdf = Pdf::loadView('capstone.presentation_berita_acara_pdf', [
            'presentation' => $presentation,
            'project' => $project,
            'courses' => CapstoneEvaluation::COURSES,
            'stageScoresByMember' => $stageScoresByMember,
            'generatedAt' => now(),
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', false);

        $slug = \Illuminate\Support\Str::slug($project->team_name ?: 'capstone-' . $project->id);
        $filename = "berita-acara-{$presentation->stage}-{$slug}.pdf";

        return $pdf->download($filename);
    }
}
