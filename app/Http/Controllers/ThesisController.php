<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreThesisRequest;
use App\Http\Requests\AssignPembimbingRequest;
use App\Http\Requests\UpdateThesisRequest;
use App\Models\Thesis;
use App\Models\User;
use App\Services\ThesisService;
use App\Exports\ThesesExport;
use App\Exports\UnsubmittedStudentsExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Imports\ThesesImport;

class ThesisController extends Controller
{
    protected $thesisService;

    public function __construct(ThesisService $thesisService)
    {
        $this->thesisService = $thesisService;
    }

    public function exportExcel(Request $request)
    {
        if (Auth::user()->role !== 'admin' && Auth::user()->role !== 'kaprodi') {
            abort(403);
        }
        $search = $request->input('search');
        $status = $request->input('status', 'all');
        $cohortFilter = $request->input('cohort_filter', 'all');
        $entryYear = $request->input('entry_year');

        return Excel::download(new ThesesExport($search, $status, $cohortFilter, $entryYear), 'data-skripsi-' . now()->format('Y-m-d') . '.xlsx');
    }

    public function exportPdf(Request $request)
    {
        $user = Auth::user();
        if ($user->role !== 'admin' && $user->role !== 'kaprodi' && $user->role !== 'dosen') {
            abort(403);
        }

        $search = $request->input('search');
        $roleFilter = $request->input('role_filter');
        $defaultStatus = $user->role === 'dosen' ? 'active' : 'all';
        $status = $request->input('status', $defaultStatus);
        $cohortFilter = $request->input('cohort_filter', 'all');
        $entryYear = $request->input('entry_year');
        $accStatus = $request->input('acc_status', 'all');

        $thesesQuery = Thesis::with(['student', 'pembimbing1', 'pembimbing2'])
            ->forUser($user)
            ->search($search);

        if ($status !== 'all') {
            $thesesQuery->where('status', $status);
        }

        if ($accStatus !== 'all') {
            $thesesQuery->accStatus($accStatus, $user);
        }

        if ($user->role === 'dosen' && in_array($roleFilter, ['p1', 'p2'])) {
            if ($roleFilter === 'p1') {
                $thesesQuery->where('pembimbing1_id', $user->id);
            } elseif ($roleFilter === 'p2') {
                $thesesQuery->where('pembimbing2_id', $user->id);
            }
        }

        $currentYear = now()->year;
        $isSecondHalf = now()->month >= 9;
        $oldCohortThresholdYear = $isSecondHalf ? ($currentYear - 4) : ($currentYear - 5);

        if ($cohortFilter === 'new') {
            $thesesQuery->whereHas('student', function ($q) use ($oldCohortThresholdYear) {
                $q->where(function ($sub) use ($oldCohortThresholdYear) {
                    $sub->where('entry_year', '>', $oldCohortThresholdYear)
                        ->orWhereNull('entry_year');
                });
            });
        } elseif ($cohortFilter === 'old') {
            $thesesQuery->whereHas('student', function ($q) use ($oldCohortThresholdYear) {
                $q->where('entry_year', '<=', $oldCohortThresholdYear);
            });
        }

        if (!empty($entryYear) && $entryYear !== 'all') {
            $thesesQuery->whereHas('student', function ($q) use ($entryYear) {
                $q->where('entry_year', $entryYear);
            });
        }

        $theses = $thesesQuery->get();

        $kaprodi = User::where('role', 'kaprodi')->first() ?? User::where('role', 'admin')->first();
        
        $pdf = Pdf::loadView('theses.pdf', compact('theses', 'kaprodi', 'cohortFilter', 'entryYear', 'accStatus'));
        return $pdf->download('data-skripsi-' . now()->format('Y-m-d') . '.pdf');
    }

    public function create()
    {
        $user = Auth::user();

        if ($user->role === 'mahasiswa') {
            // Check if student already has a thesis
            $existingThesis = Thesis::where('student_id', $user->id)->first();
            if ($existingThesis) {
                return redirect()->route('dashboard')->with('error', 'Anda sudah mengajukan skripsi.');
            }
            $students = collect();
        } elseif ($user->role === 'admin' || $user->role === 'kaprodi') {
            $students = User::where('role', 'mahasiswa')
                ->whereDoesntHave('thesis')
                ->orderBy('name')
                ->get();
        } else {
            return redirect()->route('dashboard')->with('error', 'Anda tidak memiliki hak akses untuk mengajukan skripsi.');
        }

        $dosens = User::where('role', 'dosen')->orderBy('name')->get();

        return view('theses.create', compact('dosens', 'students'));
    }

