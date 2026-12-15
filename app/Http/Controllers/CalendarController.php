<?php

namespace App\Http\Controllers;

use App\Models\AcademicAdvisor;
use App\Models\AdvisingSchedule;
use App\Models\AdvisingSession;
use App\Models\MbkmMentoringSession;
use App\Models\MbkmSeminar;
use App\Models\MentoringSession;
use App\Models\SeminarScheduleDetail;
use App\Models\ThesisDefenseScheduleDetail;
use App\Models\Wave;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class CalendarController extends Controller
{
    public function index()
    {
        return view('calendar.index');
    }

    private function buildDateTimeRange(string $date, ?string $startTime, ?string $endTime = null): array
    {
        $cleanStart = $startTime ? trim($startTime) : '';
        if ($cleanStart !== '' && preg_match('/^\d{1,2}:\d{2}/', $cleanStart, $m)) {
            $start = Carbon::parse($date . ' ' . $m[0]);
            $cleanEnd = $endTime ? trim($endTime) : '';
            if ($cleanEnd !== '' && preg_match('/^\d{1,2}:\d{2}/', $cleanEnd, $em)) {
                $end = Carbon::parse($date . ' ' . $em[0]);
                if ($end->lte($start)) {
                    $end = $start->copy()->addHour();
                }
            } else {
                $end = $start->copy()->addHour();
            }

            return [false, $start->toIso8601String(), $end->toIso8601String()];
        }

        return [true, $date, Carbon::parse($date)->addDay()->toDateString()];
    }

    public function events(Request $request)
    {
        $validated = $request->validate([
            'start' => 'nullable|date',
            'end' => 'nullable|date',
            'module' => 'nullable|in:all,skripsi,perwalian,mbkm',
        ]);

        $startDate = ! empty($validated['start']) ? Carbon::parse($validated['start'])->toDateString() : now()->startOfMonth()->toDateString();
        $endDate = ! empty($validated['end']) ? Carbon::parse($validated['end'])->toDateString() : now()->endOfMonth()->toDateString();
        $module = $validated['module'] ?? 'all';
        $user = auth()->user();
        $role = $user?->role ?? 'mahasiswa';

        $events = [];

        // =====================================================
        // MODUL TUGAS AKHIR / SKRIPSI
        // =====================================================
        if (($module === 'all' || $module === 'skripsi') && $role !== 'mitra') {
            // 1. Waves (Deadlines)
            $waves = Wave::where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                    ->orWhereBetween('end_date', [$startDate, $endDate]);
            })->get();

            foreach ($waves as $wave) {
                $events[] = [
                    'id' => 'wave_' . $wave->id,
                    'title' => 'GELOMBANG: ' . strtoupper($wave->name),
                    'start' => $wave->start_date->toDateString(),
                    'end' => $wave->end_date->addDay()->toDateString(),
                    'backgroundColor' => '#fef3c7',
                    'textColor' => '#92400e',
                    'borderColor' => '#f59e0b',
                    'allDay' => true,
                    'extendedProps' => [
                        'module' => 'skripsi',
                        'type' => 'Gelombang',
                        'description' => $wave->description,
                    ],
                ];
            }

            // 2. Seminars
            $seminars = SeminarScheduleDetail::with(['schedule', 'thesis.student'])
                ->whereHas('schedule', function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('date', [$startDate, $endDate]);
                })
                ->get();

            foreach ($seminars as $seminar) {
                $date = $seminar->schedule->date->toDateString();
                $title = $seminar->thesis ? 'SEM: ' . $seminar->thesis->student->name : ($seminar->activity_name ?? 'Persiapan/Istirahat');
                $events[] = [
                    'id' => 'seminar_' . $seminar->id,
                    'title' => $title,
                    'start' => $date . 'T' . $seminar->start_time->format('H:i:s'),
                    'end' => $date . 'T' . $seminar->end_time->format('H:i:s'),
                    'backgroundColor' => '#ecfdf5',
                    'textColor' => '#065f46',
                    'borderColor' => '#10b981',
                    'extendedProps' => [
                        'module' => 'skripsi',
                        'type' => 'Seminar Proposal',
                        'location' => $seminar->schedule->location,
                        'student' => $seminar->thesis ? $seminar->thesis->student->name : null,
                        'npm' => $seminar->thesis ? $seminar->thesis->student->identifier : null,
                        'description' => ! $seminar->thesis ? ($seminar->activity_name ?? 'Persiapan/Istirahat') : null,
                        'url' => route('seminar-schedules.index'),
                    ],
                ];
            }

            // 3. Defenses
            $defenses = ThesisDefenseScheduleDetail::with(['schedule', 'thesis.student'])
                ->whereHas('schedule', function ($q) use ($startDate, $endDate) {
                    $q->whereBetween('date', [$startDate, $endDate]);
                })
                ->get();

            foreach ($defenses as $defense) {
                $date = $defense->schedule->date->toDateString();
                $title = $defense->thesis ? 'SID: ' . $defense->thesis->student->name : ($defense->activity_name ?? 'Persiapan/Istirahat');
                $events[] = [
                    'id' => 'defense_' . $defense->id,
                    'title' => $title,
                    'start' => $date . 'T' . $defense->start_time->format('H:i:s'),
                    'end' => $date . 'T' . $defense->end_time->format('H:i:s'),
                    'backgroundColor' => '#eff6ff',
                    'textColor' => '#1e40af',
                    'borderColor' => '#3b82f6',
                    'extendedProps' => [
                        'module' => 'skripsi',
                        'type' => 'Sidang Skripsi',
                        'location' => $defense->schedule->location,
                        'student' => $defense->thesis ? $defense->thesis->student->name : null,
                        'npm' => $defense->thesis ? $defense->thesis->student->identifier : null,
                        'description' => ! $defense->thesis ? ($defense->activity_name ?? 'Persiapan/Istirahat') : null,
                        'url' => route('thesis-defense-schedules.index'),
                    ],
                ];
            }

            // 4. Mentoring Sessions (Tugas Akhir)
            $mentoringSessions = MentoringSession::forUser($user)
                ->with(['thesis.student', 'dosen'])
                ->whereBetween('scheduled_at', [
                    Carbon::parse($startDate)->startOfDay(),
                    Carbon::parse($endDate)->endOfDay(),
                ])
                ->get();

            foreach ($mentoringSessions as $session) {
                $statusLabel = match ($session->status) {
                    'pending' => 'Menunggu Persetujuan',
                    'approved' => 'Disetujui',
                    'rejected' => 'Ditolak',
                    'completed' => $session->is_absent ? 'Tidak Hadir' : 'Hadir',
                    default => ucfirst($session->status),
                };

                if ($session->status === 'pending') {
                    $bgColor = '#fef3c7';
                    $textColor = '#92400e';
                    $borderColor = '#f59e0b';
                } elseif ($session->status === 'rejected') {
                    $bgColor = '#fff1f2';
                    $textColor = '#9f1239';
                    $borderColor = '#f43f5e';
                } elseif ($session->status === 'completed' && $session->is_absent) {
                    $bgColor = '#f1f5f9';
                    $textColor = '#475569';
                    $borderColor = '#cbd5e1';
                } else {
                    $bgColor = '#f5f3ff';
                    $textColor = '#5b21b6';
                    $borderColor = '#8b5cf6';
                }

                $events[] = [
                    'id' => 'mentoring_' . $session->id,
                    'title' => 'BIM TA: ' . ($session->thesis->student->name ?? 'Mahasiswa') . ' (' . ($session->dosen->name ?? 'Dosen') . ')',
                    'start' => $session->scheduled_at->toIso8601String(),
                    'end' => ($session->scheduled_end_at ?? $session->scheduled_at->copy()->addHour())->toIso8601String(),
                    'backgroundColor' => $bgColor,
                    'textColor' => $textColor,
                    'borderColor' => $borderColor,
                    'extendedProps' => [
                        'module' => 'skripsi',
                        'type' => 'Bimbingan TA (' . $statusLabel . ')',
                        'location' => $session->location ?? 'Tidak Ditentukan',
                        'student' => $session->thesis->student->name ?? 'Mahasiswa',
                        'npm' => $session->thesis->student->identifier ?? '-',
                        'dosen' => $session->dosen->name ?? 'Dosen',
                        'topic' => $session->topic,
                        'status' => $session->status,
                        'description' => 'Topik: ' . $session->topic . ' | Dosen: ' . ($session->dosen->name ?? '-'),
                        'url' => route('mentoring-sessions.index'),
                    ],
                ];
            }
        }

        // =====================================================
        // MODUL PERWALIAN AKADEMIK (DOSEN PA)
        // =====================================================
        if (($module === 'all' || $module === 'perwalian') && $role !== 'mitra') {
            if (Schema::hasTable('advising_schedules')) {
                $schedulesQuery = AdvisingSchedule::with('advisor')
                    ->whereBetween('schedule_date', [$startDate, $endDate]);

                if ($role === 'mahasiswa') {
                    $advisorIds = Schema::hasTable('academic_advisors')
                        ? AcademicAdvisor::where('student_id', $user->id)->pluck('advisor_id')->all()
                        : [];
                    $schedulesQuery->where(function ($q) use ($advisorIds) {
                        $q->whereNull('advisor_id');
                        if (! empty($advisorIds)) {
                            $q->orWhereIn('advisor_id', $advisorIds);
                        }
                    });
                } elseif ($role === 'dosen') {
                    $schedulesQuery->where(function ($q) use ($user) {
                        $q->whereNull('advisor_id')->orWhere('advisor_id', $user->id);
                    });
                }

                foreach ($schedulesQuery->get() as $schedule) {
                    $date = $schedule->schedule_date->toDateString();
                    [$allDay, $startIso, $endIso] = $this->buildDateTimeRange($date, $schedule->start_time, $schedule->end_time);
                    $advisorName = $schedule->advisor?->name ?? 'Semua Dosen PA';
                    $modeLabel = AdvisingSchedule::DELIVERY_MODES[$schedule->delivery_mode] ?? $schedule->delivery_mode;

                    $events[] = [
                        'id' => 'perwalian_schedule_' . $schedule->id,
                        'title' => 'PERWALIAN: ' . $advisorName,
                        'start' => $startIso,
                        'end' => $endIso,
                        'allDay' => $allDay,
                        'backgroundColor' => '#e0f2fe',
                        'textColor' => '#075985',
                        'borderColor' => '#0284c7',
                        'extendedProps' => [
                            'module' => 'perwalian',
                            'type' => 'Jadwal Perwalian (' . $modeLabel . ')',
                            'location' => $schedule->location_or_link ?: '-',
                            'description' => $schedule->notes ?: 'Jadwal perwalian semester dengan Dosen PA.',
                            'url' => route('perwalian.schedule.index'),
                        ],
                    ];
                }
            }

            if (Schema::hasTable('advising_sessions')) {
                $sessionsQuery = AdvisingSession::with(['student', 'advisor'])
                    ->whereBetween('session_date', [$startDate, $endDate]);

                if ($role === 'mahasiswa') {
                    $sessionsQuery->where('student_id', $user->id);
                } elseif ($role === 'dosen') {
                    $sessionsQuery->where('advisor_id', $user->id);
                }

                foreach ($sessionsQuery->get() as $adv) {
                    $date = $adv->session_date->toDateString();
                    $events[] = [
                        'id' => 'perwalian_session_' . $adv->id,
                        'title' => 'PA: ' . ($adv->student?->name ?? 'Mahasiswa'),
                        'start' => $date,
                        'end' => Carbon::parse($date)->addDay()->toDateString(),
                        'allDay' => true,
                        'backgroundColor' => '#f0f9ff',
                        'textColor' => '#0369a1',
                        'borderColor' => '#0ea5e9',
                        'extendedProps' => [
                            'module' => 'perwalian',
                            'type' => 'Sesi Perwalian (' . ucfirst((string) $adv->status) . ')',
                            'student' => $adv->student?->name,
                            'npm' => $adv->student?->identifier,
                            'description' => 'Dosen PA: ' . ($adv->advisor?->name ?? '-'),
                            'url' => route('perwalian.history.index'),
                        ],
                    ];
                }
            }
        }

        // =====================================================
        // MODUL MBKM / PDPS
        // =====================================================
        if ($module === 'all' || $module === 'mbkm') {
            if (Schema::hasTable('mbkm_mentoring_sessions')) {
                $mbkmMentoringQuery = MbkmMentoringSession::with(['student', 'supervisor', 'registration'])
                    ->whereBetween('session_date', [$startDate, $endDate]);

                if ($role === 'mahasiswa') {
                    $mbkmMentoringQuery->where('student_id', $user->id);
                } elseif (in_array($role, ['dosen', 'mitra'], true)) {
                    $mbkmMentoringQuery->where(function ($q) use ($user) {
                        $q->where('supervisor_id', $user->id)
                            ->orWhereHas('registration', function ($rq) use ($user) {
                                $rq->where('supervisor_id', $user->id)
                                    ->orWhere('supervisor2_id', $user->id)
                                    ->orWhere('mitra_user_id', $user->id);
                            });
                    });
                }

                foreach ($mbkmMentoringQuery->get() as $ms) {
                    $date = $ms->session_date->toDateString();
                    [$allDay, $startIso, $endIso] = $this->buildDateTimeRange($date, $ms->session_time);

                    $events[] = [
                        'id' => 'mbkm_mentoring_' . $ms->id,
                        'title' => 'BIM MBKM: ' . ($ms->student?->name ?? 'Mahasiswa'),
                        'start' => $startIso,
                        'end' => $endIso,
                        'allDay' => $allDay,
                        'backgroundColor' => '#ccfbf1',
                        'textColor' => '#115e59',
                        'borderColor' => '#14b8a6',
                        'extendedProps' => [
                            'module' => 'mbkm',
                            'type' => 'Bimbingan MBKM',
                            'location' => $ms->location_or_link ?: '-',
                            'student' => $ms->student?->name,
                            'npm' => $ms->student?->identifier,
                            'description' => 'Topik: ' . $ms->topic . ' | Pembimbing: ' . ($ms->supervisor?->name ?? '-'),
                            'url' => route('mbkm.mentoring.index'),
                        ],
                    ];
                }
            }

            if (Schema::hasTable('mbkm_seminars')) {
                $mbkmSeminarsQuery = MbkmSeminar::with(['student', 'examiner', 'registration'])
                    ->whereBetween('seminar_date', [$startDate, $endDate]);

                if ($role === 'mahasiswa') {
                    $mbkmSeminarsQuery->where('student_id', $user->id);
                } elseif (in_array($role, ['dosen', 'mitra'], true)) {
                    $mbkmSeminarsQuery->where(function ($q) use ($user) {
                        $q->where('examiner_id', $user->id)
                            ->orWhereHas('registration', function ($rq) use ($user) {
                                $rq->where('supervisor_id', $user->id)
                                    ->orWhere('supervisor2_id', $user->id)
                                    ->orWhere('mitra_user_id', $user->id);
                            });
                    });
                }

                foreach ($mbkmSeminarsQuery->get() as $sem) {
                    $date = $sem->seminar_date->toDateString();
                    [$allDay, $startIso, $endIso] = $this->buildDateTimeRange($date, $sem->start_time, $sem->end_time);

                    $events[] = [
                        'id' => 'mbkm_seminar_' . $sem->id,
                        'title' => 'SEM ' . strtoupper((string) $sem->stage) . ' MBKM: ' . ($sem->student?->name ?? 'Mahasiswa'),
                        'start' => $startIso,
                        'end' => $endIso,
                        'allDay' => $allDay,
                        'backgroundColor' => '#ffe4e6',
                        'textColor' => '#9f1239',
                        'borderColor' => '#f43f5e',
                        'extendedProps' => [
                            'module' => 'mbkm',
                            'type' => $sem->stage_label . ' MBKM',
                            'location' => $sem->room_or_link ?: '-',
                            'student' => $sem->student?->name,
                            'npm' => $sem->student?->identifier,
                            'description' => 'Penguji: ' . ($sem->examiner?->name ?? '-'),
                            'url' => route('mbkm.seminars.index', ['stage' => $sem->stage]),
                        ],
                    ];
                }
            }
        }

        return response()->json($events);
    }
}
