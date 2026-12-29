<?php

namespace Database\Seeders;

use App\Models\AcademicPeriod;
use App\Models\CapstoneRoleInterest;
use App\Models\CapstoneStudentPlot;
use App\Models\StudentAcademicSnapshot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CapstoneDummyDataSeeder extends Seeder
{
    public function run(): void
    {
        $period = AcademicPeriod::activeFor('capstone')
            ?? AcademicPeriod::where('code', '20262')->first()
            ?? AcademicPeriod::active()
            ?? AcademicPeriod::orderByDesc('start_date')->orderByDesc('id')->first();

        if (! $period) {
            return;
        }

        $candidates = User::query()
            ->where('role', 'mahasiswa')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->where('entry_year', 2024)
                    ->orWhere('identifier', 'like', 'D1A24%');
            })
            ->orderBy('identifier')
            ->orderBy('name')
            ->get();

        if ($candidates->isEmpty()) {
            return;
        }

        // Strict active status filter: exclude non-active PDDIKTI status & latest AKM snapshot status
        $latestAkmByStudent = StudentAcademicSnapshot::with('academicPeriod:id,code')
            ->whereIn('student_id', $candidates->pluck('id')->all())
            ->whereNotNull('akm_status')
            ->where('akm_status', '!=', '')
            ->get()
            ->groupBy('student_id')
            ->map(fn ($snaps) => $snaps->sortByDesc(fn ($s) => $s->academicPeriod?->code ?? '')->first()?->akm_status);

        $activeStudents = $candidates->filter(function (User $student) use ($latestAkmByStudent) {
            $pddikti = strtoupper(trim((string) ($student->pddikti_status ?? '')));
            if ($pddikti !== '' && ! in_array($pddikti, ['A', 'AKTIF'], true)) {
                return false;
            }

            $akm = strtoupper(trim((string) ($latestAkmByStudent->get($student->id) ?? '')));
            if ($akm !== '' && ! in_array($akm, ['A', 'AKTIF'], true)) {
                return false;
            }

            return true;
        })->values();

        if ($activeStudents->isEmpty()) {
            return;
        }

        $assignerId = User::whereIn('role', ['kaprodi', 'admin'])
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN role = 'kaprodi' THEN 0 ELSE 1 END")
            ->value('id');

        $coreSlots = CapstoneStudentPlot::CORE_SLOTS; // [project_manager, analyst, programmer, uiux]
        $experienceLabels = [
            CapstoneRoleInterest::ROLE_PROJECT_MANAGER => 'Pernah memimpin proyek mata kuliah / organisasi',
            CapstoneRoleInterest::ROLE_ANALYST => 'Pernah menyusun analisis kebutuhan & UML/ERD',
            CapstoneRoleInterest::ROLE_PROGRAMMER => 'Pernah membangun aplikasi web Laravel/React',
            CapstoneRoleInterest::ROLE_UIUX => 'Pernah mendesain wireframe & prototype di Figma',
        ];

        $total = $activeStudents->count();
        $groupCount = max(1, (int) floor($total / 4));
        $now = now();

        DB::transaction(function () use (
            $activeStudents,
            $period,
            $assignerId,
            $coreSlots,
            $experienceLabels,
            $groupCount,
            $now
        ) {
            foreach ($activeStudents as $index => $student) {
                $preferredRole = $coreSlots[$index % 4];
                $hasExperience = ($index % 2 === 0);

                // Realistic skill scores: 4-5 for preferred role, 2-4 for secondary roles
                $primaryScore = ($index % 3 === 0) ? 5 : 4;
                $skills = [
                    'skill_project_manager' => 2 + (($index + 1) % 3),
                    'skill_analyst' => 2 + (($index + 2) % 3),
                    'skill_coding' => 2 + ($index % 3),
                    'skill_uiux' => 2 + (($index + 1) % 3),
                ];
                $primarySkillColumn = match ($preferredRole) {
                    CapstoneRoleInterest::ROLE_PROJECT_MANAGER => 'skill_project_manager',
                    CapstoneRoleInterest::ROLE_ANALYST => 'skill_analyst',
                    CapstoneRoleInterest::ROLE_PROGRAMMER => 'skill_coding',
                    default => 'skill_uiux',
                };
                $skills[$primarySkillColumn] = $primaryScore;

                CapstoneRoleInterest::updateOrCreate(
                    [
                        'academic_period_id' => $period->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'full_name' => $student->name,
                        'npm' => $student->identifier ?: ('D1A24' . str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT)),
                        'email' => $student->email ?: ('mhs' . $student->id . '@example.com'),
                        'whatsapp' => $student->phone_number ?: ('0812' . str_pad((string) (34000000 + $student->id), 8, '0', STR_PAD_LEFT)),
                        'preferred_role' => $preferredRole,
                        'skill_coding' => $skills['skill_coding'],
                        'skill_project_manager' => $skills['skill_project_manager'],
                        'skill_analyst' => $skills['skill_analyst'],
                        'skill_uiux' => $skills['skill_uiux'],
                        'has_it_experience' => $hasExperience,
                        'experience_role' => $hasExperience ? ($experienceLabels[$preferredRole] ?? null) : null,
                        'submitted_at' => $now,
                        'is_unlocked' => false,
                    ]
                );

                // Plot into balanced groups: 4 core slots per group, remainder -> SLOT_ADDITIONAL (1 per group)
                if ($index < ($groupCount * 4)) {
                    $groupNumber = intdiv($index, 4) + 1;
                    $roleSlot = $preferredRole;
                } else {
                    $remainderIndex = $index - ($groupCount * 4);
                    $groupNumber = ($remainderIndex % $groupCount) + 1;
                    $roleSlot = CapstoneStudentPlot::SLOT_ADDITIONAL;
                }

                CapstoneStudentPlot::updateOrCreate(
                    [
                        'academic_period_id' => $period->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'group_number' => $groupNumber,
                        'role_slot' => $roleSlot,
                        'assigned_by' => $assignerId,
                        'notes' => 'Plot dummy angkatan 2024 (D1A24)',
                    ]
                );
            }
        });
    }
}
