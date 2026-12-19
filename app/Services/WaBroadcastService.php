<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use App\Models\Thesis;
use App\Models\MentoringSession;
use App\Models\SeminarApplication;
use App\Models\SeminarScheduleDetail;
use App\Models\ThesisDefenseApplication;
use App\Models\ThesisDefenseScheduleDetail;
use App\Models\Wave;
use App\Models\WaBroadcast;
use App\Models\WaBroadcastLog;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class WaBroadcastService
{
    protected $whatsAppService;

    public function __construct(WhatsAppService $whatsAppService)
    {
        $this->whatsAppService = $whatsAppService;
    }

    /**
     * Get target recipients according to filter criteria.
     *
     * @param string $targetType
     * @param array $filters
     * @return Collection
     */
    public function getTargetRecipients(string $targetType, array $filters = []): Collection
    {
        return match ($targetType) {
            'mahasiswa_belum_seminar' => $this->getMahasiswaBelumSeminar($filters),
            'mahasiswa_bimbingan_pasif' => $this->getMahasiswaBimbinganPasif($filters),
            'mahasiswa_kritis' => $this->getMahasiswaKritis($filters),
            'mahasiswa_belum_sidang' => $this->getMahasiswaBelumSidang($filters),
            'mahasiswa_belum_skripsi' => $this->getMahasiswaBelumSkripsi($filters),
            'dosen_pembimbing_aktif' => $this->getDosenPembimbingAktif($filters),
            'dosen_belum_selesai_bimbingan' => $this->getDosenBelumSelesaiBimbingan($filters),
            'dosen_penguji_gelombang' => $this->getDosenPengujiGelombang($filters),
            'dosen_penguji_belum_revisi' => $this->getDosenPengujiBelumRevisi($filters),
            'mahasiswa_belum_balas_revisi' => $this->getMahasiswaBelumBalasRevisi($filters),
            'all_mahasiswa_aktif' => $this->getAllMahasiswaAktif($filters),
            'custom' => $this->getCustomRecipients($filters),
            default => collect(),
        };
    }

    /**
     * Mahasiswa bimbingan skripsi aktif yang belum mendaftar atau belum lulus seminar proposal.
     */
    protected function getMahasiswaBelumSeminar(array $filters): Collection
    {
        $query = Thesis::with(['student', 'pembimbing1', 'pembimbing2'])
            ->where('status', 'active');

        if (!empty($filters['cohort']) && $filters['cohort'] !== 'all') {
            $query->whereHas('student', function ($q) use ($filters) {
                $q->where('entry_year', $filters['cohort']);
            });
        }

        // Belum memiliki pengajuan seminar yang approved
        $theses = $query->whereDoesntHave('seminarApplications', function ($q) {
            $q->where('status', 'approved');
        })->get();

        return $theses->map(function ($thesis) {
            $student = $thesis->student;
            if (!$student) return null;

            return [
                'user_id' => $student->id,
                'name' => $student->name,
                'identifier' => $student->identifier ?? '-',
                'phone' => $student->phone_number,
                'role' => 'mahasiswa',
                'cohort' => $student->entry_year ?? '-',
                'status_info' => 'Belum Seminar Proposal',
                'context' => [
                    'nama' => $student->name,
                    'npm' => $student->identifier ?? '-',
                    'angkatan' => $student->entry_year ?? '-',
                    'judul' => $thesis->final_title ?: $thesis->title,
                    'pembimbing_1' => $thesis->pembimbing1->name ?? '-',
                    'pembimbing_2' => $thesis->pembimbing2->name ?? '-',
                    'link_seminar' => route('seminar-applications.index'),
                    'link_login' => url('/login'),
                ],
            ];
        })->filter()->values();
    }

    /**
     * Mahasiswa bimbingan skripsi aktif tapi belum pernah bimbingan > X hari.
     */
    protected function getMahasiswaBimbinganPasif(array $filters): Collection
    {
        $days = (int) ($filters['days'] ?? 30);
        $thresholdDate = now()->subDays($days);

        $query = Thesis::with(['student', 'pembimbing1', 'pembimbing2', 'mentoringSessions'])
            ->where('status', 'active');

        if (!empty($filters['cohort']) && $filters['cohort'] !== 'all') {
            $query->whereHas('student', function ($q) use ($filters) {
                $q->where('entry_year', $filters['cohort']);
            });
        }

        $theses = $query->get()->filter(function ($thesis) use ($thresholdDate) {
            $lastSession = $thesis->mentoringSessions
                ->whereIn('status', ['approved', 'completed'])
                ->sortByDesc('scheduled_at')
                ->first();

            if (!$lastSession || !$lastSession->scheduled_at) {
                return true; // Belum pernah bimbingan sama sekali
            }

            return Carbon::parse($lastSession->scheduled_at)->lt($thresholdDate);
        });

        return $theses->map(function ($thesis) {
            $student = $thesis->student;
            if (!$student) return null;

            $lastSession = $thesis->mentoringSessions
                ->whereIn('status', ['approved', 'completed'])
                ->sortByDesc('scheduled_at')
                ->first();

            $lastDate = ($lastSession && $lastSession->scheduled_at) ? Carbon::parse($lastSession->scheduled_at) : null;
            $inactiveDays = $lastDate ? (int) $lastDate->diffInDays(now()) : 999;
            $lastDateFormatted = $lastDate ? $lastDate->locale('id')->translatedFormat('d F Y') : 'Belum pernah bimbingan';

            return [
                'user_id' => $student->id,
                'name' => $student->name,
                'identifier' => $student->identifier ?? '-',
                'phone' => $student->phone_number,
                'role' => 'mahasiswa',
                'cohort' => $student->entry_year ?? '-',
                'status_info' => $lastDate ? "Mangkir {$inactiveDays} hari (terakhir: {$lastDateFormatted})" : "Belum pernah bimbingan",
                'context' => [
                    'nama' => $student->name,
                    'npm' => $student->identifier ?? '-',
                    'angkatan' => $student->entry_year ?? '-',
                    'judul' => $thesis->final_title ?: $thesis->title,
                    'pembimbing_1' => $thesis->pembimbing1->name ?? '-',
                    'pembimbing_2' => $thesis->pembimbing2->name ?? '-',
                    'hari_tanpa_bimbingan' => $inactiveDays >= 999 ? '> 90 hari' : "{$inactiveDays} hari",
                    'terakhir_bimbingan' => $lastDateFormatted,
                    'link_bimbingan' => route('mentoring-sessions.index'),
                    'link_login' => url('/login'),
                ],
            ];
        })->filter()->values();
    }

    /**
     * Mahasiswa semester kritis (semester 13-14+).
     */
    protected function getMahasiswaKritis(array $filters): Collection
    {
        $students = User::where('role', 'mahasiswa')
            ->whereNotNull('entry_year')
            ->get()
            ->filter(function ($user) {
                return $user->is_critical_semester;
            });

        return $students->map(function ($student) {
            $activeThesis = Thesis::with(['pembimbing1', 'pembimbing2'])
                ->where('student_id', $student->id)
                ->whereIn('status', ['active', 'pending'])
                ->latest()
                ->first();

            return [
                'user_id' => $student->id,
                'name' => $student->name,
                'identifier' => $student->identifier ?? '-',
                'phone' => $student->phone_number,
                'role' => 'mahasiswa',
                'cohort' => $student->entry_year ?? '-',
                'status_info' => "Semester {$student->current_semester} (Kritis DO)",
                'context' => [
                    'nama' => $student->name,
                    'npm' => $student->identifier ?? '-',
                    'angkatan' => $student->entry_year ?? '-',
                    'semester' => (string) $student->current_semester,
                    'judul' => $activeThesis ? ($activeThesis->final_title ?: $activeThesis->title) : 'Belum Memiliki Judul',
                    'pembimbing_1' => $activeThesis->pembimbing1->name ?? '-',
                    'pembimbing_2' => $activeThesis->pembimbing2->name ?? '-',
                    'link_login' => url('/login'),
                ],
            ];
        })->values();
    }

    /**
     * Mahasiswa yang telah menyelesaikan seminar proposal namun belum mendaftar sidang skripsi.
     */
    protected function getMahasiswaBelumSidang(array $filters): Collection
    {
        $query = Thesis::with(['student', 'pembimbing1', 'pembimbing2'])
            ->where('status', 'active')
            ->whereHas('seminarApplications', function ($q) {
                $q->where('status', 'approved');
            })
            ->whereDoesntHave('defenseApplications', function ($q) {
                $q->where('status', 'approved');
            });

        if (!empty($filters['cohort']) && $filters['cohort'] !== 'all') {
            $query->whereHas('student', function ($q) use ($filters) {
                $q->where('entry_year', $filters['cohort']);
            });
        }

        return $query->get()->map(function ($thesis) {
            $student = $thesis->student;
            if (!$student) return null;

            return [
                'user_id' => $student->id,
                'name' => $student->name,
                'identifier' => $student->identifier ?? '-',
                'phone' => $student->phone_number,
                'role' => 'mahasiswa',
                'cohort' => $student->entry_year ?? '-',
                'status_info' => 'Lolos Seminar • Belum Mendaftar Sidang',
                'context' => [
                    'nama' => $student->name,
                    'npm' => $student->identifier ?? '-',
                    'angkatan' => $student->entry_year ?? '-',
                    'judul' => $thesis->final_title ?: $thesis->title,
                    'pembimbing_1' => $thesis->pembimbing1->name ?? '-',
                    'pembimbing_2' => $thesis->pembimbing2->name ?? '-',
                    'link_sidang' => route('thesis-defense-applications.index'),
                    'link_login' => url('/login'),
                ],
            ];
        })->filter()->values();
    }

    /**
     * Mahasiswa angkatan tertentu yang belum mengajukan skripsi sama sekali.
     */
    protected function getMahasiswaBelumSkripsi(array $filters): Collection
    {
        $query = User::where('role', 'mahasiswa')
            ->whereDoesntHave('thesis');

        if (!empty($filters['cohort']) && $filters['cohort'] !== 'all') {
            $query->where('entry_year', $filters['cohort']);
        }

        return $query->get()->map(function ($student) {
            return [
                'user_id' => $student->id,
                'name' => $student->name,
                'identifier' => $student->identifier ?? '-',
                'phone' => $student->phone_number,
                'role' => 'mahasiswa',
                'cohort' => $student->entry_year ?? '-',
                'status_info' => 'Belum Mengajukan Judul Skripsi',
                'context' => [
                    'nama' => $student->name,
                    'npm' => $student->identifier ?? '-',
                    'angkatan' => $student->entry_year ?? '-',
                    'link_pengajuan' => route('theses.create'),
                    'link_login' => url('/login'),
                ],
            ];
        });
    }

    /**
     * Seluruh dosen pembimbing yang memiliki mahasiswa bimbingan skripsi aktif.
     */
    protected function getDosenPembimbingAktif(array $filters): Collection
    {
        $dosenList = User::whereIn('role', ['dosen', 'kaprodi'])
            ->where(function ($q) {
                $q->whereHas('thesesAsP1', function ($t) {
                    $t->where('status', 'active');
                })->orWhereHas('thesesAsP2', function ($t) {
                    $t->where('status', 'active');
                });
            })
            ->withCount([
                'thesesAsP1' => function ($q) { $q->where('status', 'active'); },
                'thesesAsP2' => function ($q) { $q->where('status', 'active'); },
            ])
            ->get();

        return $dosenList->map(function ($dosen) {
            $totalActive = $dosen->theses_as_p1_count + $dosen->theses_as_p2_count;

            return [
                'user_id' => $dosen->id,
                'name' => $dosen->name,
                'identifier' => $dosen->identifier ?? '-',
                'phone' => $dosen->phone_number,
                'role' => 'dosen',
                'cohort' => '-',
                'status_info' => "Membimbing {$totalActive} Mahasiswa Aktif",
                'context' => [
                    'nama' => $dosen->name,
                    'nidn' => $dosen->identifier ?? '-',
                    'jumlah_bimbingan' => (string) $totalActive,
                    'link_dashboard' => url('/dashboard'),
                    'link_login' => url('/login'),
                ],
            ];
        });
    }

    /**
     * Dosen yang memiliki sesi bimbingan belum diselesaikan atau belum diinput catatan (Hanya tanggal yang sudah terlewat).
     */
    protected function getDosenBelumSelesaiBimbingan(array $filters): Collection
    {
        $scope = $filters['scope'] ?? 'overdue';

        $sessionsQuery = MentoringSession::with(['thesis.student', 'dosen'])
            ->whereNotIn('status', ['completed', 'rejected']);

        if ($scope === 'today') {
            $sessionsQuery->whereDate('scheduled_at', Carbon::today());
        } else {
            // Sesi terlewat HANYA sesi sebelum hari ini (< Carbon::today())
            // Sesi yang dijadwalkan hari ini BUKAN sesi yang lewat / terlewat
            $sessionsQuery->where('scheduled_at', '<', Carbon::today()->startOfDay());
        }

        if (!empty($filters['dosen_id'])) {
            $dosenId = $filters['dosen_id'];
            $sessionsQuery->where(function($q) use ($dosenId) {
                $q->where('dosen_id', $dosenId)
                  ->orWhereHas('thesis', fn($t) => $t->where('pembimbing1_id', $dosenId)->orWhere('pembimbing2_id', $dosenId));
            });
        }

        $sessions = $sessionsQuery->get();

        // Group by lecturer
        $dosenGroups = $sessions->groupBy(function($session) {
            return $session->dosen_id ?: ($session->thesis?->pembimbing1_id ?: null);
        })->filter(function($group, $dosenId) {
            return !empty($dosenId);
        });

        $dosenUsers = User::whereIn('id', $dosenGroups->keys())->get()->keyBy('id');

        return $dosenGroups->map(function($group, $dosenId) use ($dosenUsers) {
            $dosen = $dosenUsers->get($dosenId);
            if (!$dosen) return null;

            $totalCount = $group->count();
            $oldest = $group->sortBy('scheduled_at')->first();
            $oldestDate = $oldest ? $oldest->scheduled_at->locale('id')->translatedFormat('d M Y') : '-';

            $studentNames = $group->map(function($s) {
                return $s->thesis?->student?->name;
            })->filter()->unique()->take(4)->implode(', ');

            if ($group->map(fn($s) => $s->thesis?->student?->name)->filter()->unique()->count() > 4) {
                $studentNames .= ' dkk.';
            }

            $detailList = $group->take(4)->map(function($s) {
                $stName = $s->thesis?->student?->name ?? 'Mahasiswa';
                $tgl = $s->scheduled_at->locale('id')->translatedFormat('d M Y');
                return "• {$stName}: \"{$s->topic}\" ({$tgl})";
            })->implode("\n");

            if ($totalCount > 4) {
                $detailList .= "\n• ...dan " . ($totalCount - 4) . " sesi lainnya.";
            }

            return [
                'user_id' => $dosen->id,
                'name' => $dosen->name,
                'identifier' => $dosen->identifier ?? '-',
                'phone' => $dosen->phone_number,
                'role' => 'dosen',
                'cohort' => '-',
                'status_info' => "{$totalCount} Sesi Terlewat Belum Selesai",
                'context' => [
                    'nama' => $dosen->name,
                    'nidn' => $dosen->identifier ?? '-',
                    'jumlah_sesi' => (string) $totalCount,
                    'jumlah_lewat_jadwal' => (string) $totalCount,
                    'daftar_mahasiswa' => $detailList,
                    'mahasiswa_ringkas' => $studentNames,
                    'sesi_terlama' => $oldestDate,
                    'link_bimbingan' => route('mentoring-sessions.index'),
                    'link_dashboard' => url('/dashboard'),
                    'link_login' => url('/login'),
                ],
            ];
        })->filter()->values();
    }

    /**
     * Dosen penguji pada jadwal seminar/sidang di gelombang tertentu.
     */
    protected function getDosenPengujiGelombang(array $filters): Collection
    {
        $waveId = $filters['wave_id'] ?? null;
        $wave = $waveId ? Wave::find($waveId) : Wave::where('is_active', true)->first();
        $waveName = $wave ? $wave->name : 'Gelombang Aktif';

        $examinerIds = collect();

        // Ambil penguji dari seminar
        $seminarExaminers = SeminarScheduleDetail::whereHas('schedule', function ($q) use ($waveId) {
            if ($waveId) $q->where('wave_id', $waveId);
        })->get(['examiner1_id', 'examiner2_id']);

        foreach ($seminarExaminers as $detail) {
            if ($detail->examiner1_id) $examinerIds->push($detail->examiner1_id);
            if ($detail->examiner2_id) $examinerIds->push($detail->examiner2_id);
        }

        // Ambil penguji dari sidang
        $defenseExaminers = ThesisDefenseScheduleDetail::whereHas('schedule', function ($q) use ($waveId) {
            if ($waveId) $q->where('wave_id', $waveId);
        })->get(['examiner1_id', 'examiner2_id']);

        foreach ($defenseExaminers as $detail) {
            if ($detail->examiner1_id) $examinerIds->push($detail->examiner1_id);
            if ($detail->examiner2_id) $examinerIds->push($detail->examiner2_id);
        }

        $uniqueIds = $examinerIds->unique()->filter()->values();

        $dosenList = User::whereIn('id', $uniqueIds)->get();

        return $dosenList->map(function ($dosen) use ($waveName) {
            return [
                'user_id' => $dosen->id,
                'name' => $dosen->name,
                'identifier' => $dosen->identifier ?? '-',
                'phone' => $dosen->phone_number,
                'role' => 'dosen',
                'cohort' => '-',
                'status_info' => "Penguji Ujian ({$waveName})",
                'context' => [
                    'nama' => $dosen->name,
                    'nidn' => $dosen->identifier ?? '-',
                    'gelombang' => $waveName,
                    'link_dashboard' => url('/dashboard'),
                    'link_login' => url('/login'),
                ],
            ];
        });
    }

    /**
     * Dosen penguji seminar atau sidang yang belum menginputkan catatan/poin revisi kepada mahasiswa.
     */
    protected function getDosenPengujiBelumRevisi(array $filters): Collection
    {
        $examType = $filters['exam_type'] ?? 'all'; // 'all', 'seminar', 'defense'
        $scope = $filters['scope'] ?? 'yesterday'; // 'yesterday', 'past', 'today', 'all'
        $waveId = (!empty($filters['wave_id']) && $filters['wave_id'] !== 'all') ? $filters['wave_id'] : null;
        $dosenIdFilter = !empty($filters['dosen_id']) ? $filters['dosen_id'] : null;

        $pendingTasks = collect();

        // 1. Periksa Seminar Proposal jika examType 'all' atau 'seminar'
        if (in_array($examType, ['all', 'seminar'])) {
            $seminarQuery = SeminarScheduleDetail::with([
                'thesis.student',
                'schedule.wave',
                'examiner1',
                'examiner2',
                'revisions.messages',
            ])->whereHas('schedule', function ($q) use ($scope, $waveId) {
                if ($waveId) {
                    $q->where('wave_id', $waveId);
                }
                if ($scope === 'yesterday') {
                    $q->whereDate('date', Carbon::yesterday());
                } elseif ($scope === 'past') {
                    $q->whereDate('date', '<=', Carbon::today());
                } elseif ($scope === 'today') {
                    $q->whereDate('date', Carbon::today());
                }
            });

            $seminarDetails = $seminarQuery->get();

            foreach ($seminarDetails as $detail) {
                $scheduleDate = $detail->schedule?->date ? $detail->schedule->date->locale('id')->translatedFormat('d M Y') : '-';
                $student = $detail->thesis?->student;
                if (!$student) continue;

                // Penguji 1
                if ($detail->examiner1_id && (!$dosenIdFilter || $detail->examiner1_id == $dosenIdFilter)) {
                    $rev1 = $detail->revisions->where('examiner_id', $detail->examiner1_id)->first();
                    $hasRevision = false;
                    if ($rev1) {
                        $hasMessage = $rev1->messages->where('sender_id', $detail->examiner1_id)->isNotEmpty();
                        $hasNotes = !empty(trim($rev1->revision_notes ?? ''));
                        $isApproved = $rev1->status === 'approved';
                        $hasRevision = $hasMessage || $hasNotes || $isApproved;
                    }
                    if (!$hasRevision && $detail->examiner1) {
                        $pendingTasks->push([
                            'dosen_id' => $detail->examiner1_id,
                            'dosen' => $detail->examiner1,
                            'student_name' => $student->name,
                            'student_npm' => $student->identifier ?? '-',
                            'thesis_title' => $detail->thesis->final_title ?: $detail->thesis->title,
                            'exam_category' => 'Seminar Proposal',
                            'role_label' => 'Penguji 1',
                            'schedule_date' => $scheduleDate,
                            'detail_id' => $detail->id,
                        ]);
                    }
                }

                // Penguji 2
                if ($detail->examiner2_id && (!$dosenIdFilter || $detail->examiner2_id == $dosenIdFilter)) {
                    $rev2 = $detail->revisions->where('examiner_id', $detail->examiner2_id)->first();
                    $hasRevision = false;
                    if ($rev2) {
                        $hasMessage = $rev2->messages->where('sender_id', $detail->examiner2_id)->isNotEmpty();
                        $hasNotes = !empty(trim($rev2->revision_notes ?? ''));
                        $isApproved = $rev2->status === 'approved';
                        $hasRevision = $hasMessage || $hasNotes || $isApproved;
                    }
                    if (!$hasRevision && $detail->examiner2) {
                        $pendingTasks->push([
                            'dosen_id' => $detail->examiner2_id,
                            'dosen' => $detail->examiner2,
                            'student_name' => $student->name,
                            'student_npm' => $student->identifier ?? '-',
                            'thesis_title' => $detail->thesis->final_title ?: $detail->thesis->title,
                            'exam_category' => 'Seminar Proposal',
                            'role_label' => 'Penguji 2',
                            'schedule_date' => $scheduleDate,
                            'detail_id' => $detail->id,
                        ]);
                    }
                }
            }
        }

        // 2. Periksa Sidang Skripsi jika examType 'all' atau 'defense'
        if (in_array($examType, ['all', 'defense'])) {
            $defenseQuery = ThesisDefenseScheduleDetail::with([
                'thesis.student',
                'schedule.wave',
                'examiner1',
                'examiner2',
                'revisions.messages',
            ])->whereHas('schedule', function ($q) use ($scope, $waveId) {
                if ($waveId) {
                    $q->where('wave_id', $waveId);
                }
                if ($scope === 'yesterday') {
                    $q->whereDate('date', Carbon::yesterday());
                } elseif ($scope === 'past') {
                    $q->whereDate('date', '<=', Carbon::today());
                } elseif ($scope === 'today') {
                    $q->whereDate('date', Carbon::today());
                }
            });

            $defenseDetails = $defenseQuery->get();

            foreach ($defenseDetails as $detail) {
                $scheduleDate = $detail->schedule?->date ? $detail->schedule->date->locale('id')->translatedFormat('d M Y') : '-';
                $student = $detail->thesis?->student;
                if (!$student) continue;

                // Penguji 1
                if ($detail->examiner1_id && (!$dosenIdFilter || $detail->examiner1_id == $dosenIdFilter)) {
                    $rev1 = $detail->revisions->where('examiner_id', $detail->examiner1_id)->first();
                    $hasRevision = false;
                    if ($rev1) {
                        $hasMessage = $rev1->messages->where('sender_id', $detail->examiner1_id)->isNotEmpty();
                        $hasNotes = !empty(trim($rev1->revision_notes ?? ''));
                        $isApproved = $rev1->status === 'approved';
                        $hasRevision = $hasMessage || $hasNotes || $isApproved;
                    }
                    if (!$hasRevision && $detail->examiner1) {
                        $pendingTasks->push([
                            'dosen_id' => $detail->examiner1_id,
                            'dosen' => $detail->examiner1,
                            'student_name' => $student->name,
                            'student_npm' => $student->identifier ?? '-',
                            'thesis_title' => $detail->thesis->final_title ?: $detail->thesis->title,
                            'exam_category' => 'Sidang Skripsi',
                            'role_label' => 'Penguji 1',
                            'schedule_date' => $scheduleDate,
                            'detail_id' => $detail->id,
                        ]);
                    }
                }

                // Penguji 2
                if ($detail->examiner2_id && (!$dosenIdFilter || $detail->examiner2_id == $dosenIdFilter)) {
                    $rev2 = $detail->revisions->where('examiner_id', $detail->examiner2_id)->first();
                    $hasRevision = false;
                    if ($rev2) {
                        $hasMessage = $rev2->messages->where('sender_id', $detail->examiner2_id)->isNotEmpty();
                        $hasNotes = !empty(trim($rev2->revision_notes ?? ''));
                        $isApproved = $rev2->status === 'approved';
                        $hasRevision = $hasMessage || $hasNotes || $isApproved;
                    }
                    if (!$hasRevision && $detail->examiner2) {
                        $pendingTasks->push([
                            'dosen_id' => $detail->examiner2_id,
                            'dosen' => $detail->examiner2,
                            'student_name' => $student->name,
                            'student_npm' => $student->identifier ?? '-',
                            'thesis_title' => $detail->thesis->final_title ?: $detail->thesis->title,
                            'exam_category' => 'Sidang Skripsi',
                            'role_label' => 'Penguji 2',
                            'schedule_date' => $scheduleDate,
                            'detail_id' => $detail->id,
                        ]);
                    }
                }
            }
        }

        // Kelompokkan berdasarkan dosen
        $groupedByDosen = $pendingTasks->groupBy('dosen_id');

        return $groupedByDosen->map(function ($items, $dosenId) {
            $firstItem = $items->first();
            $dosen = $firstItem['dosen'] ?? User::find($dosenId);
            if (!$dosen) return null;

            $totalCount = $items->count();

            $detailList = $items->take(5)->map(function ($task, $idx) {
                return "• " . ($idx + 1) . ". {$task['student_name']} (NPM: {$task['student_npm']}) - {$task['exam_category']} ({$task['schedule_date']})";
            })->implode("\n");

            if ($totalCount > 5) {
                $detailList .= "\n• ...dan " . ($totalCount - 5) . " mahasiswa lainnya.";
            }

            $studentNames = $items->pluck('student_name')->unique()->take(3)->implode(', ');
            if ($items->pluck('student_name')->unique()->count() > 3) {
                $studentNames .= ' dkk.';
            }

            $categories = $items->pluck('exam_category')->unique()->implode(' & ');

            return [
                'user_id' => $dosen->id,
                'name' => $dosen->name,
                'identifier' => $dosen->identifier ?? '-',
                'phone' => $dosen->phone_number,
                'role' => 'dosen',
                'cohort' => '-',
                'status_info' => "{$totalCount} Mahasiswa Belum Diberi Catatan Revisi",
                'context' => [
                    'nama' => $dosen->name,
                    'nidn' => $dosen->identifier ?? '-',
                    'jumlah_mahasiswa' => (string) $totalCount,
                    'daftar_mahasiswa' => $detailList,
                    'mahasiswa_ringkas' => $studentNames,
                    'kategori_ujian' => $categories,
                    'link_tugas' => url('/dashboard'),
                    'link_seminar' => route('seminar-examiner.index'),
                    'link_sidang' => route('defense-examiner.index'),
                    'link_dashboard' => url('/dashboard'),
                    'link_login' => url('/login'),
                ],
            ];
        })->filter()->values();
    }

    /**
     * Mahasiswa yang telah menerima catatan revisi dari dosen penguji (Seminar / Sidang)
     * namun belum mengirimkan balasan / unggahan perbaikan revisi.
     */
    protected function getMahasiswaBelumBalasRevisi(array $filters): Collection
    {
        $examType = $filters['exam_type'] ?? 'all'; // 'all', 'seminar', 'defense'
        $waveId = (!empty($filters['wave_id']) && $filters['wave_id'] !== 'all') ? $filters['wave_id'] : null;
        $cohort = !empty($filters['cohort']) ? $filters['cohort'] : 'all';
        $minDays = !empty($filters['days']) && is_numeric($filters['days']) ? (int) $filters['days'] : null;

        $pendingTasks = collect();

        // 1. Periksa Seminar Proposal
        if (in_array($examType, ['all', 'seminar'])) {
            $seminarQuery = SeminarScheduleDetail::with([
                'thesis.student',
                'schedule.wave',
                'examiner1',
                'examiner2',
                'revisions.messages',
            ]);

            if ($waveId) {
                $seminarQuery->where(function ($sq) use ($waveId) {
                    $sq->whereHas('schedule', function ($q) use ($waveId) {
                        $q->where('wave_id', $waveId);
                    })->orWhereHas('thesis.seminarApplications', function ($q) use ($waveId) {
                        $q->where('wave_id', $waveId);
                    });
                });
            }

            if ($cohort !== 'all') {
                $seminarQuery->whereHas('thesis.student', function ($q) use ($cohort) {
                    $q->where('entry_year', $cohort);
                });
            }

            $seminarDetails = $seminarQuery->get();

            foreach ($seminarDetails as $detail) {
                $student = $detail->thesis?->student;
                if (!$student) continue;

                $examiners = [
                    ['id' => $detail->examiner1_id, 'user' => $detail->examiner1, 'label' => 'Penguji 1'],
                    ['id' => $detail->examiner2_id, 'user' => $detail->examiner2, 'label' => 'Penguji 2'],
                ];

                foreach ($examiners as $ex) {
                    if (!$ex['id'] || !$ex['user']) continue;

                    $rev = $detail->revisions->where('examiner_id', $ex['id'])->first();
                    if (!$rev) continue;

                    // Apakah dosen penguji sudah memberikan catatan/file/pesan revisi?
                    $hasNotes = !empty(trim($rev->revision_notes ?? ''))
                        || !empty($rev->revision_file)
                        || $rev->messages->where('sender_id', $ex['id'])->isNotEmpty();

                    if (!$hasNotes) continue;

                    // Sudah disetujui penguji? Lewati
                    if ($rev->status === 'approved') continue;

                    // Mahasiswa sudah mengunggah perbaikan (resubmitted)?
                    if ($rev->status === 'resubmitted') {
                        // Jika pesan terakhir dalam percakapan adalah dari mahasiswa, mahasiswa sedang menunggu dosen
                        $lastMsg = $rev->messages->sortBy('created_at')->last();
                        if ($lastMsg && $lastMsg->sender_id === $student->id) {
                            continue;
                        }
                    }

                    // Tentukan tanggal catatan revisi dari penguji
                    $latestExaminerMsg = $rev->messages->where('sender_id', $ex['id'])->sortBy('created_at')->last();
                    $revisionDate = $latestExaminerMsg ? $latestExaminerMsg->created_at : ($rev->updated_at ?? $rev->created_at);

                    // Filter batas hari minimal jika diatur
                    if ($minDays !== null && $minDays > 0) {
                        if ($revisionDate && $revisionDate > Carbon::now()->subDays($minDays)) {
                            continue;
                        }
                    }

                    $pendingTasks->push([
                        'student_id' => $student->id,
                        'student' => $student,
                        'thesis_title' => $detail->thesis->final_title ?: $detail->thesis->title,
                        'exam_category' => 'Seminar Proposal',
                        'examiner_name' => $ex['user']->name,
                        'examiner_label' => $ex['label'],
                        'revision_date' => $revisionDate,
                        'wave_name' => $detail->schedule?->wave?->name ?? 'Gelombang Seminar',
                    ]);
                }
            }
        }

        // 2. Periksa Sidang Skripsi
        if (in_array($examType, ['all', 'defense'])) {
            $defenseQuery = ThesisDefenseScheduleDetail::with([
                'thesis.student',
                'schedule.wave',
                'examiner1',
                'examiner2',
                'revisions.messages',
            ]);

            if ($waveId) {
                $defenseQuery->where(function ($dq) use ($waveId) {
                    $dq->whereHas('schedule', function ($q) use ($waveId) {
                        $q->where('wave_id', $waveId);
                    })->orWhereHas('thesis.defenseApplications', function ($q) use ($waveId) {
                        $q->where('wave_id', $waveId);
                    });
                });
            }

            if ($cohort !== 'all') {
                $defenseQuery->whereHas('thesis.student', function ($q) use ($cohort) {
                    $q->where('entry_year', $cohort);
                });
            }

            $defenseDetails = $defenseQuery->get();

            foreach ($defenseDetails as $detail) {
                $student = $detail->thesis?->student;
                if (!$student) continue;

                $examiners = [
                    ['id' => $detail->examiner1_id, 'user' => $detail->examiner1, 'label' => 'Penguji 1'],
                    ['id' => $detail->examiner2_id, 'user' => $detail->examiner2, 'label' => 'Penguji 2'],
                ];

                foreach ($examiners as $ex) {
                    if (!$ex['id'] || !$ex['user']) continue;

                    $rev = $detail->revisions->where('examiner_id', $ex['id'])->first();
                    if (!$rev) continue;

                    $hasNotes = !empty(trim($rev->revision_notes ?? ''))
                        || !empty($rev->revision_file)
                        || $rev->messages->where('sender_id', $ex['id'])->isNotEmpty();

                    if (!$hasNotes) continue;

                    if ($rev->status === 'approved') continue;

                    if ($rev->status === 'resubmitted') {
                        $lastMsg = $rev->messages->sortBy('created_at')->last();
                        if ($lastMsg && $lastMsg->sender_id === $student->id) {
                            continue;
                        }
                    }

                    $latestExaminerMsg = $rev->messages->where('sender_id', $ex['id'])->sortBy('created_at')->last();
                    $revisionDate = $latestExaminerMsg ? $latestExaminerMsg->created_at : ($rev->updated_at ?? $rev->created_at);

                    if ($minDays !== null && $minDays > 0) {
                        if ($revisionDate && $revisionDate > Carbon::now()->subDays($minDays)) {
                            continue;
                        }
                    }

                    $pendingTasks->push([
                        'student_id' => $student->id,
                        'student' => $student,
                        'thesis_title' => $detail->thesis->final_title ?: $detail->thesis->title,
                        'exam_category' => 'Sidang Skripsi',
                        'examiner_name' => $ex['user']->name,
                        'examiner_label' => $ex['label'],
                        'revision_date' => $revisionDate,
                        'wave_name' => $detail->schedule?->wave?->name ?? 'Gelombang Sidang',
                    ]);
                }
            }
        }

        // Kelompokkan per mahasiswa (1 mahasiswa hanya menerima 1 pesan WhatsApp ringkas)
        $groupedByStudent = $pendingTasks->groupBy('student_id');

        return $groupedByStudent->map(function ($items, $studentId) {
            $firstItem = $items->first();
            $student = $firstItem['student'] ?? User::find($studentId);
            if (!$student) return null;

            $totalCount = $items->count();

            // Format daftar penguji yang belum dibalas
            $detailList = $items->take(5)->map(function ($task, $idx) {
                $timeAgo = $task['revision_date'] ? Carbon::parse($task['revision_date'])->locale('id')->diffForHumans() : '-';
                return "• " . ($idx + 1) . ". {$task['examiner_name']} ({$task['examiner_label']} - {$task['exam_category']}) [Catatan: {$timeAgo}]";
            })->implode("\n");

            if ($totalCount > 5) {
                $detailList .= "\n• ...dan " . ($totalCount - 5) . " butir revisi penguji lainnya.";
            }

            $categories = $items->pluck('exam_category')->unique()->implode(' & ');
            $waves = $items->pluck('wave_name')->unique()->filter()->implode(', ') ?: 'Gelombang Ujian';

            // Hitung hari berlalu dari catatan tertua
            $oldestDate = $items->filter(fn($i) => !empty($i['revision_date']))->sortBy('revision_date')->first()['revision_date'] ?? null;
            $hariBerlalu = $oldestDate ? Carbon::parse($oldestDate)->locale('id')->diffForHumans() : 'beberapa hari yang lalu';

            // Tentukan link revisi yang paling relevan
            $hasSeminar = $items->contains('exam_category', 'Seminar Proposal');
            $hasDefense = $items->contains('exam_category', 'Sidang Skripsi');
            $linkRevisi = ($hasDefense && !$hasSeminar)
                ? route('student-defense-revisions.index')
                : route('student-seminar-revisions.index');

            return [
                'user_id' => $student->id,
                'name' => $student->name,
                'identifier' => $student->identifier ?? '-',
                'phone' => $student->phone_number,
                'role' => 'mahasiswa',
                'cohort' => $student->entry_year ?? '-',
                'status_info' => "Belum Balas Revisi ({$totalCount} Penguji)",
                'context' => [
                    'nama' => $student->name,
                    'npm' => $student->identifier ?? '-',
                    'angkatan' => $student->entry_year ?? '-',
                    'judul' => $firstItem['thesis_title'],
                    'kategori_ujian' => $categories,
                    'gelombang' => $waves,
                    'daftar_penguji' => $detailList,
                    'jumlah_penguji' => (string) $totalCount,
                    'hari_berlalu' => $hariBerlalu,
                    'link_revisi' => $linkRevisi,
                    'link_seminar' => route('student-seminar-revisions.index'),
                    'link_sidang' => route('student-defense-revisions.index'),
                    'link_dashboard' => url('/dashboard'),
                    'link_login' => url('/login'),
                ],
            ];
        })->filter()->values();
    }

    /**
     * Seluruh mahasiswa aktif.
     */
    protected function getAllMahasiswaAktif(array $filters): Collection
    {
        $query = User::where('role', 'mahasiswa')->where('is_active', true);

        if (!empty($filters['cohort']) && $filters['cohort'] !== 'all') {
            $query->where('entry_year', $filters['cohort']);
        }

        return $query->get()->map(function ($student) {
            return [
                'user_id' => $student->id,
                'name' => $student->name,
                'identifier' => $student->identifier ?? '-',
                'phone' => $student->phone_number,
                'role' => 'mahasiswa',
                'cohort' => $student->entry_year ?? '-',
                'status_info' => 'Mahasiswa Aktif',
                'context' => [
                    'nama' => $student->name,
                    'npm' => $student->identifier ?? '-',
                    'angkatan' => $student->entry_year ?? '-',
                    'link_dashboard' => url('/dashboard'),
                    'link_login' => url('/login'),
                ],
            ];
        });
    }

    /**
     * Daftar kontak pilihan khusus.
     */
    protected function getCustomRecipients(array $filters): Collection
    {
        $userIds = $filters['user_ids'] ?? [];
        if (empty($userIds)) return collect();

        $users = User::whereIn('id', $userIds)->get();

        return $users->map(function ($user) {
            return [
                'user_id' => $user->id,
                'name' => $user->name,
                'identifier' => $user->identifier ?? '-',
                'phone' => $user->phone_number,
                'role' => $user->role,
                'cohort' => $user->entry_year ?? '-',
                'status_info' => ucfirst($user->role),
                'context' => [
                    'nama' => $user->name,
                    'npm' => $user->identifier ?? '-',
                    'nidn' => $user->identifier ?? '-',
                    'angkatan' => $user->entry_year ?? '-',
                    'link_login' => url('/login'),
                ],
            ];
        });
    }

    /**
     * Render message with dynamic placeholder variables replaced.
     *
     * @param string $template
     * @param array $context
     * @return string
     */
    public function renderPersonalizedMessage(string $template, array $context): string
    {
        $msg = $template;

        // Common defaults
        if (!isset($context['link_login'])) {
            $context['link_login'] = url('/login');
        }

        foreach ($context as $key => $val) {
            if (is_scalar($val)) {
                $msg = str_replace('{' . $key . '}', (string) $val, $msg);
            }
        }

        return $msg;
    }

    /**
     * Send broadcast to target recipients and record logs.
     *
     * @param WaBroadcast $broadcast
     * @param array|null $selectedUserIds
     * @return array
     */
    public function executeBroadcast(WaBroadcast $broadcast, ?array $selectedUserIds = null): array
    {
        @set_time_limit(300);
        if (function_exists('ignore_user_abort')) {
            @ignore_user_abort(true);
        }

        $allTargets = $this->getTargetRecipients($broadcast->target_type, $broadcast->target_filter ?? []);

        // Filter if specific subset of user IDs was selected by user
        if (!empty($selectedUserIds)) {
            $targets = $allTargets->whereIn('user_id', $selectedUserIds);
        } else {
            $targets = $allTargets;
        }

        $total = $targets->count();
        $success = 0;
        $failed = 0;
        $delay = max(1, (int) $broadcast->delay_seconds);

        $broadcast->update([
            'status' => 'processing',
            'total_recipients' => $total,
            'successful_count' => 0,
            'failed_count' => 0,
        ]);

        try {
            foreach ($targets as $index => $item) {
                if (Setting::isWhatsAppCircuitTripped()) {
                    Log::warning('WaBroadcastService: Circuit breaker tripped; stopping remaining broadcast batch.');
                    break;
                }

                $renderedMsg = $this->renderPersonalizedMessage($broadcast->message_template, $item['context'] ?? []);
                $phone = $item['phone'] ?? null;

                $log = WaBroadcastLog::create([
                    'wa_broadcast_id' => $broadcast->id,
                    'recipient_id' => $item['user_id'] ?? null,
                    'recipient_name' => $item['name'] ?? 'Penerima',
                    'recipient_identifier' => $item['identifier'] ?? '-',
                    'recipient_phone' => $phone,
                    'message_content' => $renderedMsg,
                    'status' => 'pending',
                ]);

                if (empty($phone)) {
                    $log->update([
                        'status' => 'failed',
                        'error_message' => 'Nomor WhatsApp belum terdaftar di profil akun.',
                    ]);
                    $failed++;
                    $broadcast->increment('failed_count');
                    continue;
                }

                try {
                    // Gunakan smart queue staggering mode bulk (75-150 detik + cooling-off tiap 10 pesan)
                    $isSent = $this->whatsAppService->sendMessage($phone, $renderedMsg, null, true);

                    if ($isSent) {
                        $log->update([
                            'status' => 'sent',
                            'sent_at' => now(),
                        ]);
                        $success++;
                        $broadcast->increment('successful_count');
                    } else {
                        $log->update([
                            'status' => 'failed',
                            'error_message' => 'Gateway WhatsApp Fonnte gagal mengirim pesan (periksa kuota/koneksi).',
                        ]);
                        $failed++;
                        $broadcast->increment('failed_count');
                    }
                } catch (\Throwable $e) {
                    Log::error('Broadcast error for recipient ' . $item['name'] . ': ' . $e->getMessage());
                    $log->update([
                        'status' => 'failed',
                        'error_message' => $e->getMessage(),
                    ]);
                    $failed++;
                    $broadcast->increment('failed_count');
                }
            }
        } finally {
            $broadcast->update([
                'status' => 'completed',
                'successful_count' => $success,
                'failed_count' => $failed,
                'sent_at' => now(),
            ]);
        }

        return [
            'total' => $total,
            'successful' => $success,
            'failed' => $failed,
        ];
    }
}
