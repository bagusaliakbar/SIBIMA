<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Graduation;
use App\Models\MentoringSession;
use App\Models\SeminarApplication;
use App\Models\SeminarRevision;
use App\Models\SeminarScheduleDetail;
use App\Models\Thesis;
use App\Models\ThesisDefenseApplication;
use App\Models\ThesisDefenseRevision;
use App\Models\ThesisDefenseScheduleDetail;
use App\Services\DashboardService;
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

    public function index(DashboardService $dashboardService)
    {
        $user = Auth::user();
        if ($user->role !== 'mahasiswa') {
            abort(403);
        }

        $thesis = Thesis::with([
            'pembimbing1:id,name,avatar',
            'pembimbing2:id,name,avatar',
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

        $pastSessionsCount = MentoringSession::where('thesis_id', $thesisId)
            ->where('status', 'completed')
            ->where('is_absent', false)
            ->count();

        $seminar = SeminarApplication::where('thesis_id', $thesisId)->latest('id')->first();
        $defense = ThesisDefenseApplication::where('thesis_id', $thesisId)->latest('id')->first();
        $graduation = Graduation::where('thesis_id', $thesisId)->first();
        $mySeminarSchedule = SeminarScheduleDetail::with(['schedule', 'revisions'])
            ->where('thesis_id', $thesisId)
            ->latest('id')
            ->first();
        $myDefenseSchedule = ThesisDefenseScheduleDetail::with(['schedule', 'revisions'])
            ->where('thesis_id', $thesisId)
            ->latest('id')
            ->first();

        $progress = $dashboardService->calculateStudentProgress(
            $thesis,
            $pastSessionsCount,
            $seminar,
            $defense,
            $mySeminarSchedule,
            $myDefenseSchedule,
            $graduation,
            null,
            true
        );

        ['stages' => $stages, 'activeStageIndex' => $activeStageIndex, 'progressPercent' => $progressPercent] = $this->mapDashboardStages(
            $progress,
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
            'completedMentoringCount' => $pastSessionsCount,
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

    private function mapDashboardStages(array $progress, array $stageLogCounts): array
    {
        $stageMeta = [
            1 => ['id' => 'pengajuan_judul', 'code' => '01', 'pct' => 15],
            2 => ['id' => 'pendaftaran_seminar', 'code' => '02', 'pct' => 35],
            3 => ['id' => 'revisi_seminar', 'code' => '03', 'pct' => 50],
            4 => ['id' => 'pendaftaran_sidang', 'code' => '04', 'pct' => 70],
            5 => ['id' => 'revisi_sidang', 'code' => '05', 'pct' => 85],
            6 => ['id' => 'yudisium_skl', 'code' => '06', 'pct' => 100],
        ];

        $progressPercent = (int) round((float) ($progress['percent'] ?? 0));
        $currentStageNumber = (int) ($progress['currentStage'] ?? 1);
        $activeStageIndex = max(0, min(5, $currentStageNumber - 1));

        $stages = [];
        foreach (($progress['stages'] ?? []) as $index => $stage) {
            $num = (int) ($stage['number'] ?? ($index + 1));
            $meta = $stageMeta[$num] ?? ['id' => 'stage_' . $num, 'code' => str_pad((string) $num, 2, '0', STR_PAD_LEFT), 'pct' => 100];

            $state = match ($stage['status_type'] ?? 'locked') {
                'completed' => 'done',
                'active' => 'active',
                default => 'pending',
            };

            $stagePct = $index === $activeStageIndex
                ? $progressPercent
                : ($state === 'done' && $num === 6 ? 100 : $meta['pct']);

            $stages[] = [
                'id' => $meta['id'],
                'code' => $meta['code'],
                'label' => $stage['short_name'] ?? ('Tahap ' . $num),
                'pct' => $stagePct,
                'state' => $state,
                'detail' => $stage['desc'] ?? '',
                'badge' => $stage['badge'] ?? null,
                'statusLabel' => $stage['status_label'] ?? '',
                'logCount' => $stageLogCounts[$meta['id']] ?? 0,
            ];
        }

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

        if ($log->subject_type === SeminarRevision::class) {
            return [
                'stageId' => 'revisi_seminar',
                'badge' => 'Revisi Seminar',
                'tone' => $isNegative ? 'rose' : 'amber',
            ];
        }

        if ($log->subject_type === ThesisDefenseRevision::class) {
            return [
                'stageId' => 'revisi_sidang',
                'badge' => 'Revisi Sidang',
                'tone' => $isNegative ? 'rose' : 'blue',
            ];
        }

        if ($log->subject_type === MentoringSession::class) {
            $isDefenseMentoring = (bool) preg_match('/bab\s*[45]|bab\s*(iv|v)\b|sidang|skripsi akhir/', $haystack);

            return [
                'stageId' => $isDefenseMentoring ? 'pendaftaran_sidang' : 'pendaftaran_seminar',
                'badge' => 'Bimbingan',
                'tone' => $isNegative ? 'rose' : 'orange',
            ];
        }

        if (preg_match('/yudisium|wisuda|\bskl\b|bebas tanggungan|lulus|selesai skripsi|graduat/', $haystack)) {
            return ['stageId' => 'yudisium_skl', 'badge' => 'Yudisium & SKL', 'tone' => $isNegative ? 'rose' : 'emerald'];
        }

        if (preg_match('/revisi.*sidang|revisi.*akhir|ujian sidang|nilai sidang/', $haystack)) {
            return ['stageId' => 'revisi_sidang', 'badge' => 'Revisi Sidang', 'tone' => $isNegative ? 'rose' : 'blue'];
        }

        if (preg_match('/acc.*sidang|daftar.*sidang|sidang|defense/', $haystack)) {
            return ['stageId' => 'pendaftaran_sidang', 'badge' => 'Pendaftaran Sidang', 'tone' => $isNegative ? 'rose' : 'blue'];
        }

        if (preg_match('/revisi.*seminar|revisi.*up|revisi.*sempro|nilai seminar/', $haystack)) {
            return ['stageId' => 'revisi_seminar', 'badge' => 'Revisi Seminar', 'tone' => $isNegative ? 'rose' : 'amber'];
        }

        if (preg_match('/acc.*up|acc.*seminar|acc.*proposal/', $haystack)) {
            return ['stageId' => 'pendaftaran_seminar', 'badge' => 'Pendaftaran Seminar', 'tone' => $isNegative ? 'rose' : 'emerald'];
        }

        if (preg_match('/daftar.*seminar|seminar|sempro|bimbingan|mentoring|konsultasi/', $haystack)) {
            return ['stageId' => 'pendaftaran_seminar', 'badge' => 'Pendaftaran Seminar', 'tone' => $isNegative ? 'rose' : 'orange'];
        }

        if (preg_match('/judul|pembimbing|\bsk\b|surat tugas|topik/', $haystack)) {
            return ['stageId' => 'pengajuan_judul', 'badge' => 'Pengajuan Judul', 'tone' => $isNegative ? 'rose' : 'amber'];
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