    public function store(StoreThesisRequest $request)
    {
        $this->thesisService->createThesis($request->validated());

        return redirect()->route('theses.index')->with('success', 'Pengajuan skripsi berhasil dikirim.');
    }

    public function checkTitle(Request $request)
    {
        $request->validate([
            'title' => 'required|string|min:10'
        ], [
            'title.required' => 'Judul rencana skripsi wajib diisi.',
            'title.min' => 'Judul rencana skripsi minimal 10 karakter.'
        ]);

        $inputTitle = trim($request->title);
        $words = array_filter(explode(' ', $inputTitle));
        if (count($words) < 2) {
            return response()->json([
                'message' => 'Judul harus terdiri dari minimal 2 kata yang bermakna.',
                'similar' => []
            ], 422);
        }
        
        $thesesQuery = Thesis::select('id', 'title', 'student_id', 'created_at')
            ->with(['student' => fn($q) => $q->select('id', 'name', 'entry_year')]);
        if (Auth::check() && Auth::user()->role === 'mahasiswa') {
            $thesesQuery->where('student_id', '!=', Auth::id());
        }
        $theses = $thesesQuery->get();
        $repositories = \App\Models\ThesisRepository::select('id', 'title', 'name', 'year')->get();
        
        $similarTitles = [];
        
        foreach($theses as $thesis) {
            $res = $this->calculateSimilarityDetails($inputTitle, $thesis->title);
            
            if ($res['percentage'] >= 45) {
                $similarTitles[] = [
                    'title' => $thesis->title,
                    'student_name' => $thesis->student->name ?? 'Unknown',
                    'year' => $thesis->student->entry_year ?? ($thesis->created_at ? $thesis->created_at->format('Y') : date('Y')),
                    'percentage' => $res['percentage'],
                    'matched_words' => $res['matched_words'],
                    'source' => 'Skripsi Aktif'
                ];
            }
        }

        foreach($repositories as $repo) {
            $res = $this->calculateSimilarityDetails($inputTitle, $repo->title);
            
            if ($res['percentage'] >= 45) {
                $similarTitles[] = [
                    'title' => $repo->title,
                    'student_name' => $repo->name,
                    'year' => $repo->year,
                    'percentage' => $res['percentage'],
                    'matched_words' => $res['matched_words'],
                    'source' => 'Arsip Alumni'
                ];
            }
        }
        
        // Sort by highest percentage
        usort($similarTitles, function($a, $b) {
            return $b['percentage'] <=> $a['percentage'];
        });
        
        return response()->json([
            'similar' => array_slice($similarTitles, 0, 4)
        ]);
    }

    private function calculateSimilarityDetails($input, $existing)
    {
        $stopwords = Thesis::getStopwords();
        
        $cleanInput = preg_replace('/[^a-z0-9\s]/', '', strtolower($input));
        $cleanExisting = preg_replace('/[^a-z0-9\s]/', '', strtolower($existing));
        
        if (trim($cleanInput) === trim($cleanExisting)) {
            return [
                'percentage' => 100.0,
                'matched_words' => array_values(array_unique(array_filter(explode(' ', $cleanInput))))
            ];
        }

        $inputTokens = array_values(array_filter(explode(' ', $cleanInput)));
        $existingTokens = array_values(array_filter(explode(' ', $cleanExisting)));
        
        $inputTokensFiltered = array_values(array_filter(array_diff($inputTokens, $stopwords), fn($w) => strlen($w) > 2));
        $existingTokensFiltered = array_values(array_filter(array_diff($existingTokens, $stopwords), fn($w) => strlen($w) > 2));
        
        if (empty($inputTokensFiltered)) $inputTokensFiltered = $inputTokens;
        if (empty($existingTokensFiltered)) $existingTokensFiltered = $existingTokens;
        
        // Matched words
        $intersection = array_values(array_unique(array_intersect($inputTokensFiltered, $existingTokensFiltered)));
        $union = array_unique(array_merge($inputTokensFiltered, $existingTokensFiltered));
        
        // Jaccard similarity on filtered tokens
        $jaccardScore = count($union) > 0 ? (count($intersection) / count($union)) * 100 : 0;
        
        // Dice similarity
        $diceScore = (count($inputTokensFiltered) + count($existingTokensFiltered)) > 0 
            ? (2 * count($intersection) / (count($inputTokensFiltered) + count($existingTokensFiltered))) * 100 
            : 0;

        // Overall full text similarity (skip expensive O(N^3) similar_text if 0 tokens overlap)
        $tokenScore = max($jaccardScore, $diceScore);
        if (empty($intersection) && $tokenScore == 0) {
            return [
                'percentage' => 0.0,
                'matched_words' => []
            ];
        }

        $similarTextPercent = 0;
        similar_text($cleanInput, $cleanExisting, $similarTextPercent);

        // Combined score: 60% Token similarity + 40% Full text similarity
        $finalScore = ($tokenScore * 0.60) + ($similarTextPercent * 0.40);
        
        return [
            'percentage' => min(100, round($finalScore, 1)),
            'matched_words' => $intersection
        ];
    }

