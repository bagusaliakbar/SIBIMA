<?php

namespace Database\Seeders;

use App\Models\AcademicPeriod;
use App\Models\CapstoneRoleInterest;
use App\Models\CapstoneStudentPlot;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class CapstoneSampleSeeder extends Seeder
{
    public function run(): void
    {
        $period = AcademicPeriod::active()
            ?? AcademicPeriod::orderByDesc('start_date')->orderByDesc('id')->first();

        $assigner = User::query()
            ->whereIn('role', ['kaprodi', 'admin'])
            ->orderByRaw("CASE WHEN role = 'kaprodi' THEN 0 ELSE 1 END")
            ->first();

        $periodId = $period?->id;
        $targetPoolSize = 50;

        $sampleNames = [
            'Aries Septi Hamdani',
            'Oswaldo Christianto Gunawan',
            'Achmad Murtadho',
            'Edward Dwi Santoso',
            'Muhammad Agung Arizal Hakim',
            'Agus Cakra Dinata',
            'Nasywaa Nabiilah Nuuraini',
            'Fahri Fauzan Sayabani',
            'Haniyatun Hamidah',
            'Ilham Muadz Fakhrizi',
            'Arya Muhammad Ihsan',
            'Ridwan Kurniawan',
            'Difka Rifatul Karim',
            'Aldo Fauzan',
            'Yoga Ferdiansyah',
            'M Daffa Assdqi Zein',
            'Fauzan Fachrul Rozy',
            'Rangga Sandi Saputra',
            'Abdul Fatah Ismail',
            'Dimas Aditya',
            'Rival Kalimut',
            'Muhamad Iqbal',
            'Syaifullah',
            'Rivan Bagja',
            'Rizky Pratama Putra',
            'Siti Nurhaliza Rahma',
            'Bagas Dwi Kurnia',
            'Nabila Putri Azzahra',
            'Fajar Nugroho',
            'Tia Amelia Kusuma',
            'Hendra Wijaya',
            'Citra Dewi Lestari',
            'Rendi Saputra',
            'Intan Permata Sari',
            'Gilang Ramadhan',
            'Dina Mariana',
            'Wahyu Hidayat',
            'Larasati Wulandari',
            'Andika Pratama',
            'Melani Puspita',
            'Reza Maulana',
            'Kartika Sari Dewi',
            'Budi Santoso',
            'Anisa Rahmawati',
            'Fikri Alamsyah',
            'Putri Maharani',
            'Galih Setiawan',
            'Syifa Azzahra',
            'Teguh Kurniawan',
            'Yulianti Pratiwi',
        ];

        $experienceRoles = [
            'Backend Developer sistem informasi akademik kampus',
            'Frontend Developer website UKM menggunakan Laravel & Tailwind',
            'Project Manager pada proyek praktikum Rekayasa Perangkat Lunak',
            'System Analyst aplikasi pengelolaan inventaris laboratorium',
            'UI/UX Designer aplikasi mobile layanan desa',
            'Fullstack Developer proyek sistem kasir UMKM lokal',
            'Business Analyst pada studi kasus digitalisasi koperasi',
            'Figma Designer untuk kompetisi hackathon tingkat fakultas',
        ];

        // Gather existing active eligible Capstone students first
        $eligibleStudents = User::query()
            ->where('role', 'mahasiswa')
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->filter(fn (User $u) => $u->isCapstoneSemesterEligible($period))
            ->values();

        $pool = $eligibleStudents->take($targetPoolSize)->values();

        // Pad with synthetic dev students if fewer than 50 eligible accounts exist
        $existingCount = $pool->count();
        for ($i = $existingCount; $i < $targetPoolSize; $i++) {
            $num = str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);
            $npm = "D1A249{$num}";
            $suffix = str_pad((string) (1000 + $i), 4, '0', STR_PAD_LEFT);
            $email = "capstone.dev{$num}@example.test";
            $name = $sampleNames[$i] ?? "Mahasiswa Capstone {$num}";

            $student = User::firstOrCreate(
                ['identifier' => $npm],
                [
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make('password'),
                    'role' => 'mahasiswa',
                    'entry_year' => 2024,
                    'study_program' => 'S1 Sistem Informasi',
                    'phone_number' => "08123456{$suffix}",
                    'is_active' => true,
                ]
            );

            $pool->push($student);
        }

        // Balanced role distribution: 11 PM, 11 Analyst, 16 Programmer, 12 UI/UX = 50
        $roleDistribution = array_merge(
            array_fill(0, 11, CapstoneRoleInterest::ROLE_PROJECT_MANAGER),
            array_fill(0, 11, CapstoneRoleInterest::ROLE_ANALYST),
            array_fill(0, 16, CapstoneRoleInterest::ROLE_PROGRAMMER),
            array_fill(0, 12, CapstoneRoleInterest::ROLE_UIUX),
        );

        $roleBuckets = [
            CapstoneRoleInterest::ROLE_PROJECT_MANAGER => [],
            CapstoneRoleInterest::ROLE_ANALYST => [],
            CapstoneRoleInterest::ROLE_PROGRAMMER => [],
            CapstoneRoleInterest::ROLE_UIUX => [],
        ];

        $interestCount = 0;
        $plottedCount = 0;

        DB::transaction(function () use (
            $pool,
            $periodId,
            $assigner,
            $roleDistribution,
            $experienceRoles,
            &$roleBuckets,
            &$interestCount,
            &$plottedCount
        ) {
            foreach ($pool as $idx => $student) {
                $preferredRole = $roleDistribution[$idx];
                $hasExp = ($idx % 100) < 55;
                $suffix = str_pad((string) (1000 + $idx), 4, '0', STR_PAD_LEFT);
                $whatsapp = $student->phone_number ?: "08123456{$suffix}";

                $skills = [
                    'skill_coding' => $preferredRole === CapstoneRoleInterest::ROLE_PROGRAMMER ? ($idx % 2 === 0 ? 5 : 4) : (2 + ($idx % 3)),
                    'skill_project_manager' => $preferredRole === CapstoneRoleInterest::ROLE_PROJECT_MANAGER ? ($idx % 2 === 0 ? 5 : 4) : (2 + (($idx + 1) % 3)),
                    'skill_analyst' => $preferredRole === CapstoneRoleInterest::ROLE_ANALYST ? ($idx % 2 === 0 ? 5 : 4) : (2 + (($idx + 2) % 3)),
                    'skill_uiux' => $preferredRole === CapstoneRoleInterest::ROLE_UIUX ? ($idx % 2 === 0 ? 5 : 4) : (2 + ($idx % 3)),
                ];

                CapstoneRoleInterest::updateOrCreate(
                    [
                        'academic_period_id' => $periodId,
                        'student_id' => $student->id,
                    ],
                    [
                        'full_name' => $student->name,
                        'npm' => $student->identifier ?: ('D1A249' . str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT)),
                        'email' => $student->email,
                        'whatsapp' => $whatsapp,
                        'preferred_role' => $preferredRole,
                        'skill_coding' => $skills['skill_coding'],
                        'skill_project_manager' => $skills['skill_project_manager'],
                        'skill_analyst' => $skills['skill_analyst'],
                        'skill_uiux' => $skills['skill_uiux'],
                        'has_it_experience' => $hasExp,
                        'experience_role' => $hasExp ? $experienceRoles[$idx % count($experienceRoles)] : null,
                        'submitted_at' => now()->subDays($idx % 7)->subMinutes(($idx * 17) % 60),
                    ]
                );

                $roleBuckets[$preferredRole][] = $student;
                $interestCount++;
            }

            // Clear existing plots for this period so re-running stays idempotent
            CapstoneStudentPlot::query()
                ->when(
                    $periodId !== null,
                    fn ($q) => $q->where('academic_period_id', $periodId),
                    fn ($q) => $q->whereNull('academic_period_id')
                )
                ->delete();

            $pm = $roleBuckets[CapstoneRoleInterest::ROLE_PROJECT_MANAGER];      // 11
            $analyst = $roleBuckets[CapstoneRoleInterest::ROLE_ANALYST];          // 11
            $prog = $roleBuckets[CapstoneRoleInterest::ROLE_PROGRAMMER];          // 16
            $uiux = $roleBuckets[CapstoneRoleInterest::ROLE_UIUX];                // 12

            $plot = function (int $groupNumber, string $roleSlot, User $student) use ($periodId, $assigner, &$plottedCount) {
                CapstoneStudentPlot::create([
                    'academic_period_id' => $periodId,
                    'group_number' => $groupNumber,
                    'role_slot' => $roleSlot,
                    'student_id' => $student->id,
                    'assigned_by' => $assigner?->id,
                    'notes' => 'Sample dev seeder',
                ]);
                $plottedCount++;
            };

            // Groups 1..9: exact preference match across all 4 core slots
            for ($g = 1; $g <= 9; $g++) {
                $i = $g - 1;
                $plot($g, CapstoneStudentPlot::SLOT_PROJECT_MANAGER, $pm[$i]);
                $plot($g, CapstoneStudentPlot::SLOT_ANALYST, $analyst[$i]);
                $plot($g, CapstoneStudentPlot::SLOT_PROGRAMMER, $prog[$i]);
                $plot($g, CapstoneStudentPlot::SLOT_UIUX, $uiux[$i]);
            }

            // Group 10: 1 exact match (Programmer) + 3 intentional cross-role ("Lintas Minat")
            $plot(10, CapstoneStudentPlot::SLOT_PROJECT_MANAGER, $prog[12]);
            $plot(10, CapstoneStudentPlot::SLOT_ANALYST, $uiux[10]);
            $plot(10, CapstoneStudentPlot::SLOT_PROGRAMMER, $prog[9]);
            $plot(10, CapstoneStudentPlot::SLOT_UIUX, $analyst[9]);

            // Optional 5th ("Anggota Tambahan") for 6 groups: 1, 3, 4, 5, 7, 9
            $additionalAssignments = [
                1 => $prog[10],
                3 => $prog[11],
                4 => $prog[13],
                5 => $uiux[9],
                7 => $pm[9],
                9 => $analyst[10],
            ];
            foreach ($additionalAssignments as $g => $student) {
                $plot($g, CapstoneStudentPlot::SLOT_ADDITIONAL, $student);
            }
        });

        $unplottedCount = $interestCount - $plottedCount;
        $periodName = $period?->name ?? 'Tanpa Periode';

        $this->command?->info("CapstoneSampleSeeder selesai untuk periode: {$periodName}");
        $this->command?->info("- Total Minat Peran di-seed : {$interestCount}");
        $this->command?->info("- Total Kelompok contoh     : 10");
        $this->command?->info("- Mahasiswa Terplot         : {$plottedCount} (4 inti x 10 kelompok + 6 anggota tambahan)");
        $this->command?->info("- Responden Belum Diplot    : {$unplottedCount}");
    }
}
