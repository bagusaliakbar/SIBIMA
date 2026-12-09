<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\MentoringSession;
use App\Models\SeminarRevision;
use App\Models\Thesis;
use App\Models\ThesisDefenseRevision;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class StudentHistoryController extends Controller
{
    private const SENSITIVE_PROPERTY_KEYS = [
        'password',
        'password_confirmation',
        'token',
        'remember_token',
        'secret',
        'otp',
        'otp_code',
        'api_key',
        'ip_address',
        'user_agent',
    ];

    public function index()
    {
        $user = Auth::user();
        if ($user->role !== 'mahasiswa') {
            abort(403);
        }

        $thesis = Thesis::with([
            'pembimbing1:id,name,avatar',
            'pembimbing2:id,name,avatar',
            'graduation',
            'seminarApplications',
            'defenseApplications',
            'seminarScheduleDetails.revisions',
            'defenseScheduleDetails.revisions',
        ])
            ->withCount([
                'mentoringSessions as completed_mentoring_count' => fn ($q) => $q->where('status', 'completed'),
            ])
            ->where('student_id', $user->id)
            ->first();

        if (! $thesis) {
            return view('student.history', [
                'thesis' => null,
                'logs' => collect(),
                'stages' => [],
                'activeStageIndex' => 0,
                'progressPercent' => 0,
                'summary' => null,
                'timelineItems' => [],
            ]);
        }

        $thesisId = $thesis->id;
        $sessionIds = MentoringSession::where('thesis_id', $thesisId)->pluck('id');

        $logs = ActivityLog::with('user')
            ->where(function ($query) use ($thesisId, $sessionIds, $user) {
                $query->where(function ($q) use ($thesisId) {
                    $q->where('subject_type', Thesis::class)
                        ->where('subject_id', $thesisId);
                })
                    ->orWhere(function ($q) use ($thesisId) {
                        $q->where('subject_type', ThesisDefenseRevision::class)
                            ->whereIn('subject_id', ThesisDefenseRevision::whereHas('detail', function ($d) use ($thesisId) {
                                $d->where('thesis_id', $thesisId);
                            })->pluck('id'));
                    })
                    ->orWhere(function ($q) use ($thesisId) {
                        $q->where('subject_type', SeminarRevision::class)
                            ->whereIn('subject_id', SeminarRevision::whereHas('detail', function ($d) use ($thesisId) {
                                $d->where('thesis_id', $thesisId);
                            })->pluck('id'));
                    })
                    ->orWhere(function ($q) use ($sessionIds) {
                        $q->where('subject_type', MentoringSession::class)
                            ->whereIn('subject_id', $sessionIds);
                    })
                    ->orWhere('user_id', $user->id);
            })
            ->whereNotIn('activity', [
                'Created', 'Updated', 'Deleted',
                'Data Dibuat', 'Data Diperbarui', 'Data Dihapus',
                'Login', 'Logout', 'Kirim Pesan',
            ])
            ->orderByDesc('created_at')
            ->get();

        $stageLogCounts = [];
        $timelineItems = $logs->map(function (ActivityLog $log) use (&$stageLogCounts) {
            $classification = $this->classifyLogStage($log);
            $stageId = $classification['stageId'];
            $stageLogCounts[$stageId] = ($stageLogCounts[$stageId] ?? 0) + 1;

            $formattedProps = $this->formatLogProperties($log->properties);
            $createdAt = $log->created_at?->locale('id');
            $actorName = $log->user?->name ?? 'Sistem SIBIMA';
            $actorRole = $log->user?->role ?? 'sistem';

            return [
                'id' => $log->id,
                'stageId' => $stageId,
                'badge' => $classification['badge'],
                'tone' => $classification['tone'],
                'date' => $createdAt ? $createdAt->translatedFormat('d M Y') : '-',
                'time' => $createdAt ? $createdAt->format('H:i') : '-',
                'monthGroup' => $createdAt ? $createdAt->translatedFormat('F Y') : 'Lainnya',
                'activity' => (string) $log->activity,
                'description' => (string) ($log->description ?? ''),
                'actorName' => $actorName,
                'actorRole' => $actorRole,
                'actorInitials' => $this->makeInitials($actorName),
                'diff' => $formattedProps['diff'],
                'meta' => $formattedProps['meta'],
            ];
        })->values()->all();

        $completedMentoringCount = (int) ($thesis->completed_mentoring_count ?? 0);
        ['stages' => $stages, 'activeStageIndex' => $activeStageIndex, 'progressPercent' => $progressPercent] = $this->buildStages(
            $thesis,
            $completedMentoringCount,
            $stageLogCounts
        );

        $supervisorCount = $thesis->pembimbing2_id ? 2 : 1;
        $accUpCount = (int) (bool) $thesis->acc_up_p1 + ($thesis->pembimbing2_id ? (int) (bool) $thesis->acc_up_p2 : 0);
        $accSidangCount = (int) (bool) $thesis->acc_sidang_p1 + ($thesis->pembimbing2_id ? (int) (bool) $thesis->acc_sidang_p2 : 0);

        $summary = [
            'title' => $thesis->title,
            'academicStage' => $thesis->getCurrentAcademicStage(),
            'pembimbing1' => $thesis->pembimbing1?->name ?? '-',
            'pembimbing2' => $thesis->pembimbing2?->name,
            'completedMentoringCount' => $completedMentoringCount,
            'accUpCount' => $accUpCount,
            'accSidangCount' => $accSidangCount,
            'supervisorCount' => $supervisorCount,
            'totalLogs' => count($timelineItems),
        ];

        return view('student.history', compact(
            'thesis',
            'logs',
            'stages',
            'activeStageIndex',
            'progressPercent',
            'summary',
            'timelineItems'
        ));
    }

    private function buildStages(Thesis $thesis, int $completedMentoringCount, array $stageLogCounts): array
    {
        $isGraduated = $thesis->status === 'completed' || $thesis->isGraduated();
        $hasPassedDefense = $isGraduated || $thesis->hasPassedDefense();
        $isAccSidang = $hasPassedDefense || $thesis->isAccSidangFinal();
        $hasPassedSeminarRev = $isAccSidang || $thesis->hasPassedSeminarRevision();
        $hasPassedSeminar = $hasPassedSeminarRev || $thesis->hasPassedSeminar();
        $isAccUp = $hasPassedSeminar || $thesis->isAccUpFinal();

        $supervisorCount = $thesis->pembimbing2_id ? 2 : 1;
        $accUpDone = (int) (bool) $thesis->acc_up_p1 + ($thesis->pembimbing2_id ? (int) (bool) $thesis->acc_up_p2 : 0);
        $accSidangDone = (int) (bool) $thesis->acc_sidang_p1 + ($thesis->pembimbing2_id ? (int) (bool) $thesis->acc_sidang_p2 : 0);

        $definitions = [
            [
                'id' => 'judul',
                'code' => '01',
                'label' => 'Judul & SK',
                'pct' => 15,
                'height' => 5,
                'completed' => true,
                'detail' => 'Judul aktif & SK pembimbing terbit',
            ],
            [
                'id' => 'bimbingan',
                'code' => '02',
                'label' => 'Bimbingan',
                'pct' => 30,
                'height' => 9,
                'completed' => $isAccUp,
                'detail' => "{$completedMentoringCount} sesi selesai",
            ],
            [
                'id' => 'acc_up',
                'code' => '03',
                'label' => 'ACC UP',
                'pct' => 45,
                'height' => 13,
                'completed' => $isAccUp,
                'detail' => "ACC {$accUpDone}/{$supervisorCount} pembimbing",
            ],
            [
                'id' => 'seminar',
                'code' => '04',
                'label' => 'Seminar UP',
                'pct' => 57,
                'height' => 17,
                'completed' => $hasPassedSeminar,
                'detail' => $hasPassedSeminar ? 'Seminar UP terlaksana' : ($isAccUp ? 'Siap daftar Seminar UP' : 'Menunggu ACC UP'),
            ],
            [
                'id' => 'revisi',
                'code' => '05',
                'label' => 'Revisi UP',
                'pct' => 72,
                'height' => 21,
                'completed' => $hasPassedSeminarRev,
                'detail' => $hasPassedSeminarRev ? 'Revisi UP tuntas' : ($hasPassedSeminar ? 'Dalam proses revisi' : 'Menunggu Seminar UP'),
            ],
            [
                'id' => 'acc_sidang',
                'code' => '06',
                'label' => 'ACC Sidang',
                'pct' => 86,
                'height' => 25,
                'completed' => $isAccSidang,
                'detail' => "ACC {$accSidangDone}/{$supervisorCount} pembimbing",
            ],
            [
                'id' => 'lulus',
                'code' => '07',
                'label' => 'Lulus',
                'pct' => 100,
                'height' => 29,
                'completed' => $isGraduated,
                'detail' => $isGraduated ? 'Yudisium & lulus' : ($hasPassedDefense ? 'Menunggu penyelesaian sidang' : 'Tahap akhir skripsi'),
            ],
        ];

        $lastDone = 0;
        foreach ($definitions as $index => $stage) {
            if ($index <= 5 && $stage['completed']) {
                $lastDone = $index;
            }
        }

        $activeStageIndex = $isGraduated ? 6 : min($lastDone + 1, 6);

        $stages = [];
        foreach ($definitions as $index => $stage) {
            if ($isGraduated) {
                $state = 'done';
            } elseif ($index < $activeStageIndex) {
                $state = 'done';
            } elseif ($index === $activeStageIndex) {
                $state = 'active';
            } else {
                $state = 'pending';
            }

            $stages[] = [
                'id' => $stage['id'],
                'code' => $stage['code'],
                'label' => $stage['label'],
                'pct' => $stage['pct'],
                'height' => $stage['height'],
                'state' => $state,
                'detail' => $stage['detail'],
                'logCount' => $stageLogCounts[$stage['id']] ?? 0,
            ];
        }

        $progressPercent = $isGraduated ? 100 : $stages[$activeStageIndex]['pct'];

        return [
            'stages' => $stages,
            'activeStageIndex' => $activeStageIndex,
            'progressPercent' => $progressPercent,
        ];
    }

    private function classifyLogStage(ActivityLog $log): array
    {
        $haystack = Str::lower(trim(($log->activity ?? '') . ' ' . ($log->description ?? '')));
        $isNegative = (bool) preg_match('/tolak|reject|batal|hapus|revisi diminta/', $haystack);

        if ($log->subject_type === MentoringSession::class) {
            return [
                'stageId' => 'bimbingan',
                'badge' => 'Bimbingan',
                'tone' => $isNegative ? 'rose' : 'orange',
            ];
        }

        if ($log->subject_type === SeminarRevision::class) {
            return [
                'stageId' => 'revisi',
                'badge' => 'Revisi UP',
                'tone' => $isNegative ? 'rose' : 'amber',
            ];
        }

        if ($log->subject_type === ThesisDefenseRevision::class) {
            return [
                'stageId' => 'lulus',
                'badge' => 'Revisi Sidang',
                'tone' => $isNegative ? 'rose' : 'blue',
            ];
        }

        if (preg_match('/lulus|yudisium|wisuda|selesai skripsi|graduat/', $haystack)) {
            return ['stageId' => 'lulus', 'badge' => 'Lulus', 'tone' => $isNegative ? 'rose' : 'emerald'];
        }

        if (preg_match('/acc.*sidang|sidang akhir|ujian akhir|defense/', $haystack)) {
            return ['stageId' => 'acc_sidang', 'badge' => 'Sidang Akhir', 'tone' => $isNegative ? 'rose' : 'blue'];
        }

        if (preg_match('/revisi.*seminar|revisi.*up/', $haystack)) {
            return ['stageId' => 'revisi', 'badge' => 'Revisi UP', 'tone' => $isNegative ? 'rose' : 'amber'];
        }

        if (preg_match('/acc.*up|acc.*seminar|acc.*proposal/', $haystack)) {
            return ['stageId' => 'acc_up', 'badge' => 'ACC UP', 'tone' => $isNegative ? 'rose' : 'emerald'];
        }

        if (preg_match('/seminar|proposal|\bup\b/', $haystack)) {
            return ['stageId' => 'seminar', 'badge' => 'Seminar UP', 'tone' => $isNegative ? 'rose' : 'blue'];
        }

        if (preg_match('/bimbingan|mentoring|konsultasi/', $haystack)) {
            return ['stageId' => 'bimbingan', 'badge' => 'Bimbingan', 'tone' => $isNegative ? 'rose' : 'orange'];
        }

        if (preg_match('/judul|pembimbing|\bsk\b|surat tugas|topik/', $haystack)) {
            return ['stageId' => 'judul', 'badge' => 'Judul & SK', 'tone' => $isNegative ? 'rose' : 'amber'];
        }

        return [
            'stageId' => 'lainnya',
            'badge' => 'Aktivitas',
            'tone' => $isNegative ? 'rose' : 'slate',
        ];
    }

    private function formatLogProperties(mixed $properties): array
    {
        if (! is_array($properties) || empty($properties)) {
            return ['diff' => null, 'meta' => []];
        }

        $filtered = [];
        foreach ($properties as $key => $value) {
            if ($this->isSensitivePropertyKey((string) $key)) {
                continue;
            }
            $filtered[(string) $key] = $value;
        }

        if (empty($filtered)) {
            return ['diff' => null, 'meta' => []];
        }

        $diff = null;
        $diffPairs = [
            ['old', 'new'],
            ['before', 'after'],
            ['judul_lama', 'judul_baru'],
            ['old_title', 'new_title'],
            ['status_lama', 'status_baru'],
        ];

        $consumedKeys = [];
        foreach ($diffPairs as [$oldKey, $newKey]) {
            if (array_key_exists($oldKey, $filtered) && array_key_exists($newKey, $filtered)) {
                $diff = [
                    'before' => $this->stringifyPropertyValue($filtered[$oldKey]),
                    'after' => $this->stringifyPropertyValue($filtered[$newKey]),
                ];
                $consumedKeys[] = $oldKey;
                $consumedKeys[] = $newKey;
                break;
            }
        }

        $meta = [];
        foreach ($filtered as $key => $value) {
            if (in_array($key, $consumedKeys, true)) {
                continue;
            }

            if (is_array($value)) {
                foreach ($value as $subKey => $subVal) {
                    if ($this->isSensitivePropertyKey((string) $subKey)) {
                        continue;
                    }
                    $meta[] = [
                        'k' => $this->humanizePropertyKey("{$key} {$subKey}"),
                        'v' => $this->stringifyPropertyValue($subVal),
                    ];
                    if (count($meta) >= 8) {
                        break 2;
                    }
                }
            } else {
                $meta[] = [
                    'k' => $this->humanizePropertyKey($key),
                    'v' => $this->stringifyPropertyValue($value),
                ];
                if (count($meta) >= 8) {
                    break;
                }
            }
        }

        return [
            'diff' => $diff,
            'meta' => $meta,
        ];
    }

    private function isSensitivePropertyKey(string $key): bool
    {
        $normalized = Str::lower(trim($key));

        if (in_array($normalized, self::SENSITIVE_PROPERTY_KEYS, true)) {
            return true;
        }

        return Str::contains($normalized, ['password', 'token', 'secret', 'otp']);
    }

    private function humanizePropertyKey(string $key): string
    {
        return Str::title(str_replace(['_', '-'], ' ', trim($key)));
    }

    private function stringifyPropertyValue(mixed $value): string
    {
        if ($value === null) {
            return '-';
        }
        if (is_bool($value)) {
            return $value ? 'Ya' : 'Tidak';
        }
        if (is_scalar($value)) {
            return Str::limit((string) $value, 220);
        }
        if (is_array($value)) {
            $pairs = [];
            foreach ($value as $k => $v) {
                if ($this->isSensitivePropertyKey((string) $k)) {
                    continue;
                }
                $label = is_string($k) ? $this->humanizePropertyKey($k) . ': ' : '';
                $val = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
                $pairs[] = $label . $val;
            }

            return Str::limit(implode(', ', $pairs), 220);
        }

        return Str::limit((string) json_encode($value, JSON_UNESCAPED_UNICODE), 220);
    }

    private function makeInitials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $initials = '';
        foreach ($words as $word) {
            if ($word === '') {
                continue;
            }
            $initials .= Str::upper(Str::substr($word, 0, 1));
            if (Str::length($initials) >= 2) {
                break;
            }
        }

        return $initials !== '' ? $initials : 'SB';
    }
}