    public function kanban()
    {
        $user = Auth::user();
        if ($user->role !== 'admin' && $user->role !== 'kaprodi') {
            abort(403);
        }

        // Fetch all theses with relationships to group them
        $theses = Thesis::with(['student', 'pembimbing1', 'pembimbing2', 'seminarApplication', 'defenseApplication'])
            ->orderBy('created_at', 'desc')
            ->get();

        $pengajuanBaru = collect();
        $bimbinganUp = collect();
        $prosesSeminar = collect();
        $siapSidang = collect();
        $lulus = collect();

        foreach ($theses as $thesis) {
            /** @var Thesis $thesis */
            if ($thesis->status === 'completed') {
                $lulus->push($thesis);
            } elseif ($thesis->status === 'pending') {
                $pengajuanBaru->push($thesis);
            } elseif ($thesis->status === 'active') {
                if ($thesis->isAccSidangFinal() || $thesis->defenseApplication) {
                    $siapSidang->push($thesis);
                } elseif ($thesis->isAccUpFinal() || $thesis->seminarApplication) {
                    $prosesSeminar->push($thesis);
                } else {
                    $bimbinganUp->push($thesis);
                }
            }
        }

        return view('theses.kanban', compact(
            'pengajuanBaru', 'bimbinganUp', 'prosesSeminar', 'siapSidang', 'lulus'
        ));
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $search = $request->input('search');
        $roleFilter = $request->input('role_filter');
        $filter = $request->input('filter', 'all');
        $cohortFilter = $request->input('cohort_filter', 'all');
        $entryYear = $request->input('entry_year');

        if ($user->role === 'mahasiswa') {
            return redirect()->route('dashboard');
        }

        $defaultStatus = $user->role === 'dosen' ? 'active' : 'all';
        $status = $request->input('status', $defaultStatus);

        // Pre-compute KPI Stats for Dosen
        $stats = null;
        $proposalIds = [];
        $readyUpIds = [];
        $readySidangIds = [];
        $stalledIds = [];

        if ($user->role === 'dosen') {
            $dosenId = $user->id;
            $activeThesesForKpi = Thesis::where(function ($q) use ($dosenId) {
                    $q->where('pembimbing1_id', $dosenId)->orWhere('pembimbing2_id', $dosenId);
                })
                ->where('status', '!=', 'completed')
                ->where('status', '!=', 'rejected')
                ->withCount([
                    'mentoringSessions as completed_sessions_count' => function ($q) {
                        $q->where('status', 'completed')->where('is_absent', false);
                    },
                    'mentoringSessions as my_completed_sessions_count' => function ($q) use ($dosenId) {
                        $q->where('dosen_id', $dosenId)->where('status', 'completed')->where('is_absent', false);
                    }
                ])
                ->with([
                    'pembimbing1',
                    'pembimbing2',
                    'mentoringSessions' => function ($q) {
                        $q->where('status', 'completed')
                          ->where('is_absent', false)
                          ->orderBy('scheduled_at', 'desc');
                    }
                ])
                ->get();

            $completedCountTotal = Thesis::where(function ($q) use ($dosenId) {
                    $q->where('pembimbing1_id', $dosenId)->orWhere('pembimbing2_id', $dosenId);
                })
                ->where('status', 'completed')
                ->count();

            $countP1 = $activeThesesForKpi->where('pembimbing1_id', $dosenId)->count();
            $countP2 = $activeThesesForKpi->where('pembimbing2_id', $dosenId)->count();

            foreach ($activeThesesForKpi as $t) {
                $completedCount = (int) $t->completed_sessions_count;
                $p1Count = $t->mentoringSessions ? $t->mentoringSessions->where('dosen_id', $t->pembimbing1_id)->count() : 0;
                $p2Count = $t->mentoringSessions ? $t->mentoringSessions->where('dosen_id', $t->pembimbing2_id)->count() : 0;

                // Tahap Proposal (< 8 sesi bimbingan atau belum memenuhi 4x P1 & 4x P2)
                if ($p1Count < 4 || $p2Count < 4) {
                    $proposalIds[] = $t->id;
                }

                // Siap Seminar Proposal (UP): minimal 4 sesi P1 & 4 sesi P2
                if ($p1Count >= 4 && $p2Count >= 4) {
                    $readyUpIds[] = $t->id;
                }

                // Siap Sidang Akhir: minimal 8 sesi P1 & 8 sesi P2
                if ($p1Count >= 8 && $p2Count >= 8) {
                    $readySidangIds[] = $t->id;
                }

                // Perlu Perhatian (Pasif / Macet)
                if ($completedCount === 0) {
                    $stalledIds[] = $t->id;
                } else {
                    $lastSession = $t->mentoringSessions->first();
                    if ($lastSession && $lastSession->scheduled_at) {
                        $daysSince = (int) \Carbon\Carbon::parse($lastSession->scheduled_at)->startOfDay()->diffInDays(now()->startOfDay());
                        if ($daysSince > 14) {
                            $stalledIds[] = $t->id;
                        }
                    }
                }
            }

            $stats = [
                'total' => $activeThesesForKpi->count(),
                'p1' => $countP1,
                'p2' => $countP2,
                'proposal' => count($proposalIds),
                'ready_up' => count($readyUpIds),
                'ready_sidang' => count($readySidangIds),
                'stalled' => count($stalledIds),
                'graduated_total' => $completedCountTotal,
            ];
        }

        $thesesQuery = Thesis::with([
            'student', 
            'pembimbing1', 
            'pembimbing2', 
            'requestedPembimbing1', 
            'requestedPembimbing2',
            'latestCompletedMentoringSession',
            'seminarApplications',
            'defenseApplications',
            'seminarScheduleDetails',
            'defenseScheduleDetails',
            'mentoringSessions' => function ($q) {
                $q->where('status', 'completed')
                  ->where('is_absent', false)
                  ->orderBy('scheduled_at', 'desc');
            }
        ])
        ->withCount([
            'mentoringSessions as completed_sessions_count' => function ($q) {
                $q->where('status', 'completed')->where('is_absent', false);
            },
            'mentoringSessions as my_completed_sessions_count' => function ($q) use ($user) {
                $q->where('dosen_id', $user->id)->where('status', 'completed')->where('is_absent', false);
            }
        ])
            ->forUser($user)
            ->search($search);

        if ($user->role === 'dosen') {
            if ($status === 'completed') {
                $thesesQuery->where('status', 'completed');
            } else {
                $thesesQuery->where('status', '!=', 'completed')->where('status', '!=', 'rejected');

                if ($filter === 'proposal') {
                    $thesesQuery->whereIn('id', $proposalIds);
                } elseif ($filter === 'ready_up') {
                    $thesesQuery->whereIn('id', $readyUpIds);
                } elseif ($filter === 'ready_sidang') {
                    $thesesQuery->whereIn('id', $readySidangIds);
                } elseif ($filter === 'stalled') {
                    $thesesQuery->whereIn('id', $stalledIds);
                }
            }
        } else {
            if ($status !== 'all') {
                $thesesQuery->where('status', $status);
            }
            if ($filter === 'stalled') {
                $thesesQuery->mentoringHealth('stalled');
            }
        }

        if ($user->role === 'dosen' && in_array($roleFilter, ['p1', 'p2'])) {
            if ($roleFilter === 'p1') {
                $thesesQuery->where('pembimbing1_id', $user->id);
            } elseif ($roleFilter === 'p2') {
                $thesesQuery->where('pembimbing2_id', $user->id);
            }
        }

        // Cohort threshold year calculation
        $currentYear = now()->year;
        $isSecondHalf = now()->month >= 9;
        $oldCohortThresholdYear = $isSecondHalf ? ($currentYear - 4) : ($currentYear - 5);

        // Filter Cohort Type (new vs old)
        if ($cohortFilter === 'new') {
            $thesesQuery->whereHas('student', function ($q) use ($oldCohortThresholdYear) {
                $q->where(function ($sub) use ($oldCohortThresholdYear) {
                    $sub->where('entry_year', '>', $oldCohortThresholdYear)
                        ->orWhereNull('entry_year');
                });
            });
        } elseif ($cohortFilter === 'old') {
            $thesesQuery->whereHas('student', function ($q) use ($oldCohortThresholdYear) {
                $q->where('entry_year', '<=', $oldCohortThresholdYear);
            });
        }

        // Filter Specific Entry Year
        if (!empty($entryYear) && $entryYear !== 'all') {
            $thesesQuery->whereHas('student', function ($q) use ($entryYear) {
                $q->where('entry_year', $entryYear);
            });
        }

        // Filter Mentoring Health Status (Early Warning System)
        $mentoringHealth = $request->input('mentoring_health', 'all');
        if (!empty($mentoringHealth) && $mentoringHealth !== 'all') {
            $thesesQuery->mentoringHealth($mentoringHealth);
        }

        // Filter ACC Status (Seminar UP & Sidang)
        $accStatus = $request->input('acc_status', 'all');
        if (!empty($accStatus) && $accStatus !== 'all') {
            $thesesQuery->accStatus($accStatus, $user);
        }

        $theses = $thesesQuery->orderBy('created_at', 'desc')
            ->paginate(12)
            ->appends(array_filter([
                'search' => $search, 
                'status' => $status !== $defaultStatus ? $status : null, 
                'role_filter' => (!empty($roleFilter) && $roleFilter !== 'all') ? $roleFilter : null,
                'filter' => (!empty($filter) && $filter !== 'all') ? $filter : null,
                'cohort_filter' => (!empty($cohortFilter) && $cohortFilter !== 'all') ? $cohortFilter : null,
                'entry_year' => (!empty($entryYear) && $entryYear !== 'all') ? $entryYear : null,
                'mentoring_health' => (!empty($mentoringHealth) && $mentoringHealth !== 'all') ? $mentoringHealth : null,
                'acc_status' => (!empty($accStatus) && $accStatus !== 'all') ? $accStatus : null,
            ]));

        // Distinct available entry years for dropdown filter
        $availableEntryYears = User::where('role', 'mahasiswa')
            ->whereNotNull('entry_year')
            ->distinct()
            ->orderBy('entry_year', 'desc')
            ->pluck('entry_year');

        // Cohort counts within current scope
        $baseScopeQuery = Thesis::forUser($user);
        if ($status !== 'all') {
            $baseScopeQuery->where('status', $status);
        }
        if ($user->role === 'dosen' && in_array($roleFilter, ['p1', 'p2'])) {
            if ($roleFilter === 'p1') {
                $baseScopeQuery->where('pembimbing1_id', $user->id);
            } elseif ($roleFilter === 'p2') {
                $baseScopeQuery->where('pembimbing2_id', $user->id);
            }
        }
        if ($search) {
            $baseScopeQuery->search($search);
        }

        $cohortCounts = [
            'all' => (clone $baseScopeQuery)->count(),
            'new' => (clone $baseScopeQuery)->whereHas('student', function ($q) use ($oldCohortThresholdYear) {
                $q->where(function ($sub) use ($oldCohortThresholdYear) {
                    $sub->where('entry_year', '>', $oldCohortThresholdYear)
                        ->orWhereNull('entry_year');
                });
            })->count(),
            'old' => (clone $baseScopeQuery)->whereHas('student', function ($q) use ($oldCohortThresholdYear) {
                $q->where('entry_year', '<=', $oldCohortThresholdYear);
            })->count(),
        ];

        $mentoringHealthCounts = [
            'all' => (clone $baseScopeQuery)->count(),
            'active' => (clone $baseScopeQuery)->mentoringHealth('active')->count(),
            'warning' => (clone $baseScopeQuery)->mentoringHealth('warning')->count(),
            'critical' => (clone $baseScopeQuery)->mentoringHealth('critical')->count(),
        ];

        $accCounts = [
            'all' => (clone $baseScopeQuery)->count(),
            'ready_seminar' => (clone $baseScopeQuery)->accStatus('ready_seminar')->count(),
            'ready_defense' => (clone $baseScopeQuery)->accStatus('ready_defense')->count(),
            'partial_acc' => (clone $baseScopeQuery)->accStatus('partial_acc')->count(),
            'in_mentoring' => (clone $baseScopeQuery)->accStatus('in_mentoring')->count(),
        ];
        if ($user->role === 'dosen') {
            $accCounts['my_acc_pending'] = (clone $baseScopeQuery)->accStatus('my_acc_pending', $user)->count();
            $accCounts['my_acc_approved'] = (clone $baseScopeQuery)->accStatus('my_acc_approved', $user)->count();
            $accCounts['waiting_partner'] = (clone $baseScopeQuery)->accStatus('waiting_partner', $user)->count();
        }

        if ($user->role === 'admin' || $user->role === 'kaprodi') {
            $dosens = User::where('role', 'dosen')
                ->withCount(['thesesAsP1 as p1_count' => function($query) {
                    $query->where('status', 'active');
                }])
                ->withCount(['thesesAsP2 as p2_count' => function($query) {
                    $query->where('status', 'active');
                }])
                ->get()
                ->map(function($dosen) {
                    $dosen->total_workload = $dosen->p1_count + $dosen->p2_count;
                    return $dosen;
                });

            // Pending count for badge on the clean audit button
            $pendingCount = Thesis::where('status', 'pending')->count();
            $pendingSummary = ['total' => $pendingCount];

            return view('theses.index', compact(
                'theses', 'dosens', 'search', 'status', 'pendingSummary', 'roleFilter', 'filter', 'stats',
                'cohortFilter', 'entryYear', 'availableEntryYears', 'cohortCounts',
                'mentoringHealth', 'mentoringHealthCounts', 'accStatus', 'accCounts'
            ));
        }

        $dosenStats = $stats ?? [
            'total' => Thesis::forUser($user)->where('status', $status)->count(),
            'p1' => Thesis::where('pembimbing1_id', $user->id)->where('status', $status)->count(),
            'p2' => Thesis::where('pembimbing2_id', $user->id)->where('status', $status)->count(),
        ];

        return view('theses.index', compact(
            'theses', 'search', 'status', 'roleFilter', 'filter', 'dosenStats', 'stats',
            'cohortFilter', 'entryYear', 'availableEntryYears', 'cohortCounts',
            'mentoringHealth', 'mentoringHealthCounts', 'accStatus', 'accCounts'
        ));
    }

