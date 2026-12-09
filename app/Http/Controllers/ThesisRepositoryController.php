<?php

namespace App\Http\Controllers;

use App\Models\ThesisRepository;
use App\Models\User;
use App\Exports\RepositoryTemplateExport;
use App\Exports\RepositoryCatalogExport;
use App\Imports\ThesisRepositoriesImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\UnsubRepositorySyncService;
use App\Services\OpenAlexService;
use App\Services\FasilkomJournalService;
use App\Services\GarudaJournalService;
use App\Services\DoajJournalService;
use App\Services\CrossrefJournalService;
use App\Services\JournalAiService;
use App\Services\BookRepositoryService;
use App\Models\Thesis;
use App\Models\FasilkomJournal;
use App\Models\JournalBookmark;
use App\Models\JournalBookmarkFolder;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class ThesisRepositoryController extends Controller
{
    public function exportExcel(Request $request)
    {
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
            abort(403, 'Akses ekspor katalog pustaka hanya diizinkan untuk Admin dan Kaprodi.');
        }

        $search = $request->input('search');
        $year = $request->input('year');
        $advisor = $request->input('advisor');
        $topic = $request->input('topic', 'all');

        $fileName = 'katalog-pustaka-' . ($year ? "angkatan-{$year}-" : '') . now()->format('Y-m-d') . '.xlsx';
        return Excel::download(new RepositoryCatalogExport($search, $year, $advisor, $topic), $fileName);
    }

    public function exportPdf(Request $request)
    {
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
            abort(403, 'Akses ekspor katalog pustaka hanya diizinkan untuk Admin dan Kaprodi.');
        }

        $search = $request->input('search');
        $year = $request->input('year');
        $advisor = $request->input('advisor');
        $topic = $request->input('topic', 'all');

        $query = ThesisRepository::query();

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('identifier', 'like', "%{$search}%")
                  ->orWhere('abstract', 'like', "%{$search}%")
                  ->orWhere('pembimbing1', 'like', "%{$search}%")
                  ->orWhere('pembimbing2', 'like', "%{$search}%");
            });
        }

        if ($year) {
            $query->where('year', $year);
        }

        if ($advisor) {
            $metaForPdf = $this->getCatalogMetadata();
            $this->applyAdvisorFilter($query, (string) $advisor, $metaForPdf['advisor_variants'][$advisor] ?? []);
        }

        if ($topic && $topic !== 'all') {
            $definitions = ThesisRepository::getTopicDefinitions();
            $topicKeywords = $definitions[$topic]['keywords'] ?? [$topic];

            $query->where(function($q) use ($topicKeywords) {
                foreach ($topicKeywords as $kw) {
                    $q->orWhere('title', 'like', "%{$kw}%")
                      ->orWhere('abstract', 'like', "%{$kw}%");
                }
            });
        }

        $repositories = $query->orderBy('year', 'desc')->orderBy('name', 'asc')->get();
        $kaprodi = User::where('role', 'kaprodi')->first() ?? User::where('role', 'admin')->first();

        $pdf = Pdf::loadView('repositories.pdf', compact('repositories', 'kaprodi', 'search', 'year', 'advisor', 'topic'));
        $pdf->setPaper('a4', 'landscape');

        $fileName = 'katalog-pustaka-' . ($year ? "angkatan-{$year}-" : '') . now()->format('Y-m-d') . '.pdf';
        return $pdf->download($fileName);
    }
    public function index(Request $request)
    {
        $search = $request->input('search');
        $year = $request->input('year');
        $advisor = $request->input('advisor');
        $topic = $request->input('topic', 'all');
        
        $query = ThesisRepository::query();

        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('identifier', 'like', "%{$search}%")
                  ->orWhere('abstract', 'like', "%{$search}%")
                  ->orWhere('pembimbing1', 'like', "%{$search}%")
                  ->orWhere('pembimbing2', 'like', "%{$search}%");
            });
        }

        if ($year) {
            $query->where('year', $year);
        }

        $meta = $this->getCatalogMetadata();

        if ($advisor) {
            // Match canonical name plus any merged typo/spelling variants
            $this->applyAdvisorFilter($query, (string) $advisor, $meta['advisor_variants'][$advisor] ?? []);
        }

        if ($topic && $topic !== 'all') {
            $definitions = ThesisRepository::getTopicDefinitions();
            $topicKeywords = $definitions[$topic]['keywords'] ?? [$topic];

            $query->where(function($q) use ($topicKeywords) {
                foreach ($topicKeywords as $kw) {
                    $q->orWhere('title', 'like', "%{$kw}%")
                      ->orWhere('abstract', 'like', "%{$kw}%");
                }
            });
        }

        $totalCount = ThesisRepository::count();
        $filteredCount = (clone $query)->count();
        $repositories = $query->orderBy('year', 'desc')->orderBy('name', 'asc')->paginate(12)->withQueryString();

        $years = $meta['years'];
        $advisors = $meta['advisors'];
        $minYear = $meta['minYear'];
        $maxYear = $meta['maxYear'];
        $yearRange = $meta['yearRange'];
        $topicStats = $meta['topicStats'];
        $topTopicLabel = $meta['topTopicLabel'];
        $topTopicCount = current($topicStats) ?: 0;

        $stats = [
            'total' => $totalCount,
            'year_range' => $yearRange,
            'total_years' => $years->count(),
            'total_advisors' => count($advisors),
            'top_topic' => $topTopicLabel,
            'top_topic_count' => $topTopicCount,
        ];

        $topics = [
            'all' => ['label' => 'Semua Topik', 'icon' => 'sparkles'],
            'web' => ['label' => 'Web App & SI', 'icon' => 'globe'],
            'mobile' => ['label' => 'Mobile / Android', 'icon' => 'device-mobile'],
            'ai' => ['label' => 'AI & Data Science', 'icon' => 'cpu-chip'],
            'spk' => ['label' => 'SPK / Keputusan', 'icon' => 'chart-bar'],
            'ui_ux' => ['label' => 'UI/UX & HCD', 'icon' => 'paint-brush'],
            'iot' => ['label' => 'IoT & Hardware', 'icon' => 'wifi'],
            'ecommerce' => ['label' => 'E-Commerce / POS', 'icon' => 'shopping-cart'],
        ];

        return view('repositories.index', compact(
            'repositories', 'search', 'year', 'advisor', 'topic', 'years', 'advisors', 'topics', 'totalCount', 'filteredCount', 'stats'
        ));
    }

    /**
     * Normalize and deduplicate advisors across repository records and active lecturers.
     */
    /**
     * Compile and cache catalog metadata and deduplicated advisor variants.
     */
    private function getCatalogMetadata(): array
    {
        return Cache::remember('repo_catalog_metadata_v2', 300, function () {
            $years = ThesisRepository::select('year')
                ->whereNotNull('year')
                ->where('year', '!=', '')
                ->distinct()
                ->orderBy('year', 'desc')
                ->pluck('year');

            $advisorData = $this->getNormalizedAdvisorsData();
            $advisors = $advisorData['advisors'];
            $advisor_variants = $advisorData['variants'];

            $minYear = $years->min();
            $maxYear = $years->max();
            $yearRange = ($minYear && $maxYear) ? ($minYear == $maxYear ? $minYear : "{$minYear} – {$maxYear}") : '-';

            $topicStats = [];
            $sampleRepos = ThesisRepository::select('title')->get();
            foreach ($sampleRepos as $r) {
                $badge = $r->topic_badge;
                $lbl = $badge['label'] ?? 'Lainnya';
                $topicStats[$lbl] = ($topicStats[$lbl] ?? 0) + 1;
            }
            arsort($topicStats);
            $topTopicLabel = key($topicStats) ?? 'Web App & SI';

            return compact('years', 'advisors', 'advisor_variants', 'minYear', 'maxYear', 'yearRange', 'topicStats', 'topTopicLabel');
        });
    }

    /**
     * Apply advisor filter matching canonical name and all merged spelling/typo variants.
     */
    private function applyAdvisorFilter($query, string $advisor, array $variants = []): void
    {
        $parsed = ThesisRepository::parseAdvisorName($advisor);
        $terms = array_merge($variants, [$parsed['base'], trim($advisor)]);
        $uniqueTerms = [];

        foreach ($terms as $term) {
            $cleanTerm = trim((string) $term);
            if ($cleanTerm !== '') {
                $uniqueTerms[strtolower($cleanTerm)] = $cleanTerm;
            }
        }

        $query->where(function ($q) use ($uniqueTerms) {
            foreach ($uniqueTerms as $term) {
                $q->orWhere('pembimbing1', 'like', "%{$term}%")
                  ->orWhere('pembimbing2', 'like', "%{$term}%");
            }
        });
    }

    /**
     * Normalize and deduplicate advisors across repository records and active lecturers.
     *
     * @return array{advisors: array<int, string>, variants: array<string, array<int, string>>}
     */
    private function getNormalizedAdvisorsData(): array
    {
        $p1 = ThesisRepository::whereNotNull('pembimbing1')->where('pembimbing1', '!=', '')->distinct()->pluck('pembimbing1');
        $p2 = ThesisRepository::whereNotNull('pembimbing2')->where('pembimbing2', '!=', '')->distinct()->pluck('pembimbing2');
        $dosenUsers = User::where('role', 'dosen')->pluck('name');

        $groups = [];

        // 1. Seed canonical registered lecturers first so official casing/degrees always take priority
        foreach ($dosenUsers as $dosenName) {
            $parsed = ThesisRepository::parseAdvisorName((string) $dosenName);
            $fuzzyKey = $parsed['fuzzy_key'];
            if (strlen($fuzzyKey) < 3) {
                continue;
            }

            $variants = [];
            if ($parsed['base'] !== '') {
                $variants[strtolower($parsed['base'])] = $parsed['base'];
            }

            $groups[$fuzzyKey] = [
                'label' => $parsed['cleaned'],
                'canonical' => true,
                'baseUpper' => false,
                'variants' => $variants,
            ];
        }

        $degreeMap = [
            'mt' => 'MT', 'm.t' => 'M.T', 'm.kom' => 'M.Kom', 'm.cs' => 'M.CS',
            'm.si' => 'M.Si', 'm.ak' => 'M.Ak', 'm.ap' => 'M.AP', 'm.sc' => 'M.Sc', 'm.pd' => 'M.Pd',
            's.kom' => 'S.Kom', 's.t' => 'S.T', 's.si' => 'S.Si', 's.sos' => 'S.Sos',
            's.pd' => 'S.Pd', 's.h' => 'S.H', 's.e' => 'S.E', 'sfc' => 'SFC', 'mcs' => 'MCS',
        ];

        // 2. Merge distinct advisor names from thesis repository rows
        foreach ($p1->concat($p2) as $raw) {
            $parsed = ThesisRepository::parseAdvisorName((string) $raw);
            $cleaned = $parsed['cleaned'];
            $fuzzyKey = $parsed['fuzzy_key'];

            if (strlen($cleaned) < 3 || strlen($fuzzyKey) < 3) {
                continue;
            }

            $targetKey = null;
            if (isset($groups[$fuzzyKey])) {
                $targetKey = $fuzzyKey;
            } elseif (strlen($fuzzyKey) >= 9) {
                foreach (array_keys($groups) as $existingKey) {
                    if (strlen($existingKey) >= 9
                        && abs(strlen($fuzzyKey) - strlen($existingKey)) <= 1
                        && levenshtein($fuzzyKey, $existingKey) <= 1
                    ) {
                        $targetKey = $existingKey;
                        break;
                    }
                }
            }

            $baseLetters = preg_replace('/[^a-zA-Z]/', '', $parsed['base']);
            $isBaseUpper = $baseLetters !== '' && ctype_upper($baseLetters);
            $formatted = $cleaned;
            if ($isBaseUpper) {
                $formatted = ucwords(strtolower($cleaned), " \t.");
                $formatted = preg_replace_callback(
                    '/\b(?:m\.kom|m\.cs|m\.si|m\.t|mt|m\.ak|m\.ap|m\.sc|m\.pd|s\.kom|s\.t|s\.si|s\.sos|s\.pd|s\.h|s\.e|sfc|mcs)\b/i',
                    fn ($m) => $degreeMap[strtolower($m[0])] ?? strtoupper($m[0]),
                    $formatted
                );
            }

            if ($targetKey === null) {
                $variants = [];
                if ($parsed['base'] !== '') {
                    $variants[strtolower($parsed['base'])] = $parsed['base'];
                }

                $groups[$fuzzyKey] = [
                    'label' => $formatted,
                    'canonical' => false,
                    'baseUpper' => $isBaseUpper,
                    'variants' => $variants,
                ];
                continue;
            }

            if ($parsed['base'] !== '') {
                $groups[$targetKey]['variants'][strtolower($parsed['base'])] = $parsed['base'];
            }

            if ($groups[$targetKey]['canonical']) {
                continue;
            }

            $existing = $groups[$targetKey]['label'];
            $existingUpper = $groups[$targetKey]['baseUpper'];
            $existingHasComma = str_contains($existing, ',');
            $formattedHasComma = str_contains($formatted, ',');

            if ($existingUpper && !$isBaseUpper && ($formattedHasComma || !$existingHasComma)) {
                $groups[$targetKey]['label'] = $formatted;
                $groups[$targetKey]['baseUpper'] = false;
            } elseif (!$existingHasComma && $formattedHasComma) {
                $groups[$targetKey]['label'] = $formatted;
                $groups[$targetKey]['baseUpper'] = $isBaseUpper;
            } elseif ($existingUpper === $isBaseUpper && $existingHasComma === $formattedHasComma && strlen($formatted) > strlen($existing)) {
                $groups[$targetKey]['label'] = $formatted;
            }
        }

        $advisors = array_map(fn (array $item) => $item['label'], $groups);
        natcasesort($advisors);

        $sortedAdvisors = array_values($advisors);
        $variantsMap = [];
        foreach ($groups as $item) {
            $variantsMap[$item['label']] = array_values($item['variants']);
        }

        return [
            'advisors' => $sortedAdvisors,
            'variants' => $variantsMap,
        ];
    }

    public function cleanAdvisorsData()
    {
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
            abort(403);
        }

        $repositories = ThesisRepository::all();
        $cleanedCount = 0;

        foreach ($repositories as $repo) {
            $p1 = $repo->pembimbing1 ? ThesisRepository::parseAdvisorName($repo->pembimbing1)['cleaned'] : null;
            $p2 = $repo->pembimbing2 ? ThesisRepository::parseAdvisorName($repo->pembimbing2)['cleaned'] : null;

            if ($p1 !== $repo->pembimbing1 || $p2 !== $repo->pembimbing2) {
                $repo->update([
                    'pembimbing1' => $p1,
                    'pembimbing2' => $p2,
                ]);
                $cleanedCount++;
            }
        }

        Cache::forget('repo_catalog_metadata');
        Cache::forget('repo_catalog_metadata_v2');

        return redirect()->route('repositories.index')->with('success', "Berhasil merapikan data pembimbing pada {$cleanedCount} arsip skripsi.");
    }

    public function fixYears()
    {
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
            abort(403);
        }

        $repositories = ThesisRepository::whereNotNull('identifier')->get();
        $updatedCount = 0;

        foreach ($repositories as $repo) {
            $extracted = ThesisRepository::extractYearFromIdentifier($repo->identifier);
            if ($extracted && (int) $repo->year !== $extracted) {
                $repo->year = $extracted;
                $repo->saveQuietly();
                $updatedCount++;
            }
        }

        Cache::forget('repo_catalog_metadata');
        Cache::forget('repo_catalog_metadata_v2');

        return redirect()->route('repositories.index')
            ->with('success', "Berhasil menyelaraskan tahun angkatan pada {$updatedCount} arsip skripsi berdasarkan NPM.");
    }

    public function createImport()
    {
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
            abort(403);
        }
        return view('repositories.import');
    }

    public function storeImport(Request $request)
    {
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
            abort(403);
        }

        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:5120',
        ]);

        try {
            Excel::import(new ThesisRepositoriesImport, $request->file('file'));
            Cache::forget('repo_catalog_metadata');
            Cache::forget('repo_catalog_metadata_v2');
            return redirect()->route('repositories.index')->with('success', 'Data repositori berhasil diimpor.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal mengimpor data: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
            abort(403);
        }
        return Excel::download(new RepositoryTemplateExport, 'Template_Repositori_Skripsi.xlsx');
    }

    public function syncPage($page)
    {
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $page = max(1, (int) $page);

        try {
            $opts = [
                "http" => [
                    "method" => "GET",
                    "header" => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36\r\n",
                    "timeout" => 15,
                    "ignore_errors" => true,
                ],
                "ssl" => [
                    "verify_peer" => false,
                    "verify_peer_name" => false,
                ]
            ];
            $context = stream_context_create($opts);
            $html = @file_get_contents("https://fasilkom.unsub.ac.id/penelitian-mahasiswa?page={$page}", false, $context);
            
            if (!$html) {
                return response()->json(['success' => false, 'message' => 'Gagal mengakses portal (Timeout)'], 500);
            }
            
            $dom = new \DOMDocument();
            @$dom->loadHTML($html);
            
            $xpath = new \DOMXPath($dom);
            
            // Find all table rows inside .sr-table tbody
            $rows = $xpath->query("//table[contains(@class, 'sr-table')]//tbody//tr");
            
            $count = 0;
            $newCount = 0;
            $duplicateCount = 0;
            
            foreach ($rows as $row) {
                // Name: .student-info-main
                $nameNode = $xpath->query(".//*[contains(@class, 'student-info-main')]", $row);
                $name = $nameNode->length > 0 ? trim($nameNode->item(0)->textContent) : null;
                
                // Meta: .student-meta
                $metaNode = $xpath->query(".//*[contains(@class, 'student-meta')]", $row);
                $npm = null;
                $year = null;
                if ($metaNode->length > 0) {
                    $metaText = $metaNode->item(0)->textContent;
                    if (preg_match('/NPM:\s*([A-Za-z0-9\.\-_]+)/i', $metaText, $matches)) {
                        $npm = $matches[1];
                    }
                    if (preg_match('/Angkatan\s*(\d{4})/i', $metaText, $matches)) {
                        $year = (int) $matches[1];
                    }
                }
                $extractedYear = ThesisRepository::extractYearFromIdentifier($npm);
                $year = $extractedYear ?: ($year ?: (int) date('Y'));
                
                // Title: .thesis-title-premium
                $titleNode = $xpath->query(".//*[contains(@class, 'thesis-title-premium')]", $row);
                $title = $titleNode->length > 0 ? trim($titleNode->item(0)->textContent) : null;
                
                // Supervisor: .supervisor-tag
                $supervisorNodes = $xpath->query(".//*[contains(@class, 'supervisor-tag')]", $row);
                $pembimbing1 = $supervisorNodes->length > 0 ? trim(preg_replace('/^\d+[\.\)]\s*/', '', $supervisorNodes->item(0)->textContent)) : null;
                $pembimbing2 = $supervisorNodes->length > 1 ? trim(preg_replace('/^\d+[\.\)]\s*/', '', $supervisorNodes->item(1)->textContent)) : null;
                
                if ($name && $title) {
                    $repo = ThesisRepository::updateOrCreate(
                        ['title' => $title, 'name' => $name],
                        [
                            'identifier' => $npm,
                            'year' => $year,
                            'pembimbing1' => $pembimbing1,
                            'pembimbing2' => $pembimbing2
                        ]
                    );

                    if ($repo->wasRecentlyCreated) {
                        $newCount++;
                    } else {
                        $duplicateCount++;
                    }
                    $count++;
                }
            }
            
            return response()->json([
                'success' => true,
                'count' => $count,
                'new_count' => $newCount,
                'duplicate_count' => $duplicateCount,
                'message' => "Halaman {$page} berhasil disinkronisasi."
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, ThesisRepository $repository)
    {
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'title' => 'required|string|max:500',
            'identifier' => 'nullable|string|max:50',
            'year' => 'nullable|integer|digits:4',
            'pembimbing1' => 'nullable|string|max:255',
            'pembimbing2' => 'nullable|string|max:255',
            'abstract' => 'nullable|string',
            'file_path' => 'nullable|string',
            'file_path_bab2' => 'nullable|string',
            'file_path_bab3' => 'nullable|string',
            'file_path_bab4' => 'nullable|string',
            'file_path_bab5' => 'nullable|string',
            'file_path_bab6' => 'nullable|string',
        ]);

        if (!empty($validated['pembimbing1'])) {
            $validated['pembimbing1'] = trim(preg_replace('/^\d+[\.\)]\s*/', '', $validated['pembimbing1']));
        }
        if (!empty($validated['pembimbing2'])) {
            $validated['pembimbing2'] = trim(preg_replace('/^\d+[\.\)]\s*/', '', $validated['pembimbing2']));
        }

        $repository->update($validated);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Data arsip skripsi berhasil diperbarui.',
                'repository' => $repository
            ]);
        }

        return redirect()->back()->with('success', 'Data arsip skripsi berhasil diperbarui.');
    }

    public function destroy(Request $request, ThesisRepository $repository)
    {
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
            abort(403);
        }

        $title = $repository->title;

        // Clean up any cached chapter PDFs for this repository from private & legacy public storage
        $chapterColumns = [
            1 => $repository->file_path,
            2 => $repository->file_path_bab2,
            3 => $repository->file_path_bab3,
            4 => $repository->file_path_bab4,
            5 => $repository->file_path_bab5,
            6 => $repository->file_path_bab6,
        ];
        foreach ($chapterColumns as $chapterNo => $pathValue) {
            if (empty($pathValue)) {
                continue;
            }
            if (str_starts_with($pathValue, 'http://') || str_starts_with($pathValue, 'https://')) {
                $relCache = "theses_cache/bab{$chapterNo}/" . md5($pathValue) . '.pdf';
                Storage::disk('local')->delete($relCache);
                Storage::disk('public')->delete($relCache);
            } elseif (str_starts_with($pathValue, 'theses_cache/') || str_starts_with($pathValue, 'repositories/')) {
                Storage::disk('local')->delete($pathValue);
                Storage::disk('public')->delete($pathValue);
            }
        }

        $repository->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Arsip skripsi berhasil dihapus.'
            ]);
        }

        return redirect()->back()->with('success', "Arsip '{$title}' berhasil dihapus dari pustaka.");
    }

    /**
     * Batch sync all completed/graduated theses from SIBIMA into repository catalog.
     */
    public function syncCompletedTheses(Request $request)
    {
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $completedTheses = Thesis::where('status', 'completed')
            ->with(['student', 'pembimbing1', 'pembimbing2', 'graduation', 'defenseApplication', 'defenseScheduleDetails.revisions'])
            ->get();

        $syncedCount = 0;
        foreach ($completedTheses as $thesis) {
            $repo = ThesisRepository::archiveFromThesis($thesis);
            if ($repo) {
                $syncedCount++;
            }
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'count' => $syncedCount,
                'message' => "{$syncedCount} skripsi mahasiswa lulus berhasil disinkronisasi ke katalog pustaka.",
            ]);
        }

        return redirect()->back()->with('success', "{$syncedCount} skripsi mahasiswa yang telah lulus berhasil disinkronisasi ke katalog pustaka.");
    }

    /**
     * Get summary info from UNSUB repository before sync.
     */
    public function unsubInfo(UnsubRepositorySyncService $service)
    {
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        try {
            $allDocs = $service->fetchDocuments();
            if (empty($allDocs)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghubungi API Repositori UNSUB atau endpoint tidak merespons.'
                ], 500);
            }

            $fasilkomDocs = $service->filterFasilkom($allDocs);
            $totalAll = count($allDocs);
            $totalFasilkom = count($fasilkomDocs);
            $ignoredCount = $totalAll - $totalFasilkom;

            return response()->json([
                'success' => true,
                'total_all' => $totalAll,
                'total_fasilkom' => $totalFasilkom,
                'ignored_count' => $ignoredCount,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Sync chunk of UNSUB repository documents.
     */
    public function syncUnsubChunk(Request $request, UnsubRepositorySyncService $service)
    {
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        // Prevent web timeout during PDF downloads
        if (function_exists('set_time_limit')) {
            @set_time_limit(120);
        }

        $offset = (int) $request->input('offset', 0);
        $limit = (int) $request->input('limit', 4);
        $downloadPdf = filter_var($request->input('download_pdf', true), FILTER_VALIDATE_BOOLEAN);

        try {
            $allDocs = $service->fetchDocuments();
            $fasilkomDocs = $service->filterFasilkom($allDocs);
            $totalFasilkom = count($fasilkomDocs);

            if ($offset >= $totalFasilkom) {
                return response()->json([
                    'success' => true,
                    'is_finished' => true,
                    'total' => $totalFasilkom,
                    'processed' => 0,
                    'created' => 0,
                    'enriched' => 0,
                    'has_bab1' => 0,
                    'has_bab2' => 0,
                    'has_bab3' => 0,
                    'has_bab4' => 0,
                    'has_bab5' => 0,
                    'has_bab6' => 0,
                    'next_offset' => $totalFasilkom,
                ]);
            }

            $chunk = array_slice($fasilkomDocs, $offset, $limit);
            $created = 0;
            $enriched = 0;
            $hasBab1 = 0;
            $hasBab2 = 0;
            $hasBab3 = 0;
            $hasBab4 = 0;
            $hasBab5 = 0;
            $hasBab6 = 0;
            $processed = 0;

            foreach ($chunk as $doc) {
                try {
                    $res = $service->syncDocument($doc, $downloadPdf);
                    if (($res['status'] ?? '') === 'created') {
                        $created++;
                    } elseif (($res['status'] ?? '') === 'enriched') {
                        $enriched++;
                    }
                    if (!empty($res['has_bab1'])) {
                        $hasBab1++;
                    }
                    if (!empty($res['has_bab2'])) {
                        $hasBab2++;
                    }
                    if (!empty($res['has_bab3'])) {
                        $hasBab3++;
                    }
                    if (!empty($res['has_bab4'])) {
                        $hasBab4++;
                    }
                    if (!empty($res['has_bab5'])) {
                        $hasBab5++;
                    }
                    if (!empty($res['has_bab6'])) {
                        $hasBab6++;
                    }
                } catch (\Throwable $itemErr) {
                    Log::warning('Individual doc sync error: ' . $itemErr->getMessage());
                }
                $processed++;
            }

            $nextOffset = $offset + $processed;
            $isFinished = ($nextOffset >= $totalFasilkom);

            return response()->json([
                'success' => true,
                'is_finished' => $isFinished,
                'total' => $totalFasilkom,
                'processed' => $processed,
                'created' => $created,
                'enriched' => $enriched,
                'has_bab1' => $hasBab1,
                'has_bab2' => $hasBab2,
                'has_bab3' => $hasBab3,
                'has_bab4' => $hasBab4,
                'has_bab5' => $hasBab5,
                'has_bab6' => $hasBab6,
                'next_offset' => $nextOffset,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Stream or redirect to a specific chapter PDF file.
     */
    protected function streamChapter(ThesisRepository $repository, int $chapterNumber, ?string $filePath)
    {
        $chapterLabel = "BAB {$chapterNumber}";
        if (empty($filePath)) {
            abort(404, "Naskah {$chapterLabel} belum tersedia untuk arsip skripsi ini.");
        }

        $safeFilename = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $repository->identifier ?: "BAB{$chapterNumber}") . "_BAB{$chapterNumber}.pdf";

        // 1. Check private local storage first, then legacy public disk fallback
        if (Storage::disk('local')->exists($filePath)) {
            $fullPath = Storage::disk('local')->path($filePath);

            $response = response()->file($fullPath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $safeFilename . '"',
            ]);
            $response->setPrivate();
            $response->setMaxAge(3600);

            return $response;
        }

        if (Storage::disk('public')->exists($filePath)) {
            $fullPath = Storage::disk('public')->path($filePath);

            $response = response()->file($fullPath, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $safeFilename . '"',
            ]);
            $response->setPrivate();
            $response->setMaxAge(3600);

            return $response;
        }

        // 2. If it's a remote URL (e.g. from UNSUB repository proxy)
        if (str_starts_with($filePath, 'http://') || str_starts_with($filePath, 'https://')) {
            if (!\App\Support\UrlSecurity::isSafeExternalUrl($filePath)) {
                abort(403, 'URL naskah eksternal tidak diizinkan oleh kebijakan keamanan.');
            }

            $cacheKey = md5($filePath);
            $cachedRelPath = "theses_cache/bab{$chapterNumber}/{$cacheKey}.pdf";

            if (Storage::disk('local')->exists($cachedRelPath)) {
                $cachedFullPath = Storage::disk('local')->path($cachedRelPath);

                $response = response()->file($cachedFullPath, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . $safeFilename . '"',
                ]);
                $response->setPrivate();
                $response->setMaxAge(3600);

                return $response;
            }

            // Proxy-stream and cache through SIBIMA backend onto private local storage
            try {
                $remoteRes = \App\Support\UrlSecurity::safeHttpGet($filePath, [
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                ], 25, 3);

                if ($remoteRes && $remoteRes->successful()) {
                    $body = $remoteRes->body();
                    if (str_starts_with($body, '%PDF')) {
                        Storage::disk('local')->put($cachedRelPath, $body);
                        $cachedFullPath = Storage::disk('local')->path($cachedRelPath);

                        $response = response()->file($cachedFullPath, [
                            'Content-Type' => 'application/pdf',
                            'Content-Disposition' => 'inline; filename="' . $safeFilename . '"',
                        ]);
                        $response->setPrivate();
                        $response->setMaxAge(3600);

                        return $response;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("Proxy stream error for repository {$repository->id} chapter {$chapterNumber}: " . $e->getMessage());
            }

            // Fallback: If streaming backend failed or timed out, redirect to remote URL
            return redirect()->away($filePath);
        }

        abort(404, "File naskah {$chapterLabel} tidak ditemukan di server penyimpanan.");
    }

    /**
     * Stream or redirect to BAB 1 PDF file.
     */
    public function streamBab1(ThesisRepository $repository)
    {
        return $this->streamChapter($repository, 1, $repository->file_path);
    }

    /**
     * Stream or redirect to BAB 2 PDF file.
     */
    public function streamBab2(ThesisRepository $repository)
    {
        return $this->streamChapter($repository, 2, $repository->file_path_bab2);
    }

    /**
     * Stream or redirect to BAB 3 PDF file.
     */
    public function streamBab3(ThesisRepository $repository)
    {
        return $this->streamChapter($repository, 3, $repository->file_path_bab3);
    }

    /**
     * Stream or redirect to BAB 4 PDF file.
     */
    public function streamBab4(ThesisRepository $repository)
    {
        return $this->streamChapter($repository, 4, $repository->file_path_bab4);
    }

    /**
     * Stream or redirect to BAB 5 PDF file.
     */
    public function streamBab5(ThesisRepository $repository)
    {
        return $this->streamChapter($repository, 5, $repository->file_path_bab5);
    }

    /**
     * Stream or redirect to BAB 6 PDF file.
     */
     public function streamBab6(ThesisRepository $repository)
     {
         return $this->streamChapter($repository, 6, $repository->file_path_bab6);
     }

    /**
     * Search and view academic open-access journals (OpenAlex, Jurnal GLOBAL FASILKOM, GARUDA/SINTA, DOAJ, and Crossref).
     */
    public function journals(
        Request $request, 
        OpenAlexService $openAlexService, 
        FasilkomJournalService $fasilkomService,
        GarudaJournalService $garudaService,
        DoajJournalService $doajService,
        CrossrefJournalService $crossrefService,
        JournalAiService $journalAiService
    ) {
        $query = $request->input('q', '');
        $page = max(1, (int) $request->input('page', 1));
        $yearFilter = $request->input('year_filter', 'all');
        $sort = $request->input('sort', 'relevance');
        $openAccessOnly = $request->boolean('oa_only', true);
        $source = $request->input('source', 'all');
        $author = $request->input('author', 'all');
        $sintaFilter = $request->input('sinta', 'all');
        $docType = $request->input('doc_type', 'all');

        $fasilkomTotalCount = FasilkomJournal::count();
        $fasilkomAuthors = $fasilkomService->getAuthorsList();
        $fasilkomTopAuthors = $fasilkomService->getTopAuthors(8);

        $results = [
            'success' => true,
            'count' => 0,
            'total_pages' => 0,
            'current_page' => 1,
            'per_page' => 12,
            'data' => [],
            'error' => null,
        ];

        if ($source === 'fasilkom') {
            // Source: FASILKOM UNSUB only (can browse even without query)
            $results = $fasilkomService->search($query, [
                'page' => $page,
                'per_page' => 12,
                'year_filter' => $yearFilter,
                'sort' => $sort,
                'author' => $author,
                'sinta_filter' => $sintaFilter,
                'doc_type' => $docType,
            ]);
        } elseif ($source === 'garuda') {
            // Source: GARUDA (Garba Rujukan Digital - Kemdiktisaintek / SINTA)
            if (trim($query) !== '') {
                $results = $garudaService->search($query, [
                    'page' => $page,
                    'year_filter' => $yearFilter,
                    'open_access_only' => $openAccessOnly,
                    'sinta_filter' => $sintaFilter,
                    'doc_type' => $docType,
                ]);
            }
        } elseif ($source === 'doaj') {
            // Source: DOAJ (Directory of Open Access Journals - 100% Free OA)
            if (trim($query) !== '') {
                $results = $doajService->search($query, [
                    'page' => $page,
                    'per_page' => 12,
                    'year_filter' => $yearFilter,
                    'sort' => $sort,
                    'doc_type' => $docType,
                ]);
            }
        } elseif ($source === 'crossref') {
            // Source: Crossref (DOI Official Registry)
            if (trim($query) !== '') {
                $results = $crossrefService->search($query, [
                    'page' => $page,
                    'per_page' => 12,
                    'year_filter' => $yearFilter,
                    'sort' => $sort,
                    'open_access_only' => $openAccessOnly,
                    'doc_type' => $docType,
                ]);
            }
        } elseif ($source === 'openalex') {
            // Source: OpenAlex only
            if (trim($query) !== '') {
                $results = $openAlexService->search($query, [
                    'page' => $page,
                    'per_page' => 12,
                    'year_filter' => $yearFilter,
                    'open_access_only' => $openAccessOnly,
                    'sort' => $sort,
                    'doc_type' => $docType,
                ]);
            }
        } else {
            // Source: All (FASILKOM + GARUDA + DOAJ + Crossref + OpenAlex)
            if (trim($query) !== '') {
                $isSintaFiltered = ($sintaFilter !== 'all' && !empty($sintaFilter));

                // 1. Fetch matching FASILKOM papers
                $fasilkomMatch = $fasilkomService->search($query, [
                    'page' => 1,
                    'per_page' => 4,
                    'year_filter' => $yearFilter,
                    'sort' => $sort,
                    'sinta_filter' => $sintaFilter,
                    'doc_type' => $docType,
                ]);

                // 2. Fetch GARUDA papers (National SINTA)
                $garudaResults = $garudaService->search($query, [
                    'page' => $page,
                    'year_filter' => $yearFilter,
                    'open_access_only' => $openAccessOnly,
                    'sinta_filter' => $sintaFilter,
                    'doc_type' => $docType,
                ]);

                // If SINTA filter is active, skip international sources (DOAJ, Crossref, OpenAlex) because they don't have SINTA
                $doajResults = ['count' => 0, 'data' => []];
                $crossrefResults = ['count' => 0, 'data' => []];
                $openAlexResults = ['count' => 0, 'data' => []];

                if (!$isSintaFiltered) {
                    // 3. Fetch DOAJ papers (Pure Open Access)
                    $doajResults = $doajService->search($query, [
                        'page' => $page,
                        'per_page' => 6,
                        'year_filter' => $yearFilter,
                        'sort' => $sort,
                        'doc_type' => $docType,
                    ]);

                    // 4. Fetch Crossref papers (DOI Registry)
                    $crossrefResults = $crossrefService->search($query, [
                        'page' => $page,
                        'per_page' => 6,
                        'year_filter' => $yearFilter,
                        'sort' => $sort,
                        'open_access_only' => $openAccessOnly,
                        'doc_type' => $docType,
                    ]);

                    // 5. Fetch OpenAlex papers (Global Academic)
                    $openAlexResults = $openAlexService->search($query, [
                        'page' => $page,
                        'per_page' => 6,
                        'year_filter' => $yearFilter,
                        'open_access_only' => $openAccessOnly,
                        'sort' => $sort,
                        'doc_type' => $docType,
                    ]);
                }

                $combinedData = [];
                // Prepend FASILKOM matches on first page
                if ($page === 1 && !empty($fasilkomMatch['data'])) {
                    $combinedData = array_merge($combinedData, $fasilkomMatch['data']);
                }
                // Add GARUDA national journals
                if (!empty($garudaResults['data'])) {
                    $combinedData = array_merge($combinedData, array_slice($garudaResults['data'], 0, 4));
                }
                // Add DOAJ open access journals
                if (!empty($doajResults['data'])) {
                    $combinedData = array_merge($combinedData, array_slice($doajResults['data'], 0, 4));
                }
                // Add Crossref DOI registry journals
                if (!empty($crossrefResults['data'])) {
                    $combinedData = array_merge($combinedData, array_slice($crossrefResults['data'], 0, 4));
                }
                // Add OpenAlex global journals
                if (!empty($openAlexResults['data'])) {
                    $combinedData = array_merge($combinedData, array_slice($openAlexResults['data'], 0, 4));
                }

                $totalCount = ($openAlexResults['count'] ?? 0) 
                    + ($garudaResults['count'] ?? 0) 
                    + ($doajResults['count'] ?? 0) 
                    + ($crossrefResults['count'] ?? 0) 
                    + ($fasilkomMatch['count'] ?? 0);

                $maxPages = max(
                    $openAlexResults['total_pages'] ?? 1, 
                    $garudaResults['total_pages'] ?? 1,
                    $doajResults['total_pages'] ?? 1,
                    $crossrefResults['total_pages'] ?? 1
                );

                $error = null;
                if (empty($combinedData)) {
                    $error = $doajResults['error'] ?? ($crossrefResults['error'] ?? ($garudaResults['error'] ?? ($openAlexResults['error'] ?? null)));
                }

                $results = [
                    'success' => true,
                    'count' => $totalCount,
                    'total_pages' => $maxPages,
                    'current_page' => $page,
                    'per_page' => 12,
                    'data' => $combinedData,
                    'error' => $error,
                    'fasilkom_count' => $fasilkomMatch['count'] ?? 0,
                    'garuda_count' => $garudaResults['count'] ?? 0,
                    'doaj_count' => $doajResults['count'] ?? 0,
                    'crossref_count' => $crossrefResults['count'] ?? 0,
                ];
            }
        }

        // Attach AI Quick Summary (TL;DR), Similar Paper Query, and Reference Manager Citations to results
        if (!empty($results['data']) && is_array($results['data'])) {
            foreach ($results['data'] as &$item) {
                $item['tldr'] = $journalAiService->generateTldr($item['abstract'] ?? null, $item['title'] ?? '');
                $item['similar_query'] = $journalAiService->extractSimilarQuery($item);

                if (!isset($item['citations']) || !is_array($item['citations'])) {
                    $item['citations'] = [];
                }
                $fasilkomCit = $journalAiService->generateFasilkomCitation($item);
                $item['citations']['fasilkom'] = $fasilkomCit['plain'];
                $item['citations']['fasilkom_html'] = $fasilkomCit['html'];
                $item['citations']['ris'] = $journalAiService->generateRis($item);
            }
            unset($item);
        }

        $userBookmarkIds = auth()->check()
            ? auth()->user()->journalBookmarks()->pluck('journal_identifier')->toArray()
            : [];
        $userBookmarkCount = count($userBookmarkIds);

        // Detect student thesis and generate smart keyword recommendation
        $userThesis = null;
        $thesisRecommendation = null;
        if (auth()->check() && auth()->user()->role === 'mahasiswa') {
            $userThesis = Thesis::where('student_id', auth()->id())->first();
            if ($userThesis && !empty($userThesis->display_title)) {
                $thesisRecommendation = $journalAiService->extractKeywords($userThesis->display_title);
            }
        }

        return view('repositories.journals', [
            'query' => $query,
            'results' => $results,
            'yearFilter' => $yearFilter,
            'sort' => $sort,
            'openAccessOnly' => $openAccessOnly,
            'source' => $source,
            'author' => $author,
            'sintaFilter' => $sintaFilter,
            'docType' => $docType,
            'fasilkomTotalCount' => $fasilkomTotalCount,
            'fasilkomAuthors' => $fasilkomAuthors,
            'fasilkomTopAuthors' => $fasilkomTopAuthors,
            'userBookmarkIds' => $userBookmarkIds,
            'userBookmarkCount' => $userBookmarkCount,
            'userThesis' => $userThesis,
            'thesisRecommendation' => $thesisRecommendation,
            'page' => $page,
        ]);
    }

    /**
     * Search and browse academic books & textbooks (Open Library, DOAB, Google Books) with Information Systems focus.
     */
    public function books(Request $request, BookRepositoryService $bookService)
    {
        $query = trim($request->input('q', ''));
        $topic = $request->input('topic', null);
        $source = $request->input('source', 'all');
        $access = $request->input('access', 'all');
        $page = max(1, (int) $request->input('page', 1));

        $topics = BookRepositoryService::getInformationSystemsTopics();
        $selectedTopic = !empty($topic) ? ($topics[$topic] ?? $topics['all_si']) : null;

        $hasSearch = ($query !== '' || !empty($topic));

        if ($hasSearch) {
            $effectiveTopic = $topic ?: 'all_si';
            $results = $bookService->search($query, [
                'topic' => $effectiveTopic,
                'source' => $source,
                'access' => $access,
                'page' => $page,
                'per_page' => 12,
            ]);
        } else {
            $results = [
                'success' => true,
                'count' => 0,
                'total_pages' => 0,
                'current_page' => 1,
                'per_page' => 12,
                'data' => [],
                'error' => null,
                'source' => $source,
            ];
        }

        $bookmarkedIdentifiers = [];
        if (auth()->check()) {
            $bookmarkedIdentifiers = auth()->user()->journalBookmarks()
                ->pluck('journal_identifier')
                ->toArray();
        }

        return view('repositories.books', compact(
            'results', 'topics', 'selectedTopic', 'topic', 'query', 'source', 'access', 'page', 'bookmarkedIdentifiers', 'hasSearch'
        ));
    }

    /**
     * View the student's saved journal bookmarks (Reading List).
     */
    public function bookmarks(Request $request)
    {
        $user = auth()->user();
        $query = trim($request->input('q', ''));
        $sourceFilter = $request->input('source', 'all');
        $rawFolder = (string) $request->input('folder', 'all');
        $folderFilter = ($rawFolder === 'all' || $rawFolder === 'uncategorized' || ctype_digit($rawFolder))
            ? $rawFolder
            : 'all';

        $bookmarkQuery = $user->journalBookmarks()->with('folder');

        if ($query !== '') {
            $bookmarkQuery->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                  ->orWhere('authors_string', 'like', "%{$query}%")
                  ->orWhere('venue', 'like', "%{$query}%")
                  ->orWhere('abstract', 'like', "%{$query}%")
                  ->orWhere('notes', 'like', "%{$query}%");
            });
        }

        if ($sourceFilter === 'books') {
            $bookmarkQuery->whereIn('source', ['openlibrary', 'doab', 'googlebooks', 'books']);
        } elseif ($sourceFilter !== 'all' && !empty($sourceFilter)) {
            $bookmarkQuery->where('source', $sourceFilter);
        }

        if ($folderFilter === 'uncategorized') {
            $bookmarkQuery->whereNull('folder_id');
        } elseif ($folderFilter !== 'all' && is_numeric($folderFilter)) {
            $bookmarkQuery->where('folder_id', (int) $folderFilter);
        }

        $totalBookmarksCount = $user->journalBookmarks()->count();
        $bookmarks = $bookmarkQuery->paginate(12)->withQueryString();

        // Folders list with counts
        $folders = $user->journalBookmarkFolders()->withCount('bookmarks')->get();
        $uncategorizedCount = $user->journalBookmarks()->whereNull('folder_id')->count();

        // Source counts for filter pills
        $sourceCounts = [
            'all' => $totalBookmarksCount,
            'books' => $user->journalBookmarks()->whereIn('source', ['openlibrary', 'doab', 'googlebooks', 'books'])->count(),
            'fasilkom' => $user->journalBookmarks()->where('source', 'fasilkom')->count(),
            'garuda' => $user->journalBookmarks()->where('source', 'garuda')->count(),
            'doaj' => $user->journalBookmarks()->where('source', 'doaj')->count(),
            'crossref' => $user->journalBookmarks()->where('source', 'crossref')->count(),
            'openalex' => $user->journalBookmarks()->where('source', 'openalex')->count(),
        ];

        return view('repositories.bookmarks', compact(
            'bookmarks', 'query', 'sourceFilter', 'folderFilter', 'totalBookmarksCount', 'sourceCounts', 'folders', 'uncategorizedCount'
        ));
    }

    /**
     * Toggle bookmark for a journal item (store or delete).
     */
    public function toggleBookmark(Request $request)
    {
        $user = auth()->user();
        $identifier = trim($request->input('journal_identifier', ''));

        if (empty($identifier)) {
            return response()->json([
                'success' => false,
                'message' => 'Identifier artikel jurnal tidak valid.',
            ], 422);
        }

        $existing = JournalBookmark::where('user_id', $user->id)
            ->where('journal_identifier', $identifier)
            ->first();

        if ($existing) {
            $existing->delete();
            $totalCount = $user->journalBookmarks()->count();

            return response()->json([
                'success' => true,
                'status' => 'removed',
                'is_bookmarked' => false,
                'message' => 'Artikel berhasil dihapus dari Daftar Bacaan Anda.',
                'total_bookmarks' => $totalCount,
            ]);
        }

        // Validate required fields when creating bookmark
        $request->validate([
            'title' => 'required|string|max:1000',
            'url' => 'nullable|url:http,https|max:2000',
            'landing_page_url' => 'nullable|url:http,https|max:2000',
            'pdf_url' => 'nullable|url:http,https|max:2000',
            'doi' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $doi = trim((string) $value);
                    if ($doi === '') {
                        return;
                    }
                    $scheme = strtolower((string) parse_url($doi, PHP_URL_SCHEME));
                    if ($scheme !== '') {
                        if (!in_array($scheme, ['http', 'https'], true) || filter_var($doi, FILTER_VALIDATE_URL) === false) {
                            $fail('Format tautan DOI tidak valid.');
                        }
                        return;
                    }
                    if (str_contains($doi, ':') || preg_match('/\s/', $doi)) {
                        $fail('Format DOI tidak valid.');
                    }
                },
            ],
        ]);

        $sanitizeHttpUrl = function (?string $raw): ?string {
            $val = trim((string) $raw);
            if ($val === '') {
                return null;
            }
            $scheme = strtolower((string) parse_url($val, PHP_URL_SCHEME));
            return (in_array($scheme, ['http', 'https'], true) && filter_var($val, FILTER_VALIDATE_URL) !== false) ? $val : null;
        };

        $bookmark = JournalBookmark::create([
            'user_id' => $user->id,
            'journal_identifier' => $identifier,
            'title' => $request->input('title'),
            'authors' => $request->input('authors', []),
            'authors_string' => $request->input('authors_string'),
            'year' => $request->filled('year') ? (int) $request->input('year') : null,
            'venue' => $request->input('venue'),
            'publisher' => $request->input('publisher'),
            'doi' => $request->filled('doi') ? trim((string) $request->input('doi')) : null,
            'url' => $sanitizeHttpUrl($request->input('landing_page_url') ?: $request->input('url')),
            'pdf_url' => $sanitizeHttpUrl($request->input('pdf_url')),
            'abstract' => $request->input('abstract'),
            'source' => $request->input('source', 'unknown'),
            'source_label' => $request->input('source_label'),
            'citations' => $request->input('citations', []),
            'notes' => $request->input('notes'),
        ]);

        $totalCount = $user->journalBookmarks()->count();

        return response()->json([
            'success' => true,
            'status' => 'added',
            'is_bookmarked' => true,
            'message' => 'Artikel berhasil disimpan ke Daftar Bacaan Anda.',
            'bookmark_id' => $bookmark->id,
            'total_bookmarks' => $totalCount,
        ]);
    }

    /**
     * Delete a journal bookmark.
     */
    public function destroyBookmark(JournalBookmark $bookmark)
    {
        if ($bookmark->user_id !== auth()->id()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $bookmark->delete();

        if (request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Artikel berhasil dihapus dari Daftar Bacaan.',
                'total_bookmarks' => auth()->user()->journalBookmarks()->count(),
            ]);
        }

        return redirect()->back()->with('success', 'Artikel berhasil dihapus dari Daftar Bacaan.');
    }

    /**
     * Update personal student notes on a bookmarked journal.
     */
    public function updateBookmarkNotes(Request $request, JournalBookmark $bookmark)
    {
        if ($bookmark->user_id !== auth()->id()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $notes = $request->input('notes', '');
        $bookmark->update(['notes' => $notes]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Catatan referensi skripsi berhasil diperbarui.',
                'notes' => $bookmark->notes,
            ]);
        }

        return redirect()->back()->with('success', 'Catatan referensi skripsi berhasil diperbarui.');
    }

    /**
     * Store a new bookmark folder.
     */
    public function storeFolder(Request $request)
    {
        $user = auth()->user();
        $request->validate([
            'name' => 'required|string|max:100',
            'color' => 'nullable|string|max:30',
            'description' => 'nullable|string|max:255',
        ]);

        $folder = JournalBookmarkFolder::create([
            'user_id' => $user->id,
            'name' => trim($request->input('name')),
            'color' => $request->input('color', 'orange'),
            'description' => $request->input('description'),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Folder \"{$folder->name}\" berhasil dibuat.",
            'folder' => $folder,
            'total_folders' => $user->journalBookmarkFolders()->count(),
        ]);
    }

    /**
     * Update an existing bookmark folder.
     */
    public function updateFolder(Request $request, JournalBookmarkFolder $folder)
    {
        if ($folder->user_id !== auth()->id()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $request->validate([
            'name' => 'required|string|max:100',
            'color' => 'nullable|string|max:30',
            'description' => 'nullable|string|max:255',
        ]);

        $folder->update([
            'name' => trim($request->input('name')),
            'color' => $request->input('color', $folder->color),
            'description' => $request->input('description', $folder->description),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Folder \"{$folder->name}\" berhasil diperbarui.",
            'folder' => $folder,
        ]);
    }

    /**
     * Delete a bookmark folder.
     * Note: Associated bookmarks will have their folder_id set to null automatically.
     */
    public function destroyFolder(JournalBookmarkFolder $folder)
    {
        if ($folder->user_id !== auth()->id()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $name = $folder->name;
        $folder->delete();

        return response()->json([
            'success' => true,
            'message' => "Folder \"{$name}\" berhasil dihapus. Artikel di dalamnya dipindahkan ke status Tanpa Folder.",
            'total_folders' => auth()->user()->journalBookmarkFolders()->count(),
        ]);
    }

    /**
     * Create the 5 official FASILKOM UNSUB thesis chapter template folders.
     */
    public function createTemplateFolders()
    {
        $user = auth()->user();
        $templates = [
            ['name' => 'BAB I PENDAHULUAN', 'color' => 'blue'],
            ['name' => 'BAB II LANDASAN TEORI', 'color' => 'indigo'],
            ['name' => 'BAB III OBJEK DAN METODOLOGI PENELITIAN', 'color' => 'emerald'],
            ['name' => 'BAB IV HASIL DAN PEMBAHASAN', 'color' => 'orange'],
            ['name' => 'BAB V PENUTUP', 'color' => 'purple'],
        ];

        $createdCount = 0;
        foreach ($templates as $t) {
            $exists = JournalBookmarkFolder::where('user_id', $user->id)
                ->where('name', $t['name'])
                ->exists();
            if (!$exists) {
                JournalBookmarkFolder::create([
                    'user_id' => $user->id,
                    'name' => $t['name'],
                    'color' => $t['color'],
                ]);
                $createdCount++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => $createdCount > 0 
                ? "Berhasil membuat {$createdCount} folder template Bab Skripsi (BAB I - BAB V)." 
                : 'Folder template Bab Skripsi (BAB I - BAB V) sudah tersedia.',
            'folders' => $user->journalBookmarkFolders()->withCount('bookmarks')->get(),
        ]);
    }

    /**
     * Assign / move a bookmark to a folder.
     */
    public function assignBookmarkFolder(Request $request, JournalBookmark $bookmark)
    {
        if ($bookmark->user_id !== auth()->id()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $folderId = $request->input('folder_id');
        if ($folderId !== null && $folderId !== '' && $folderId !== 'none') {
            $folder = JournalBookmarkFolder::where('id', $folderId)
                ->where('user_id', auth()->id())
                ->first();
            if (!$folder) {
                return response()->json(['success' => false, 'message' => 'Folder tidak ditemukan.'], 404);
            }
            $folderId = $folder->id;
        } else {
            $folderId = null;
        }

        $bookmark->update(['folder_id' => $folderId]);
        $bookmark->load('folder');

        return response()->json([
            'success' => true,
            'message' => $folderId ? "Artikel dipindahkan ke \"{$bookmark->folder->name}\"." : 'Artikel dipindahkan ke status Tanpa Folder.',
            'folder_id' => $folderId,
            'folder_name' => $bookmark->folder?->name,
            'folder_color' => $bookmark->folder?->color ?: 'orange',
        ]);
    }

    /**
     * Export / compile all citations for current filter or folder.
     */
    public function exportCitations(Request $request)
    {
        $user = auth()->user();
        $query = trim($request->input('q', ''));
        $sourceFilter = $request->input('source', 'all');
        $rawFolder = (string) $request->input('folder', 'all');
        $folderFilter = ($rawFolder === 'all' || $rawFolder === 'uncategorized' || ctype_digit($rawFolder))
            ? $rawFolder
            : 'all';

        $bookmarkQuery = $user->journalBookmarks();

        if ($query !== '') {
            $bookmarkQuery->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                  ->orWhere('authors_string', 'like', "%{$query}%")
                  ->orWhere('venue', 'like', "%{$query}%")
                  ->orWhere('abstract', 'like', "%{$query}%")
                  ->orWhere('notes', 'like', "%{$query}%");
            });
        }

        if ($sourceFilter !== 'all' && !empty($sourceFilter)) {
            $bookmarkQuery->where('source', $sourceFilter);
        }

        if ($folderFilter === 'uncategorized') {
            $bookmarkQuery->whereNull('folder_id');
        } elseif ($folderFilter !== 'all' && is_numeric($folderFilter)) {
            $bookmarkQuery->where('folder_id', (int) $folderFilter);
        }

        $bookmarks = $bookmarkQuery->get();

        $apaList = [];
        $ieeeList = [];
        $bibtexList = [];
        $fasilkomList = [];
        $risList = [];

        $aiService = app(\App\Services\JournalAiService::class);

        foreach ($bookmarks as $index => $b) {
            $itemArray = [
                'title' => $b->title,
                'authors' => $b->authors ?: [],
                'authors_string' => $b->authors_string,
                'year' => $b->year,
                'venue' => $b->venue,
                'doi' => $b->doi,
                'landing_page_url' => $b->landing_page_url,
                'pdf_url' => $b->pdf_url,
                'abstract' => $b->abstract,
                'publisher' => $b->publisher,
            ];

            $c = $b->citations ?: [];
            if (!empty($c['apa'])) {
                $apaList[] = $c['apa'];
            } else {
                $apaList[] = "{$b->authors_string} ({$b->year}). {$b->title}. " . ($b->venue ? "{$b->venue}. " : '') . ($b->doi ?: $b->url);
            }

            if (!empty($c['ieee'])) {
                $ieeeList[] = "[" . ($index + 1) . "] " . $c['ieee'];
            } else {
                $ieeeList[] = "[" . ($index + 1) . "] {$b->authors_string}, \"{$b->title},\" " . ($b->venue ? "in {$b->venue}, " : '') . "{$b->year}.";
            }

            if (!empty($c['bibtex'])) {
                $bibtexList[] = $c['bibtex'];
            }

            if (!empty($c['fasilkom'])) {
                $fasilkomList[] = "[" . ($index + 1) . "] " . $c['fasilkom'];
            } else {
                $fCit = $aiService->generateFasilkomCitation($itemArray);
                $fasilkomList[] = "[" . ($index + 1) . "] " . $fCit['plain'];
            }

            if (!empty($c['ris'])) {
                $risList[] = $c['ris'];
            } else {
                $risList[] = $aiService->generateRis($itemArray);
            }
        }

        return response()->json([
            'success' => true,
            'count' => $bookmarks->count(),
            'fasilkom' => implode("\n\n", $fasilkomList),
            'apa' => implode("\n\n", $apaList),
            'ieee' => implode("\n\n", $ieeeList),
            'bibtex' => implode("\n\n", $bibtexList),
            'ris' => implode("\r\n\r\n", $risList),
        ]);
    }

    /**
     * Harvest and synchronize articles from Jurnal GLOBAL FASILKOM via OAI-PMH.
     */
    public function syncFasilkomJournals(FasilkomJournalService $service)
    {
        if (!auth()->check() || !in_array(auth()->user()->role, ['admin', 'kaprodi'])) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin dan Kaprodi yang memiliki hak akses untuk menyinkronkan data jurnal.',
            ], 403);
        }

        try {
            $result = $service->harvestAll();

            // Invalidate cached author list so new authors appear immediately in filter
            \Illuminate\Support\Facades\Cache::forget('fasilkom_journal_authors_list');

            $totalInDb = \App\Models\FasilkomJournal::count();

            if (!empty($result['errors']) && $result['saved'] === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal terhubung dengan server OJS FASILKOM: ' . implode(', ', $result['errors']),
                ], 500);
            }

            return response()->json([
                'success' => true,
                'message' => "Sinkronisasi OJS berhasil! Sebanyak {$result['saved']} artikel telah diperbarui dari ejournal.unsub.ac.id (Total saat ini: {$totalInDb} artikel).",
                'saved' => $result['saved'],
                'total' => $totalInDb,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('syncFasilkomJournals error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan internal saat memproses sinkronisasi jurnal.',
            ], 500);
        }
    }

    /**
     * Display monitoring dashboard of civitas (lecturers and students) who saved catalog bookmarks.
     * Accessible by Admin and Kaprodi only.
     */
    public function monitoring(Request $request)
    {
        if (!auth()->check() || !in_array(auth()->user()->role, ['admin', 'kaprodi'])) {
            abort(403, 'Akses monitoring pustaka hanya diizinkan untuk Admin dan Kaprodi.');
        }

        $search = trim($request->input('q', $request->input('search', '')));
        $roleFilter = $request->input('role', 'all');
        $sortBy = $request->input('sort', 'most_bookmarks');

        // Summary Statistics (KPI)
        $totalMahasiswaWithBookmarks = User::where('role', 'mahasiswa')
            ->whereHas('journalBookmarks')
            ->count();

        $totalDosenWithBookmarks = User::where('role', 'dosen')
            ->whereHas('journalBookmarks')
            ->count();

        $totalBookmarks = JournalBookmark::count();
        $totalFolders = JournalBookmarkFolder::count();

        $topSources = JournalBookmark::selectRaw('source, count(*) as count')
            ->whereNotNull('source')
            ->groupBy('source')
            ->orderByDesc('count')
            ->limit(5)
            ->pluck('count', 'source')
            ->toArray();

        // Query civitas users who have saved bookmarks
        $userQuery = User::query()
            ->whereHas('journalBookmarks')
            ->withCount([
                'journalBookmarks as bookmarks_count',
                'journalBookmarkFolders as folders_count',
            ])
            ->addSelect([
                'last_bookmarked_at' => JournalBookmark::select('created_at')
                    ->whereColumn('user_id', 'users.id')
                    ->latest()
                    ->limit(1),
            ])
            ->with(['thesis.pembimbing1', 'thesis.pembimbing2']);

        // Role filter
        if (in_array($roleFilter, ['mahasiswa', 'dosen'])) {
            $userQuery->where('role', $roleFilter);
        }

        // Search filter (name, identifier, email, or student's thesis title)
        if (!empty($search)) {
            $userQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('identifier', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('thesis', function ($tq) use ($search) {
                      $tq->where('judul', 'like', "%{$search}%");
                  });
            });
        }

        // Sorting
        switch ($sortBy) {
            case 'latest':
                $userQuery->orderByDesc('last_bookmarked_at');
                break;
            case 'name_asc':
                $userQuery->orderBy('name', 'asc');
                break;
            case 'name_desc':
                $userQuery->orderBy('name', 'desc');
                break;
            case 'most_folders':
                $userQuery->orderByDesc('folders_count')->orderByDesc('bookmarks_count');
                break;
            case 'most_bookmarks':
            default:
                $userQuery->orderByDesc('bookmarks_count')->orderByDesc('last_bookmarked_at');
                break;
        }

        $users = $userQuery->paginate(12)->withQueryString();

        return view('repositories.monitoring', compact(
            'users',
            'search',
            'roleFilter',
            'sortBy',
            'totalMahasiswaWithBookmarks',
            'totalDosenWithBookmarks',
            'totalBookmarks',
            'totalFolders',
            'topSources'
        ));
    }

    /**
     * Get detailed collection of a specific civitas user (JSON for modal / inspector).
     */
    public function userCollection(User $user, Request $request)
    {
        if (!auth()->check() || !in_array(auth()->user()->role, ['admin', 'kaprodi'])) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized.',
            ], 403);
        }

        $folderFilter = $request->input('folder_id');
        $sourceFilter = $request->input('source');
        $queryFilter = trim($request->input('q', ''));

        // Load folders for this user with bookmark count
        $folders = JournalBookmarkFolder::where('user_id', $user->id)
            ->withCount('bookmarks')
            ->orderBy('name')
            ->get();

        $unassignedCount = JournalBookmark::where('user_id', $user->id)
            ->whereNull('folder_id')
            ->count();

        // Query bookmarks
        $bookmarksQuery = JournalBookmark::where('user_id', $user->id)
            ->with('folder')
            ->latest();

        if ($folderFilter !== null && $folderFilter !== '') {
            if ($folderFilter === 'unassigned') {
                $bookmarksQuery->whereNull('folder_id');
            } else {
                $bookmarksQuery->where('folder_id', $folderFilter);
            }
        }

        if (!empty($sourceFilter)) {
            $bookmarksQuery->where('source', $sourceFilter);
        }

        if (!empty($queryFilter)) {
            $bookmarksQuery->where(function ($q) use ($queryFilter) {
                $q->where('title', 'like', "%{$queryFilter}%")
                  ->orWhere('venue', 'like', "%{$queryFilter}%")
                  ->orWhere('publisher', 'like', "%{$queryFilter}%")
                  ->orWhere('authors_string', 'like', "%{$queryFilter}%")
                  ->orWhere('notes', 'like', "%{$queryFilter}%");
            });
        }

        $bookmarks = $bookmarksQuery->get()->map(function ($bm) {
            $authorsText = $bm->authors_string;
            if (empty($authorsText) && is_array($bm->authors)) {
                $authorsText = implode(', ', array_slice($bm->authors, 0, 3));
                if (count($bm->authors) > 3) {
                    $authorsText .= ' et al.';
                }
            }

            $safeHttp = function (?string $raw): ?string {
                $val = trim((string) $raw);
                if ($val === '') {
                    return null;
                }
                $scheme = strtolower((string) parse_url($val, PHP_URL_SCHEME));
                return (in_array($scheme, ['http', 'https'], true) && filter_var($val, FILTER_VALIDATE_URL) !== false) ? $val : null;
            };
            $safeDoi = null;
            if (filled($bm->doi)) {
                $doiVal = trim((string) $bm->doi);
                $doiScheme = strtolower((string) parse_url($doiVal, PHP_URL_SCHEME));
                if ($doiScheme === '' && !str_contains($doiVal, ':') && !preg_match('/\s/', $doiVal)) {
                    $safeDoi = $doiVal;
                } elseif (in_array($doiScheme, ['http', 'https'], true) && filter_var($doiVal, FILTER_VALIDATE_URL) !== false) {
                    $safeDoi = $doiVal;
                }
            }

            return [
                'id' => $bm->id,
                'title' => $bm->title,
                'authors' => $authorsText ?: 'Penulis Tidak Diketahui',
                'year' => $bm->year,
                'venue' => $bm->venue,
                'publisher' => $bm->publisher,
                'doi' => $safeDoi,
                'url' => $safeHttp($bm->url),
                'pdf_url' => $safeHttp($bm->pdf_url),
                'source' => $bm->source,
                'source_label' => $bm->clean_source_label ?? ucfirst($bm->source),
                'notes' => $bm->notes,
                'folder' => $bm->folder ? [
                    'id' => $bm->folder->id,
                    'name' => $bm->folder->name,
                    'color' => $bm->folder->color ?? '#6366f1',
                ] : null,
                'date_formatted' => $bm->created_at ? $bm->created_at->translatedFormat('d M Y, H:i') : '-',
                'time_ago' => $bm->created_at ? $bm->created_at->diffForHumans() : '-',
            ];
        });

        // User thesis details if mahasiswa
        $thesis = null;
        if ($user->role === 'mahasiswa') {
            $userThesis = $user->thesis()->with(['pembimbing1', 'pembimbing2'])->first();
            if ($userThesis) {
                $thesis = [
                    'id' => $userThesis->id,
                    'judul' => $userThesis->judul,
                    'status' => $userThesis->status,
                    'pembimbing1' => $userThesis->pembimbing1?->name,
                    'pembimbing2' => $userThesis->pembimbing2?->name,
                ];
            }
        }

        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'identifier' => $user->identifier,
                'role' => $user->role,
                'avatar_url' => $user->avatar_url,
                'thesis' => $thesis,
            ],
            'total_bookmarks' => $user->journalBookmarks()->count(),
            'folders' => $folders,
            'unassigned_count' => $unassignedCount,
            'bookmarks' => $bookmarks,
        ]);
    }
}