    public function show(Thesis $thesis)
    {
        $user = Auth::user();
        
        $isAuthorized = in_array($user->role, ['admin', 'kaprodi'])
            || ($user->role === 'dosen' && in_array($user->id, [$thesis->pembimbing1_id, $thesis->pembimbing2_id]))
            || ($user->role === 'mahasiswa' && $thesis->student_id === $user->id);

        if (!$isAuthorized) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat data skripsi ini.');
        }

        return redirect()->route('theses.logbooks', $thesis->id);
    }

    public function cleanAudit(Request $request)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['admin', 'kaprodi'])) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $dosens = User::where('role', 'dosen')
            ->withCount(['thesesAsP1 as p1_count' => function ($query) {
                $query->whereIn('status', ['active', 'seminar_proposal', 'seminar_hasil', 'sidang']);
            }])
            ->withCount(['thesesAsP2 as p2_count' => function ($query) {
                $query->whereIn('status', ['active', 'seminar_proposal', 'seminar_hasil', 'sidang']);
            }])
            ->get()
            ->map(function($dosen) {
                $dosen->total_workload = $dosen->p1_count + $dosen->p2_count;
                return $dosen;
            });

        $search = (string) $request->query('search', '');
        $rawCategory = (string) $request->query('category', 'all');
        $filterCategory = in_array($rawCategory, ['all', 'clean', 'warning', 'critical'], true)
            ? $rawCategory
            : 'all';

        $pendingTheses = Thesis::with(['student', 'requestedPembimbing1', 'requestedPembimbing2'])
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->get();

        $cleanDataCollection = $pendingTheses->map(function($thesis) use ($dosens) {
            return $thesis->getAuditCleanData($dosens);
        });

        $pendingSummary = [
            'total' => $cleanDataCollection->count(),
            'clean_count' => $cleanDataCollection->where('category', 'clean')->count(),
            'warning_count' => $cleanDataCollection->where('category', 'warning')->count(),
            'critical_count' => $cleanDataCollection->where('category', 'critical')->count(),
        ];

        return view('theses.clean-audit', compact('cleanDataCollection', 'pendingSummary', 'dosens', 'search', 'filterCategory'));
    }

    public function assignPembimbing(AssignPembimbingRequest $request, Thesis $thesis)
    {
        $this->thesisService->assignPembimbing($thesis, $request->validated());

        return redirect()->back()->with('success', 'Dosen pembimbing berhasil ditugaskan.');
    }

    public function unassignPembimbing(Thesis $thesis)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['admin', 'kaprodi'])) {
            abort(403);
        }

        $this->thesisService->unassignPembimbing($thesis);

        return redirect()->back()->with('success', 'Penugasan pembimbing berhasil dibatalkan (di-rollback) dan status dikembalikan ke Menunggu.');
    }

    public function update(UpdateThesisRequest $request, Thesis $thesis)
    {
        $this->authorize('update', $thesis);
        
        $this->thesisService->updateThesis($thesis, $request->validated());

        return redirect()->back()->with('success', 'Data skripsi berhasil diperbarui.');
    }

    public function toggleAcc(Request $request, Thesis $thesis, $type)
    {
        $this->authorize('toggleAcc', $thesis);

        try {
            $slot = $request->input('slot');
            $viaKaprodi = $request->boolean('via_kaprodi');
            $statusText = $this->thesisService->toggleAcc($thesis, $type, $slot, $viaKaprodi);
            $typeName = $type === 'up' ? 'Seminar UP' : 'Sidang Akhir';

            return redirect()->back()->with('success', "ACC {$typeName} berhasil {$statusText}.");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function createMigration()
    {
        $user = Auth::user();
        if (!in_array($user->role, ['admin', 'kaprodi'])) {
            abort(403);
        }

        $students = User::where('role', 'mahasiswa')
            ->whereDoesntHave('thesis')
            ->orderBy('name')
            ->get();
        $dosens = User::where('role', 'dosen')->orderBy('name')->get();

        return view('theses.create-migration', compact('dosens', 'students'));
    }

    public function storeMigration(Request $request)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['admin', 'kaprodi'])) {
            abort(403);
        }

        $validated = $request->validate([
            'student_id' => 'required|exists:users,id',
            'title' => 'required|string|max:255',
            'abstract' => 'nullable|string',
            'pembimbing1_id' => 'required|exists:users,id',
            'pembimbing2_id' => 'required|exists:users,id|different:pembimbing1_id',
            'current_stage' => 'required|string|in:Bimbingan Skripsi,Selesai Seminar UP,Siap Sidang',
        ]);

        $this->thesisService->createMigrationThesis($validated);

        return redirect()->route('theses.index')->with('success', 'Data migrasi skripsi berhasil ditambahkan.');
    }

    public function importExcel(Request $request)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['admin', 'kaprodi'])) {
            abort(403);
        }

        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048',
        ]);

        try {
            Excel::import(new ThesesImport($this->thesisService), $request->file('file'));
            return redirect()->route('theses.index')->with('success', 'Data migrasi skripsi berhasil diimpor.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengimpor data: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        $user = Auth::user();
        if (!in_array($user->role, ['admin', 'kaprodi'])) {
            abort(403);
        }
        
        return Excel::download(new \App\Exports\MigrationTemplateExport, 'Template_Migrasi_Skripsi.xlsx');
    }

    public function unsubmittedStudents(Request $request)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['admin', 'kaprodi'])) {
            abort(403);
        }

        $search = $request->input('search');
        $entryYear = $request->input('entry_year');
        $semesterFilter = $request->input('semester_filter'); // 'all', 'critical', 'warning', 'normal'

        $allUnsubmitted = User::where('role', 'mahasiswa')
            ->whereDoesntHave('thesis')
            ->get();

        $totalUnsubmitted = $allUnsubmitted->count();
        $criticalCount = $allUnsubmitted->filter(fn($u) => $u->is_critical_semester)->count();
        $warningCount = $allUnsubmitted->filter(fn($u) => ($u->current_semester ?? 0) >= 7 && !$u->is_critical_semester)->count();
        $yearDistribution = $allUnsubmitted->whereNotNull('entry_year')->groupBy('entry_year')->map->count()->sortKeysDesc();

        $entryYears = User::where('role', 'mahasiswa')
            ->whereDoesntHave('thesis')
            ->whereNotNull('entry_year')
            ->distinct()
            ->orderBy('entry_year', 'desc')
            ->pluck('entry_year');

        $query = User::where('role', 'mahasiswa')
            ->whereDoesntHave('thesis')
            ->when($search, function ($q, $search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                       ->orWhere('identifier', 'like', "%{$search}%")
                       ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($entryYear, function ($q, $entryYear) {
                $q->where('entry_year', $entryYear);
            });

        if ($semesterFilter === 'critical') {
            $filteredIds = $allUnsubmitted->filter(fn($u) => $u->is_critical_semester)->pluck('id');
            $query->whereIn('id', $filteredIds);
        } elseif ($semesterFilter === 'warning') {
            $filteredIds = $allUnsubmitted->filter(fn($u) => ($u->current_semester ?? 0) >= 7 && !$u->is_critical_semester)->pluck('id');
            $query->whereIn('id', $filteredIds);
        } elseif ($semesterFilter === 'normal') {
            $filteredIds = $allUnsubmitted->filter(fn($u) => ($u->current_semester ?? 0) < 7)->pluck('id');
            $query->whereIn('id', $filteredIds);
        }

        $students = $query->orderBy('entry_year', 'asc')
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->appends($request->query());

        return view('theses.unsubmitted_students', compact(
            'students',
            'search',
            'entryYear',
            'semesterFilter',
            'entryYears',
            'totalUnsubmitted',
            'criticalCount',
            'warningCount',
            'yearDistribution'
        ));
    }

    public function exportUnsubmittedExcel(Request $request)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['admin', 'kaprodi'])) {
            abort(403);
        }

        $search = $request->input('search');
        $entryYear = $request->input('entry_year');
        $semesterFilter = $request->input('semester_filter');

        $fileName = 'Data_Mahasiswa_Belum_Mengajukan_' . ($entryYear ? 'Angkatan_' . $entryYear . '_' : '') . now()->format('Ymd') . '.xlsx';

        return Excel::download(new UnsubmittedStudentsExport($search, $entryYear, $semesterFilter), $fileName);
    }

    public function exportUnsubmittedPdf(Request $request)
    {
        $user = Auth::user();
        if (!in_array($user->role, ['admin', 'kaprodi'])) {
            abort(403);
        }

        $search = $request->input('search');
        $entryYear = $request->input('entry_year');
        $semesterFilter = $request->input('semester_filter');

        $query = User::where('role', 'mahasiswa')
            ->whereDoesntHave('thesis')
            ->when($search, function ($q, $search) {
                $q->where(function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%")
                       ->orWhere('identifier', 'like', "%{$search}%")
                       ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($entryYear, function ($q, $entryYear) {
                $q->where('entry_year', $entryYear);
            });

        $students = $query->orderBy('entry_year', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();

        if ($semesterFilter === 'critical') {
            $students = $students->filter(fn($u) => $u->is_critical_semester);
        } elseif ($semesterFilter === 'warning') {
            $students = $students->filter(fn($u) => ($u->current_semester ?? 0) >= 7 && !$u->is_critical_semester);
        } elseif ($semesterFilter === 'normal') {
            $students = $students->filter(fn($u) => ($u->current_semester ?? 0) < 7);
        }

        $kaprodi = User::where('role', 'kaprodi')->first() ?? User::where('role', 'admin')->first();

        $pdf = Pdf::loadView('theses.unsubmitted_students_pdf', compact('students', 'kaprodi', 'entryYear', 'semesterFilter'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('Data_Mahasiswa_Belum_Mengajukan_' . now()->format('Ymd') . '.pdf');
    }
}
