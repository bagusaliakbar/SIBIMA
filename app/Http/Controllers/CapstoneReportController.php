<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\CapstoneLecturer;
use App\Models\CapstoneProject;
use App\Models\CapstoneReportSection;
use App\Models\CapstoneStudentPlot;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;

class CapstoneReportController extends Controller
{
    private function ensureModuleAccess(): User
    {
        $user = Auth::user();
        $allowedRoles = config('modules.items.capstone.roles', ['mahasiswa', 'dosen', 'kaprodi', 'admin']);
        if (!$user || !in_array($user->role, $allowedRoles, true)) {
            abort(403, 'Anda tidak memiliki akses ke modul Bimbingan Capstone Project.');
        }

        if ($user->role === 'mahasiswa' && !$user->isCapstoneEligible()) {
            throw new HttpResponseException(
                redirect()->route('portal.index')->with('capstone_locked', true)
            );
        }

        if ($user->role === 'dosen' && !$user->isCapstoneEligible()) {
            throw new HttpResponseException(
                redirect()->route('portal.index')->with('capstone_locked', true)
            );
        }

        return $user;
    }

    private function isManager(User $user): bool
    {
        return in_array($user->role, ['admin', 'kaprodi'], true);
    }

    private function isProjectMember(User $user, CapstoneProject $project): bool
    {
        if ($user->role !== 'mahasiswa') {
            return false;
        }

        $members = $project->relationLoaded('members') ? $project->members : $project->members()->get();

        return $members->contains(fn($m) => (int) $m->student_id === (int) $user->id);
    }

    private function ensureProjectAccess(User $user, CapstoneProject $project): void
    {
        if ($this->isManager($user) || $user->role === 'dosen') {
            return;
        }

        if ($this->isProjectMember($user, $project)) {
            return;
        }

        abort(403, 'Anda tidak memiliki akses ke laporan proyek kelompok lain.');
    }

    private function sanitizeHtml(?string $html): string
    {
        $raw = trim((string) $html);
        if ($raw === '') {
            return '';
        }

        $allowedTags = [
            'h1',
            'h2',
            'h3',
            'h4',
            'p',
            'br',
            'strong',
            'b',
            'em',
            'i',
            'u',
            's',
            'del',
            'sub',
            'sup',
            'mark',
            'ul',
            'ol',
            'li',
            'table',
            'colgroup',
            'col',
            'caption',
            'thead',
            'tbody',
            'tr',
            'th',
            'td',
            'pre',
            'code',
            'blockquote',
            'img',
            'figure',
            'figcaption',
            'a',
            'hr',
            'div',
            'span',
        ];
        $allowedFigureClasses = ['capstone-figure', 'image', 'align-left', 'align-center', 'align-right', 'w-25', 'w-50', 'w-75', 'w-100'];
        $allowedAlignClasses = ['text-left', 'text-center', 'text-right', 'text-justify'];
        $allowedFontClasses = ['font-tnr', 'font-arial', 'font-mono'];
        $allowedSizeClasses = ['fs-9', 'fs-10', 'fs-11', 'fs-12', 'fs-13', 'fs-14', 'fs-16', 'fs-18', 'fs-20', 'fs-24'];
        $allowedLhClasses = ['lh-10', 'lh-115', 'lh-15', 'lh-20'];
        $allowedColorClasses = ['tc-slate', 'tc-red', 'tc-blue', 'tc-green', 'tc-orange'];
        $allowedInlineStyleClasses = array_merge($allowedFontClasses, $allowedSizeClasses, $allowedColorClasses);
        $allowedBlockStyleClasses = array_merge($allowedAlignClasses, $allowedLhClasses, $allowedInlineStyleClasses);
        $alignableTags = ['p', 'h1', 'h2', 'h3', 'h4', 'blockquote', 'li', 'div'];
        $dropWithContent = ['script', 'iframe', 'object', 'embed', 'style', 'link', 'meta', 'form', 'input', 'button', 'textarea', 'select', 'svg'];

        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><body><div id="__root__">' . $raw . '</div></body></html>';
        $dom->loadHTML('<?xml encoding="UTF-8">' . $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('__root__');
        if (!$root) {
            return strip_tags($raw, '<p><br><strong><em><u><s><del><sub><sup><mark><ul><ol><li><h2><h3><h4><table><thead><tbody><tr><th><td><pre><code><blockquote><figure><figcaption><hr><img><a><span>');
        }

        $cleanNode = function (\DOMNode $node) use (&$cleanNode, $allowedTags, $allowedFigureClasses, $allowedAlignClasses, $allowedInlineStyleClasses, $allowedBlockStyleClasses, $alignableTags, $dropWithContent, $dom): void {
            if (!$node->hasChildNodes()) {
                return;
            }

            $children = [];
            foreach ($node->childNodes as $child) {
                $children[] = $child;
            }

            foreach ($children as $child) {
                if ($child instanceof \DOMElement) {
                    $tag = strtolower($child->tagName);

                    if (in_array($tag, $dropWithContent, true)) {
                        $node->removeChild($child);
                        continue;
                    }

                    $cleanNode($child);

                    if (!in_array($tag, $allowedTags, true)) {
                        while ($child->firstChild) {
                            $node->insertBefore($child->firstChild, $child);
                        }
                        $node->removeChild($child);
                        continue;
                    }

                    $attrsToRemove = [];
                    $filteredFigureClasses = null;
                    $filteredBlockClasses = [];
                    $filteredInlineClasses = [];
                    $styleAlign = null;
                    $safeStyle = '';
                    $styleTags = ['p', 'h1', 'h2', 'h3', 'h4', 'blockquote', 'li', 'div', 'span', 'td', 'th', 'table', 'col', 'figure', 'figcaption', 'img'];
                    foreach ($child->attributes as $attr) {
                        $name = strtolower($attr->name);
                        $value = trim($attr->value);

                        if (str_starts_with($name, 'on')) {
                            $attrsToRemove[] = $attr->name;
                            continue;
                        }

                        if ($name === 'style' && in_array($tag, $styleTags, true)) {
                            $safeStyle = $this->sanitizeInlineStyle($value);
                            if (in_array($tag, $alignableTags, true) && preg_match('/text-align\s*:\s*(left|center|right|justify)\b/i', $value, $am)) {
                                $styleAlign = 'text-' . strtolower($am[1]);
                            }
                            $attrsToRemove[] = $attr->name;
                            continue;
                        }

                        if ($tag === 'a') {
                            if (!in_array($name, ['href', 'title', 'target', 'rel'], true)) {
                                $attrsToRemove[] = $attr->name;
                            } elseif ($name === 'href' && !preg_match('/^(https?:\/\/|mailto:|\/)/i', $value)) {
                                $attrsToRemove[] = $attr->name;
                            }
                        } elseif ($tag === 'img') {
                            if (!in_array($name, ['src', 'alt', 'title', 'width', 'height'], true)) {
                                $attrsToRemove[] = $attr->name;
                            } elseif ($name === 'src' && !preg_match('/^(https?:\/\/|\/)/i', $value)) {
                                $attrsToRemove[] = $attr->name;
                            }
                        } elseif ($tag === 'figure') {
                            if ($name !== 'class') {
                                $attrsToRemove[] = $attr->name;
                            } else {
                                $tokens = preg_split('/\s+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                                $safeTokens = array_values(array_unique(array_intersect($tokens, $allowedFigureClasses)));
                                if (!empty($safeTokens)) {
                                    if (!in_array('capstone-figure', $safeTokens, true) && !in_array('image', $safeTokens, true)) {
                                        array_unshift($safeTokens, 'capstone-figure');
                                    }
                                    $filteredFigureClasses = implode(' ', $safeTokens);
                                } else {
                                    $attrsToRemove[] = $attr->name;
                                }
                            }
                        } elseif (in_array($tag, $alignableTags, true)) {
                            if ($name === 'class') {
                                $tokens = preg_split('/\s+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                                foreach ($tokens as $tok) {
                                    if (in_array($tok, $allowedBlockStyleClasses, true) && !in_array($tok, $filteredBlockClasses, true)) {
                                        $filteredBlockClasses[] = $tok;
                                    }
                                }
                            }
                            $attrsToRemove[] = $attr->name;
                        } elseif ($tag === 'span') {
                            if ($name === 'class') {
                                $tokens = preg_split('/\s+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                                foreach ($tokens as $tok) {
                                    if (in_array($tok, $allowedInlineStyleClasses, true) && !in_array($tok, $filteredInlineClasses, true)) {
                                        $filteredInlineClasses[] = $tok;
                                    }
                                }
                            }
                            $attrsToRemove[] = $attr->name;
                        } elseif ($tag === 'th' || $tag === 'td') {
                            if ($name === 'class') {
                                $tokens = preg_split('/\s+/', $value, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                                foreach ($tokens as $tok) {
                                    if (in_array($tok, $allowedBlockStyleClasses, true) && !in_array($tok, $filteredInlineClasses, true)) {
                                        $filteredInlineClasses[] = $tok;
                                    }
                                }
                                $attrsToRemove[] = $attr->name;
                            } elseif (!in_array($name, ['colspan', 'rowspan'], true)) {
                                $attrsToRemove[] = $attr->name;
                            }
                        } elseif ($tag === 'table') {
                            if (!in_array($name, ['border', 'cellpadding', 'cellspacing'], true)) {
                                $attrsToRemove[] = $attr->name;
                            }
                        } else {
                            $attrsToRemove[] = $attr->name;
                        }
                    }

                    foreach ($attrsToRemove as $attrName) {
                        $child->removeAttribute($attrName);
                    }

                    if ($safeStyle !== '') {
                        $child->setAttribute('style', $safeStyle);
                    }

                    if ($tag === 'figure' && $filteredFigureClasses !== null) {
                        $child->setAttribute('class', $filteredFigureClasses);
                    }

                    if (in_array($tag, $alignableTags, true)) {
                        $hasAlign = count(array_intersect($filteredBlockClasses, $allowedAlignClasses)) > 0;
                        if (!$hasAlign && $styleAlign !== null) {
                            $filteredBlockClasses[] = $styleAlign;
                        }
                        if (!empty($filteredBlockClasses)) {
                            $child->setAttribute('class', implode(' ', $filteredBlockClasses));
                        }
                    }

                    if (in_array($tag, ['span', 'td', 'th'], true) && !empty($filteredInlineClasses)) {
                        $child->setAttribute('class', implode(' ', $filteredInlineClasses));
                    }

                    if ($tag === 'a' && $child->hasAttribute('href')) {
                        $child->setAttribute('rel', 'noopener noreferrer');
                    }
                } elseif ($child instanceof \DOMComment) {
                    $node->removeChild($child);
                }
            }
        };

        $cleanNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private function sanitizeInlineStyle(string $style): string
    {
        $declarations = explode(';', $style);
        $safe = [];

        foreach ($declarations as $decl) {
            if (!str_contains($decl, ':')) {
                continue;
            }
            [$prop, $val] = explode(':', $decl, 2);
            $prop = strtolower(trim($prop));
            $val = trim($val);

            if ($val === '' || preg_match('/(url\s*\(|expression\s*\(|javascript:|@import|<|>)/i', $val)) {
                continue;
            }

            $valid = match ($prop) {
                'text-align' => (bool) preg_match('/^(left|center|right|justify)$/i', $val),
                'font-size' => (bool) preg_match('/^\d+(\.\d+)?(pt|px|em|rem|%)$/i', $val),
                'font-family' => (bool) preg_match('/^[a-zA-Z0-9\s,\'"-]+$/', $val),
                'line-height' => (bool) preg_match('/^\d+(\.\d+)?(pt|px|em|rem|%)?$/i', $val),
                'color', 'background-color' => (bool) preg_match('/^(#[0-9a-f]{3,6}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\)|[a-z]{3,20})$/i', $val),
                'width', 'height', 'max-width', 'margin-left', 'margin-right', 'padding-left' => (bool) preg_match('/^(auto|\d+(\.\d+)?(px|%|pt|cm|mm|em|rem))$/i', $val),
                'text-decoration' => (bool) preg_match('/^(underline|line-through|none)$/i', $val),
                'border-collapse' => (bool) preg_match('/^(collapse|separate)$/i', $val),
                'display' => (bool) preg_match('/^(block|inline-block|table)$/i', $val),
                default => false,
            };

            if ($valid) {
                $safe[] = "{$prop}: {$val}";
            }
        }

        return implode('; ', $safe);
    }

    private function resolveMemberRoleLabels(CapstoneProject $project): array
    {
        $labels = [];
        if ($project->group_number !== null) {
            $plots = CapstoneStudentPlot::query()
                ->where('group_number', $project->group_number)
                ->when(
                    $project->academic_period_id !== null,
                    fn($q) => $q->where('academic_period_id', $project->academic_period_id),
                    fn($q) => $q->whereNull('academic_period_id')
                )
                ->get();

            foreach ($plots as $plot) {
                $labels[(int) $plot->student_id] = $plot->role_slot_label;
            }
        }

        return $labels;
    }

    public function index(Request $request)
    {
        $user = $this->ensureModuleAccess();
        $request->session()->put('active_module', 'capstone');

        $isManager = $this->isManager($user);
        $isDosen = $user->role === 'dosen';
        $isMahasiswa = $user->role === 'mahasiswa';

        $activePeriod = AcademicPeriod::activeFor('capstone');
        $periods = AcademicPeriod::orderByDesc('start_date')->orderByDesc('id')->get();
        $periodFilter = $request->has('period_id') ? trim((string) $request->query('period_id', '')) : '';
        $search = trim((string) $request->query('search', ''));

        $projectsQuery = CapstoneProject::query()
            ->with([
                'academicPeriod:id,name',
                'supervisor:id,name,identifier',
                'members.student:id,name,identifier',
                'reportSections.lastEditor:id,name',
                'reportSections.reviewer:id,name',
                'mentoringLogs:id,capstone_project_id',
                'milestones:id,capstone_project_id,progress,status',
            ]);

        if ($isMahasiswa) {
            $projectsQuery->whereHas('members', fn($q) => $q->where('student_id', $user->id));
        } else {
            if ($periodFilter !== '') {
                $projectsQuery->where('academic_period_id', (int) $periodFilter);
            } elseif (!$request->has('period_id') && $activePeriod) {
                $hasActive = (clone $projectsQuery)->where('academic_period_id', $activePeriod->id)->exists();
                if ($hasActive) {
                    $periodFilter = (string) $activePeriod->id;
                    $projectsQuery->where('academic_period_id', $activePeriod->id);
                }
            }

            if ($search !== '') {
                $projectsQuery->where(function ($q) use ($search) {
                    $q->where('team_name', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhereHas('members.student', fn($m) => $m->where('name', 'like', "%{$search}%"));
                });
            }
        }

        $projects = $projectsQuery
            ->orderByRaw('CASE WHEN group_number IS NULL THEN 1 ELSE 0 END')
            ->orderBy('group_number')
            ->orderByDesc('id')
            ->get();

        $totalSections = count(CapstoneReportSection::SECTIONS);

        $projectSummaries = $projects->map(function (CapstoneProject $proj) use ($totalSections) {
            $secs = $proj->reportSections;
            $filled = $secs->filter(fn(CapstoneReportSection $s) => $s->word_count > 0)->count();
            $approved = $secs->where('status', CapstoneReportSection::STATUS_APPROVED)->count();
            $revision = $secs->where('status', CapstoneReportSection::STATUS_REVISION)->count();
            $ready = $secs->where('status', CapstoneReportSection::STATUS_READY)->count();

            return [
                'id' => $proj->id,
                'team_name' => $proj->team_name,
                'title' => $proj->title,
                'filled_count' => $filled,
                'approved_count' => $approved,
                'ready_count' => $ready,
                'revision_count' => $revision,
                'total_sections' => $totalSections,
                'progress_pct' => $totalSections > 0 ? (int) round(($filled / $totalSections) * 100) : 0,
            ];
        });

        $requestedProjectId = (int) $request->query('project_id', 0);
        $selectedProject = $requestedProjectId > 0
            ? $projects->firstWhere('id', $requestedProjectId)
            : null;
        if (!$selectedProject) {
            $selectedProject = $isMahasiswa ? $projects->sortByDesc('id')->first() : $projects->first();
        }

        $sectionDefs = CapstoneReportSection::SECTIONS;
        $activeSectionKey = (string) $request->query('section', 'cover');
        if (!array_key_exists($activeSectionKey, $sectionDefs)) {
            $activeSectionKey = 'cover';
        }
        $activeSectionMeta = $sectionDefs[$activeSectionKey];
        $isAutoGeneratedSection = in_array($activeSectionKey, CapstoneReportSection::AUTO_GENERATED_SECTIONS, true);
        $autoGeneratedHtml = '';

        $sectionsMap = collect();
        $activeSection = null;
        $canEdit = false;
        $canReview = false;
        $memberRoleLabels = [];
        $reportStats = [
            'filled' => 0,
            'ready' => 0,
            'revision' => 0,
            'approved' => 0,
            'total_sections' => $totalSections,
            'total_words' => 0,
            'progress_pct' => 0,
        ];

        if ($selectedProject) {
            $sectionsMap = $selectedProject->reportSections->keyBy('section_key');
            $activeSection = $sectionsMap->get($activeSectionKey);
            $canEdit = $this->isProjectMember($user, $selectedProject);
            $canReview = $isManager || $isDosen;
            $memberRoleLabels = $this->resolveMemberRoleLabels($selectedProject);

            $filled = $sectionsMap->filter(fn(CapstoneReportSection $s) => $s->word_count > 0)->count();
            $reportStats = [
                'filled' => $filled,
                'ready' => $sectionsMap->where('status', CapstoneReportSection::STATUS_READY)->count(),
                'revision' => $sectionsMap->where('status', CapstoneReportSection::STATUS_REVISION)->count(),
                'approved' => $sectionsMap->where('status', CapstoneReportSection::STATUS_APPROVED)->count(),
                'total_sections' => $totalSections,
                'total_words' => $sectionsMap->sum(fn(CapstoneReportSection $s) => $s->word_count),
                'progress_pct' => $totalSections > 0 ? (int) round(($filled / $totalSections) * 100) : 0,
            ];

            if ($isAutoGeneratedSection) {
                $autoGeneratedHtml = $this->buildAutoGeneratedSectionHtml($selectedProject, $activeSectionKey);
            }
        }

        return view('capstone.report', compact(
            'user',
            'isManager',
            'isDosen',
            'isMahasiswa',
            'activePeriod',
            'periods',
            'periodFilter',
            'search',
            'projects',
            'projectSummaries',
            'selectedProject',
            'sectionDefs',
            'activeSectionKey',
            'activeSectionMeta',
            'isAutoGeneratedSection',
            'autoGeneratedHtml',
            'sectionsMap',
            'activeSection',
            'canEdit',
            'canReview',
            'memberRoleLabels',
            'reportStats'
        ));
    }

    public function saveSection(Request $request, CapstoneProject $project, string $sectionKey)
    {
        $user = $this->ensureModuleAccess();
        if (!array_key_exists($sectionKey, CapstoneReportSection::SECTIONS)) {
            abort(404, 'Bab laporan tidak ditemukan.');
        }

        if (!$this->isProjectMember($user, $project)) {
            abort(403, 'Hanya anggota kelompok proyek ini yang dapat mengedit isi laporan.');
        }

        $validated = $request->validate([
            'content' => ['nullable', 'string', 'max:500000'],
            'keywords' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in([CapstoneReportSection::STATUS_DRAFT, CapstoneReportSection::STATUS_READY])],
            'expected_updated_at' => ['nullable', 'string', 'max:64'],
        ]);

        $existing = CapstoneReportSection::where('capstone_project_id', $project->id)
            ->where('section_key', $sectionKey)
            ->first();

        $expectedUpdatedAt = trim((string) ($validated['expected_updated_at'] ?? ''));
        if (
            $existing
            && $expectedUpdatedAt !== ''
            && $existing->updated_at?->toIso8601String() !== $expectedUpdatedAt
            && (int) $existing->last_edited_by !== (int) $user->id
        ) {
            $editorName = $existing->lastEditor?->name ?? 'anggota tim lain';
            $msg = "Bab ini baru saja diperbarui oleh {$editorName}. Silakan muat ulang halaman terlebih dahulu agar perubahan tidak saling menimpa.";

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $msg,
                    'updated_at' => $existing->updated_at?->toIso8601String(),
                ], 409);
            }

            return back()->with('error', $msg);
        }

        $cleanContent = $this->sanitizeHtml($validated['content'] ?? '');
        $requestedStatus = $validated['status'] ?? null;

        if ($requestedStatus) {
            $status = $requestedStatus;
        } elseif ($existing) {
            $status = $existing->status;
        } else {
            $status = CapstoneReportSection::STATUS_DRAFT;
        }

        $keywords = in_array($sectionKey, ['abstrak', 'abstract_en'], true)
            ? (filled($validated['keywords'] ?? null) ? trim((string) $validated['keywords']) : null)
            : ($existing?->keywords);

        $section = CapstoneReportSection::updateOrCreate(
            [
                'capstone_project_id' => $project->id,
                'section_key' => $sectionKey,
            ],
            [
                'content' => $cleanContent,
                'keywords' => $keywords,
                'status' => $status,
                'last_edited_by' => $user->id,
                'last_edited_at' => now(),
            ]
        );

        $section->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'updated_at' => $section->updated_at?->toIso8601String(),
                'last_edited_by_name' => $user->name,
                'last_edited_at_human' => $section->last_edited_at?->locale('id')->translatedFormat('d M Y H:i') . ' WIB',
                'word_count' => $section->word_count,
                'status' => $section->status,
                'status_label' => $section->status_label,
                'message' => 'Tersimpan otomatis.',
            ]);
        }

        return redirect()->route('capstone.report.index', [
            'project_id' => $project->id,
            'section' => $sectionKey,
        ])->with('success', 'Perubahan pada "' . CapstoneReportSection::SECTIONS[$sectionKey]['title'] . '" berhasil disimpan.');
    }

    public function reviewSection(Request $request, CapstoneProject $project, string $sectionKey)
    {
        $user = $this->ensureModuleAccess();
        if (!array_key_exists($sectionKey, CapstoneReportSection::SECTIONS)) {
            abort(404, 'Bab laporan tidak ditemukan.');
        }

        if (!$this->isManager($user) && $user->role !== 'dosen') {
            abort(403, 'Hanya Dosen Pembimbing atau Kaprodi/Admin yang dapat mereview bab laporan.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(CapstoneReportSection::STATUSES))],
            'reviewer_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        CapstoneReportSection::updateOrCreate(
            [
                'capstone_project_id' => $project->id,
                'section_key' => $sectionKey,
            ],
            [
                'status' => $validated['status'],
                'reviewer_notes' => filled($validated['reviewer_notes'] ?? null) ? trim((string) $validated['reviewer_notes']) : null,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
            ]
        );

        return redirect()->route('capstone.report.index', [
            'project_id' => $project->id,
            'section' => $sectionKey,
        ])->with('success', 'Status review "' . CapstoneReportSection::SECTIONS[$sectionKey]['title'] . '" berhasil diperbarui.');
    }

    public function uploadImage(Request $request, CapstoneProject $project)
    {
        $user = $this->ensureModuleAccess();
        if (!$this->isProjectMember($user, $project)) {
            abort(403, 'Hanya anggota kelompok proyek ini yang dapat mengunggah gambar laporan.');
        }

        $validated = $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'image.max' => 'Ukuran gambar maksimal 3 MB.',
            'image.mimes' => 'Format gambar harus JPG, PNG, atau WebP.',
        ]);

        $path = Storage::disk('public')->putFile("capstone-reports/{$project->id}", $validated['image']);
        $filename = basename($path);

        return response()->json([
            'ok' => true,
            'url' => route('capstone.report.image', ['project' => $project->id, 'filename' => $filename]),
            'filename' => $filename,
        ]);
    }

    public function serveImage(CapstoneProject $project, string $filename)
    {
        $user = $this->ensureModuleAccess();
        $this->ensureProjectAccess($user, $project);

        $safeName = basename($filename);
        $relativePath = "capstone-reports/{$project->id}/{$safeName}";
        if (!Storage::disk('public')->exists($relativePath)) {
            abort(404);
        }

        return response()->file(Storage::disk('public')->path($relativePath));
    }

    private function rewriteImagesForPdf(string $html, CapstoneProject $project): string
    {
        if ($html === '' || !str_contains($html, '<img')) {
            return $html;
        }

        // Rewrite uploaded report images
        $html = preg_replace_callback('/src=(["\'])([^"\']*\/capstone\/laporan\/' . $project->id . '\/image\/([^"\'?#]+))\1/i', function ($matches) use ($project) {
            $safeName = basename($matches[3]);
            $relativePath = "capstone-reports/{$project->id}/{$safeName}";
            if (!Storage::disk('public')->exists($relativePath)) {
                return $matches[0];
            }

            $fullPath = Storage::disk('public')->path($relativePath);
            $mime = @mime_content_type($fullPath) ?: 'image/png';
            $data = base64_encode((string) file_get_contents($fullPath));

            return 'src="' . 'data:' . $mime . ';base64,' . $data . '"';
        }, $html) ?? $html;

        // Handle university logo inside customized Cover HTML
        if (str_contains($html, 'logo_unsub.png')) {
            if (extension_loaded('gd')) {
                $logoPath = is_file(public_path('images/logo_unsub.png'))
                    ? public_path('images/logo_unsub.png')
                    : (is_file(public_path('logo_unsub.png')) ? public_path('logo_unsub.png') : null);
                if ($logoPath !== null) {
                    $mime = @mime_content_type($logoPath) ?: 'image/png';
                    $dataUri = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($logoPath));
                    $html = preg_replace('/src=(["\'])(?:https?:\/\/[^"\']*)?\/(?:images\/)?logo_unsub\.png(?:\?[^"\']*)?\1/i', 'src="' . $dataUri . '"', $html) ?? $html;
                }
            } else {
                // Strip logo img cleanly in no-GD environments so DomPDF does not throw 500
                $html = preg_replace('/<img[^>]*logo_unsub\.png[^>]*>/i', '', $html) ?? $html;
            }
        }

        return $html;
    }

    private function buildAutoGeneratedSectionHtml(CapstoneProject $project, string $sectionKey): string
    {
        $project->loadMissing([
            'academicPeriod',
            'supervisor',
            'members.student',
            'mentoringLogs',
            'milestones',
            'reportSections',
        ]);

        $memberRoleLabels = $this->resolveMemberRoleLabels($project);
        $plottedLecturers = CapstoneLecturer::with('dosen:id,name,identifier')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
        $kaprodiUser = User::where('role', 'kaprodi')->orderBy('id')->first(['id', 'name', 'identifier']);

        if ($sectionKey === 'cover') {
            $logoPath = is_file(public_path('images/logo_unsub.png'))
                ? '/images/logo_unsub.png'
                : (is_file(public_path('logo_unsub.png')) ? '/logo_unsub.png' : null);

            $html = '<p class="text-center fs-16"><strong>LAPORAN CAPSTONE PROJECT</strong></p>';
            $html .= '<p class="text-center fs-14"><strong>' . e(Str::upper($project->title)) . '</strong></p>';
            if ($logoPath !== null) {
                $html .= '<figure class="capstone-figure align-center w-25"><img src="' . $logoPath . '" alt="Logo Universitas Subang" /></figure>';
            }
            $html .= '<p class="text-center"><strong>' . e($project->team_name) . '</strong></p>';

            if ($project->members->isNotEmpty()) {
                $html .= '<p class="text-center"><strong>Disusun Oleh:</strong></p>';
                $html .= '<table><thead><tr><th>Nama Lengkap</th><th>NPM</th><th>Peran</th></tr></thead><tbody>';
                foreach ($project->members as $member) {
                    $roleLabel = $memberRoleLabels[(int) $member->student_id]
                        ?? ($member->member_role === 'leader' ? 'Project Manager' : 'Anggota');
                    $html .= '<tr><td>' . e($member->student?->name ?? '-') . '</td><td class="text-center">' . e($member->student?->identifier ?? '-') . '</td><td>' . e($roleLabel) . '</td></tr>';
                }
                $html .= '</tbody></table>';
            }

            $html .= '<p class="text-center"><strong>PROGRAM STUDI SISTEM INFORMASI</strong><br><strong>FAKULTAS ILMU KOMPUTER</strong><br><strong>UNIVERSITAS SUBANG</strong><br><strong>' . e($project->academicPeriod?->name ?? now()->year) . '</strong></p>';

            return $html;
        }

        if ($sectionKey === 'lembar_pengesahan') {
            $supUser = $project->supervisor ?? $plottedLecturers->first()?->dosen;
            $html = '<p class="text-justify">Laporan Capstone Project berjudul <strong>&ldquo;' . e($project->title) . '&rdquo;</strong> yang disusun oleh <strong>' . e($project->team_name) . '</strong> telah diperiksa dan disetujui untuk memenuhi persyaratan akademik pada Program Studi Sistem Informasi, Fakultas Ilmu Komputer, Universitas Subang.</p>';

            if ($project->supervisor) {
                $html .= '<p><strong>Dosen Pembimbing:</strong> ' . e($project->supervisor->name) . '</p>';
            } elseif ($plottedLecturers->isNotEmpty()) {
                $html .= '<p><strong>Tim Dosen Capstone:</strong> ' . e($plottedLecturers->pluck('dosen.name')->filter()->implode(', ')) . '</p>';
            }

            $html .= '<p class="text-center">Subang, ' . e(now()->locale('id')->translatedFormat('d F Y')) . '</p>';
            $supNidn = filled($supUser?->identifier) ? '<br>NIDN. ' . e($supUser->identifier) : '';
            $kapNidn = filled($kaprodiUser?->identifier) ? '<br>NIDN. ' . e($kaprodiUser->identifier) : '';
            $html .= '<table><thead><tr><th>Menyetujui, Dosen Pembimbing</th><th>Mengetahui, Ketua Program Studi</th></tr></thead><tbody><tr><td class="text-center"><br><br><br><strong><u>' . e($supUser?->name ?? '________________________') . '</u></strong>' . $supNidn . '</td><td class="text-center"><br><br><br><strong><u>' . e($kaprodiUser?->name ?? '________________________') . '</u></strong>' . $kapNidn . '</td></tr></tbody></table>';

            return $html;
        }

        if ($sectionKey === 'daftar_isi') {
            $html = '<table><thead><tr><th>Bagian / Bab</th><th>Halaman</th></tr></thead><tbody>';
            $romanPages = [
                'Cover' => 'i',
                'Lembar Pengesahan' => 'ii',
                'Abstrak dan Kata Kunci' => 'iii',
                'Abstract and Keyword' => 'iv',
                'Daftar Isi' => 'v',
                'Daftar Gambar' => 'vi',
                'Daftar Tabel (Jika Ada)' => 'vii',
            ];
            foreach ($romanPages as $label => $pg) {
                $html .= '<tr><td>' . e($label) . '</td><td class="text-center">' . e($pg) . '</td></tr>';
            }
            foreach (CapstoneReportSection::SECTIONS as $key => $meta) {
                if (in_array($key, array_merge(CapstoneReportSection::AUTO_GENERATED_SECTIONS, ['abstrak', 'abstract_en']), true)) {
                    continue;
                }
                $html .= '<tr><td>' . e($meta['title']) . '</td><td class="text-center">-</td></tr>';
            }
            $html .= '</tbody></table>';

            return $html;
        }

        $docData = $this->buildDocumentData($project, false);
        if ($sectionKey === 'daftar_gambar') {
            if (empty($docData['figureItems'])) {
                return '<p><em>Belum ada gambar yang terdeteksi pada isi laporan. Tambahkan gambar beserta keterangan pada bab isi, lalu klik "Sinkronkan Ulang Otomatis".</em></p>';
            }
            $html = '<ol>';
            foreach ($docData['figureItems'] as $fig) {
                $html .= '<li>[' . e($fig['section']) . '] ' . e($fig['label']) . '</li>';
            }
            $html .= '</ol>';

            return $html;
        }

        if ($sectionKey === 'daftar_tabel') {
            if (empty($docData['tableItems'])) {
                return '<p><em>Belum ada tabel yang terdeteksi pada isi laporan.</em></p>';
            }
            $html = '<ol>';
            foreach ($docData['tableItems'] as $tbl) {
                $html .= '<li>[' . e($tbl['section']) . '] ' . e($tbl['label']) . '</li>';
            }
            $html .= '</ol>';

            return $html;
        }

        return '';
    }

    private function buildDocumentData(CapstoneProject $project, bool $embedImagesAsDataUri = false): array
    {
        $project->loadMissing([
            'academicPeriod',
            'supervisor',
            'members.student',
            'mentoringLogs.submitter',
            'milestones.pic',
            'reportSections',
        ]);

        $plottedLecturers = CapstoneLecturer::with('dosen:id,name,identifier')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $kaprodiUser = User::where('role', 'kaprodi')->orderBy('id')->first(['id', 'name', 'identifier']);
        $memberRoleLabels = $this->resolveMemberRoleLabels($project);
        $sectionsMap = $project->reportSections->keyBy('section_key');
        $sectionDefs = CapstoneReportSection::SECTIONS;

        $renderedSections = [];
        $figureItems = [];
        $tableItems = [];

        foreach ($sectionDefs as $key => $meta) {
            $record = $sectionsMap->get($key);
            $html = (string) ($record?->content ?? '');

            if ($html !== '' && ! in_array($key, CapstoneReportSection::AUTO_GENERATED_SECTIONS, true)) {
                if (str_contains(strtolower($html), '<img')) {
                    $previous = libxml_use_internal_errors(true);
                    $dom = new \DOMDocument('1.0', 'UTF-8');
                    $dom->loadHTML('<?xml encoding="UTF-8"><div id="__figs__">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
                    libxml_clear_errors();
                    libxml_use_internal_errors($previous);

                    $root = $dom->getElementById('__figs__');
                    if ($root) {
                        foreach ($root->getElementsByTagName('img') as $img) {
                            $label = '';
                            $parent = $img->parentNode;
                            while ($parent instanceof \DOMElement && strtolower($parent->tagName) !== 'body' && $parent->getAttribute('id') !== '__figs__') {
                                if (strtolower($parent->tagName) === 'figure') {
                                    $captions = $parent->getElementsByTagName('figcaption');
                                    if ($captions->length > 0) {
                                        $label = trim($captions->item(0)->textContent ?? '');
                                    }
                                    break;
                                }
                                $parent = $parent->parentNode;
                            }
                            if ($label === '') {
                                $label = trim($img->getAttribute('alt'));
                            }
                            if ($label === '') {
                                $label = 'Gambar dokumentasi';
                            }
                            $figureItems[] = ['section' => $meta['code'], 'label' => $label];
                        }
                    } else {
                        $figureItems[] = ['section' => $meta['code'], 'label' => 'Gambar pada ' . $meta['title']];
                    }
                }

                if (substr_count(strtolower($html), '<table') > 0) {
                    $countTables = substr_count(strtolower($html), '<table');
                    for ($i = 1; $i <= $countTables; $i++) {
                        $tableItems[] = ['section' => $meta['code'], 'label' => "Tabel pada {$meta['title']} ({$i})"];
                    }
                }
            }

            if ($embedImagesAsDataUri && $html !== '') {
                $html = $this->rewriteImagesForPdf($html, $project);
            }

            $renderedSections[$key] = [
                'key' => $key,
                'meta' => $meta,
                'record' => $record,
                'html' => $html,
            ];
        }

        if ($project->mentoringLogs->isNotEmpty()) {
            $tableItems[] = ['section' => 'Lampiran', 'label' => 'Logbook Bimbingan Capstone Project'];
        }
        if ($project->milestones->isNotEmpty()) {
            $tableItems[] = ['section' => 'Lampiran', 'label' => 'Rekap Milestone Project (Gantt Chart)'];
        }

        $logoPath = null;
        foreach ([public_path('images/logo_unsub.png'), public_path('logo_unsub.png')] as $candidate) {
            if (is_file($candidate)) {
                $logoPath = $candidate;
                break;
            }
        }
        $logoUrl = null;
        if ($logoPath !== null) {
            if ($embedImagesAsDataUri) {
                if (extension_loaded('gd')) {
                    $mime = @mime_content_type($logoPath) ?: 'image/png';
                    $logoUrl = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($logoPath));
                }
            } else {
                $logoUrl = asset(str_contains($logoPath, 'images') ? 'images/logo_unsub.png' : 'logo_unsub.png');
            }
        }

        return compact(
            'project',
            'plottedLecturers',
            'kaprodiUser',
            'memberRoleLabels',
            'sectionDefs',
            'renderedSections',
            'figureItems',
            'tableItems',
            'logoUrl',
            'logoPath'
        );
    }

    public function preview(CapstoneProject $project)
    {
        $user = $this->ensureModuleAccess();
        $this->ensureProjectAccess($user, $project);

        $data = $this->buildDocumentData($project, false);
        $data['isPrintPreview'] = true;

        return view('capstone.report_pdf', $data);
    }

    public function exportPdf(CapstoneProject $project)
    {
        $user = $this->ensureModuleAccess();
        $this->ensureProjectAccess($user, $project);

        $data = $this->buildDocumentData($project, true);
        $data['isPrintPreview'] = false;

        $slug = Str::slug($project->team_name ?: 'capstone-' . $project->id);
        $pdf = Pdf::loadView('capstone.report_pdf', $data)
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', false);

        return $pdf->download("Laporan-Capstone-{$slug}.pdf");
    }

    private function cleanWordText(?string $text): string
    {
        $clean = str_replace(["\r\n", "\r"], "\n", (string) $text);

        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $clean) ?? '';
    }

    public function exportWord(CapstoneProject $project)
    {
        $user = $this->ensureModuleAccess();
        $this->ensureProjectAccess($user, $project);

        Settings::setOutputEscapingEnabled(true);
        if (! class_exists(\ZipArchive::class)) {
            Settings::setZipClass(Settings::PCLZIP);
        }

        $data = $this->buildDocumentData($project, false);
        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Times New Roman');
        $phpWord->setDefaultFontSize(12);

        $sectionStyle = [
            'marginTop' => 1701,    // 3 cm
            'marginBottom' => 1701, // 3 cm
            'marginLeft' => 2268,   // 4 cm
            'marginRight' => 1701,  // 3 cm
        ];

        $h1Font = ['bold' => true, 'size' => 16, 'name' => 'Times New Roman'];
        $h1Para = ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 240, 'lineHeight' => 2.0];
        $tblHeaderFont = ['bold' => true, 'size' => 9, 'name' => 'Arial'];
        $tblHeaderPara = ['alignment' => Jc::CENTER, 'spaceBefore' => 40, 'spaceAfter' => 40, 'lineHeight' => 1.0];
        $tblBodyFont = ['size' => 9, 'name' => 'Arial'];
        $tblBodyPara = ['alignment' => Jc::LEFT, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.0];

        $cover = $phpWord->addSection($sectionStyle);
        $coverCustomHtml = (string) ($data['renderedSections']['cover']['html'] ?? '');
        if ($coverCustomHtml !== '') {
            $this->appendHtmlToWordSection($cover, $coverCustomHtml, $project);
        } else {
            $cover->addText('LAPORAN CAPSTONE PROJECT', $h1Font, $h1Para);
            $cover->addText(Str::upper($project->title), ['bold' => true, 'size' => 14, 'name' => 'Times New Roman'], ['alignment' => Jc::CENTER, 'spaceAfter' => 360, 'lineHeight' => 1.5]);

            if (! empty($data['logoPath'])) {
                try {
                    $cover->addImage($data['logoPath'], ['width' => 95, 'alignment' => Jc::CENTER]);
                    $cover->addTextBreak(1);
                } catch (\Throwable) {
                    // Skip logo cleanly if image reader (e.g. GD) is unavailable
                }
            }

            $cover->addText($project->team_name, ['bold' => true, 'size' => 12, 'name' => 'Times New Roman'], ['alignment' => Jc::CENTER, 'spaceBefore' => 120, 'spaceAfter' => 120]);

            if ($project->members->isNotEmpty()) {
                $cover->addText('Disusun Oleh:', ['bold' => true, 'size' => 12, 'name' => 'Times New Roman'], ['alignment' => Jc::CENTER, 'spaceAfter' => 120]);
                $memberTable = $cover->addTable(['alignment' => JcTable::CENTER, 'borderSize' => 6, 'borderColor' => '64748B', 'cellMargin' => 60]);
                $memberTable->addRow();
                $memberTable->addCell(3600)->addText('Nama Lengkap', $tblHeaderFont, $tblHeaderPara);
                $memberTable->addCell(1800)->addText('NPM', $tblHeaderFont, $tblHeaderPara);
                $memberTable->addCell(2400)->addText('Peran', $tblHeaderFont, $tblHeaderPara);

                foreach ($project->members as $member) {
                    $roleLabel = $data['memberRoleLabels'][(int) $member->student_id]
                        ?? ($member->member_role === 'leader' ? 'Project Manager' : 'Anggota');
                    $memberTable->addRow();
                    $memberTable->addCell(3600)->addText($member->student?->name ?? '-', $tblBodyFont, $tblBodyPara);
                    $memberTable->addCell(1800)->addText($member->student?->identifier ?? '-', $tblBodyFont, $tblBodyPara);
                    $memberTable->addCell(2400)->addText($roleLabel, $tblBodyFont, $tblBodyPara);
                }
            }

            $cover->addTextBreak(3);
            $cover->addText('PROGRAM STUDI SISTEM INFORMASI', ['bold' => true, 'size' => 12, 'name' => 'Times New Roman'], ['alignment' => Jc::CENTER, 'spaceAfter' => 40, 'lineHeight' => 1.15]);
            $cover->addText('FAKULTAS ILMU KOMPUTER', ['bold' => true, 'size' => 12, 'name' => 'Times New Roman'], ['alignment' => Jc::CENTER, 'spaceAfter' => 40, 'lineHeight' => 1.15]);
            $cover->addText('UNIVERSITAS SUBANG', ['bold' => true, 'size' => 12, 'name' => 'Times New Roman'], ['alignment' => Jc::CENTER, 'spaceAfter' => 40, 'lineHeight' => 1.15]);
            $cover->addText($project->academicPeriod?->name ?? (string) now()->year, ['bold' => true, 'size' => 12, 'name' => 'Times New Roman'], ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
        }

        // Lembar Pengesahan
        $approval = $phpWord->addSection($sectionStyle);
        $approval->addText('LEMBAR PENGESAHAN', $h1Font, $h1Para);
        $approvalCustomHtml = (string) ($data['renderedSections']['lembar_pengesahan']['html'] ?? '');
        if ($approvalCustomHtml !== '') {
            $this->appendHtmlToWordSection($approval, $approvalCustomHtml, $project);
        } else {
            $approval->addText(
                'Laporan Capstone Project berjudul "' . $project->title . '" yang disusun oleh ' . $project->team_name . ' telah diperiksa dan disetujui untuk memenuhi persyaratan akademik pada Program Studi Sistem Informasi, Fakultas Ilmu Komputer, Universitas Subang.',
                ['size' => 12, 'name' => 'Times New Roman'],
                ['alignment' => Jc::BOTH, 'spaceBefore' => 0, 'spaceAfter' => 240, 'lineHeight' => 2.0]
            );

            $approval->addText(
                'Subang, ' . now()->locale('id')->translatedFormat('d F Y'),
                ['size' => 12, 'name' => 'Times New Roman'],
                ['alignment' => Jc::CENTER, 'spaceBefore' => 240, 'spaceAfter' => 240, 'lineHeight' => 1.15]
            );

            $sigTable = $approval->addTable(['alignment' => JcTable::CENTER, 'cellMargin' => 120]);
            $sigTable->addRow();
            $leftSig = $sigTable->addCell(4000);
            $leftSig->addText('Menyetujui,', ['size' => 12, 'name' => 'Times New Roman'], ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
            $leftSig->addText('Dosen Pembimbing', ['size' => 12, 'name' => 'Times New Roman'], ['alignment' => Jc::CENTER, 'spaceAfter' => 960, 'lineHeight' => 1.15]);
            $supUser = $project->supervisor ?? $data['plottedLecturers']->first()?->dosen;
            $leftSig->addText($supUser?->name ?? '__________________________', ['bold' => true, 'underline' => 'single', 'size' => 12, 'name' => 'Times New Roman'], ['alignment' => Jc::CENTER, 'spaceAfter' => 20, 'lineHeight' => 1.15]);
            if (filled($supUser?->identifier)) {
                $leftSig->addText('NIDN. ' . $supUser->identifier, ['size' => 10, 'name' => 'Times New Roman'], ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.0]);
            }

            $rightSig = $sigTable->addCell(4000);
            $rightSig->addText('Mengetahui,', ['size' => 12, 'name' => 'Times New Roman'], ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.15]);
            $rightSig->addText('Ketua Program Studi', ['size' => 12, 'name' => 'Times New Roman'], ['alignment' => Jc::CENTER, 'spaceAfter' => 960, 'lineHeight' => 1.15]);
            $rightSig->addText($data['kaprodiUser']?->name ?? '__________________________', ['bold' => true, 'underline' => 'single', 'size' => 12, 'name' => 'Times New Roman'], ['alignment' => Jc::CENTER, 'spaceAfter' => 20, 'lineHeight' => 1.15]);
            if (filled($data['kaprodiUser']?->identifier)) {
                $rightSig->addText('NIDN. ' . $data['kaprodiUser']->identifier, ['size' => 10, 'name' => 'Times New Roman'], ['alignment' => Jc::CENTER, 'spaceAfter' => 0, 'lineHeight' => 1.0]);
            }
        }

        // Abstrak (ID), Abstract (EN), Daftar Isi, Daftar Gambar & Daftar Tabel
        $body = $phpWord->addSection($sectionStyle);
        $abstrakData = $data['renderedSections']['abstrak'];
        $body->addText('ABSTRAK', $h1Font, $h1Para);
        if ($abstrakData['html'] !== '') {
            $this->appendHtmlToWordSection($body, $abstrakData['html'], $project);
        } else {
            $body->addText('(Bagian abstrak belum diisi oleh tim.)', ['italic' => true, 'color' => '64748B', 'size' => 12, 'name' => 'Times New Roman']);
        }
        if (filled($abstrakData['record']?->keywords)) {
            $body->addTextBreak(1);
            $kwRun = $body->addTextRun(['spaceAfter' => 120, 'lineHeight' => 1.5]);
            $kwRun->addText('Kata Kunci: ', ['bold' => true, 'size' => 12, 'name' => 'Times New Roman']);
            $kwRun->addText((string) $abstrakData['record']->keywords, ['italic' => true, 'size' => 12, 'name' => 'Times New Roman']);
        }

        $abstractEnData = $data['renderedSections']['abstract_en'];
        $body->addPageBreak();
        $body->addText('ABSTRACT', $h1Font, $h1Para);
        if ($abstractEnData['html'] !== '') {
            $this->appendHtmlToWordSection($body, $abstractEnData['html'], $project);
        } else {
            $body->addText('(Abstract section has not been filled yet.)', ['italic' => true, 'color' => '64748B', 'size' => 12, 'name' => 'Times New Roman']);
        }
        if (filled($abstractEnData['record']?->keywords)) {
            $body->addTextBreak(1);
            $kwEnRun = $body->addTextRun(['spaceAfter' => 120, 'lineHeight' => 1.5]);
            $kwEnRun->addText('Keywords: ', ['bold' => true, 'size' => 12, 'name' => 'Times New Roman']);
            $kwEnRun->addText((string) $abstractEnData['record']->keywords, ['italic' => true, 'size' => 12, 'name' => 'Times New Roman']);
        }

        $body->addPageBreak();
        $body->addText('DAFTAR ISI', $h1Font, $h1Para);
        $tocCustomHtml = (string) ($data['renderedSections']['daftar_isi']['html'] ?? '');
        if ($tocCustomHtml !== '') {
            $this->appendHtmlToWordSection($body, $tocCustomHtml, $project);
        } else {
            $tocEntries = [
                'Cover',
                'Lembar Pengesahan',
                'Abstrak dan Kata Kunci',
                'Abstract and Keyword',
                'Daftar Isi',
                'Daftar Gambar',
                'Daftar Tabel (Jika Ada)',
            ];
            foreach ($data['sectionDefs'] as $key => $meta) {
                if (in_array($key, array_merge(CapstoneReportSection::AUTO_GENERATED_SECTIONS, ['abstrak', 'abstract_en']), true)) {
                    continue;
                }
                $tocEntries[] = $meta['title'];
            }
            foreach ($tocEntries as $entry) {
                $body->addText($entry, ['size' => 12, 'name' => 'Times New Roman'], ['spaceAfter' => 80, 'lineHeight' => 1.5]);
            }
        }

        $body->addPageBreak();
        $body->addText('DAFTAR GAMBAR', $h1Font, $h1Para);
        $figCustomHtml = (string) ($data['renderedSections']['daftar_gambar']['html'] ?? '');
        if ($figCustomHtml !== '') {
            $this->appendHtmlToWordSection($body, $figCustomHtml, $project);
        } elseif (! empty($data['figureItems'])) {
            foreach ($data['figureItems'] as $idx => $fig) {
                $body->addText('Gambar ' . ($idx + 1) . ' (' . $fig['section'] . '): ' . $fig['label'], ['size' => 12, 'name' => 'Times New Roman'], ['spaceAfter' => 80, 'lineHeight' => 1.5]);
            }
        } else {
            $body->addText('(Tidak ada gambar yang terdeteksi pada isi laporan.)', ['italic' => true, 'color' => '64748B', 'size' => 12, 'name' => 'Times New Roman']);
        }

        $body->addPageBreak();
        $body->addText('DAFTAR TABEL (JIKA ADA)', $h1Font, $h1Para);
        $tblCustomHtml = (string) ($data['renderedSections']['daftar_tabel']['html'] ?? '');
        if ($tblCustomHtml !== '') {
            $this->appendHtmlToWordSection($body, $tblCustomHtml, $project);
        } elseif (! empty($data['tableItems'])) {
            foreach ($data['tableItems'] as $idx => $tbl) {
                $body->addText('Tabel ' . ($idx + 1) . ' (' . $tbl['section'] . '): ' . $tbl['label'], ['size' => 12, 'name' => 'Times New Roman'], ['spaceAfter' => 80, 'lineHeight' => 1.5]);
            }
        } else {
            $body->addText('(Tidak ada tabel yang terdeteksi pada isi laporan.)', ['italic' => true, 'color' => '64748B', 'size' => 12, 'name' => 'Times New Roman']);
        }

        // Chapters BAB I - VII, Daftar Pustaka, Lampiran
        foreach ($data['renderedSections'] as $key => $secData) {
            if (in_array($key, array_merge(CapstoneReportSection::AUTO_GENERATED_SECTIONS, ['abstrak', 'abstract_en']), true)) {
                continue;
            }

            $body->addPageBreak();
            $body->addText(Str::upper($secData['meta']['title']), $h1Font, $h1Para);

            if ($secData['html'] !== '') {
                $this->appendHtmlToWordSection($body, $secData['html'], $project, $key === 'daftar_pustaka');
            } else {
                $body->addText('(Bagian ini belum diisi oleh tim.)', ['italic' => true, 'color' => '64748B', 'size' => 12, 'name' => 'Times New Roman']);
            }

            if ($key === 'lampiran') {
                if ($project->mentoringLogs->isNotEmpty()) {
                    $body->addTextBreak(1);
                    $body->addText('Lampiran Logbook Bimbingan', ['bold' => true, 'size' => 14, 'name' => 'Times New Roman'], ['spaceBefore' => 120, 'spaceAfter' => 120, 'lineHeight' => 2.0]);
                    $logTbl = $body->addTable(['borderSize' => 6, 'borderColor' => '64748B', 'cellMargin' => 60]);
                    $logTbl->addRow();
                    $logTbl->addCell(1400)->addText('Tanggal', $tblHeaderFont, $tblHeaderPara);
                    $logTbl->addCell(2400)->addText('Topik', $tblHeaderFont, $tblHeaderPara);
                    $logTbl->addCell(3200)->addText('Catatan Hasil Bimbingan', $tblHeaderFont, $tblHeaderPara);
                    $logTbl->addCell(1600)->addText('Pencatat', $tblHeaderFont, $tblHeaderPara);
                    foreach ($project->mentoringLogs->sortBy('session_date') as $log) {
                        $logTbl->addRow();
                        $logTbl->addCell(1400)->addText($log->session_date?->format('d/m/Y') ?? '-', $tblBodyFont, $tblBodyPara);
                        $logTbl->addCell(2400)->addText((string) $log->topic, $tblBodyFont, $tblBodyPara);
                        $logTbl->addCell(3200)->addText((string) $log->progress_notes, $tblBodyFont, $tblBodyPara);
                        $logTbl->addCell(1600)->addText((string) ($log->submitter?->name ?? '-'), $tblBodyFont, $tblBodyPara);
                    }
                }

                if ($project->milestones->isNotEmpty()) {
                    $body->addTextBreak(1);
                    $body->addText('Lampiran Milestone Project (Gantt Chart)', ['bold' => true, 'size' => 14, 'name' => 'Times New Roman'], ['spaceBefore' => 120, 'spaceAfter' => 120, 'lineHeight' => 2.0]);
                    $msTbl = $body->addTable(['borderSize' => 6, 'borderColor' => '64748B', 'cellMargin' => 60]);
                    $msTbl->addRow();
                    $msTbl->addCell(2800)->addText('Tugas / Deliverable', $tblHeaderFont, $tblHeaderPara);
                    $msTbl->addCell(1800)->addText('PIC', $tblHeaderFont, $tblHeaderPara);
                    $msTbl->addCell(2200)->addText('Jadwal', $tblHeaderFont, $tblHeaderPara);
                    $msTbl->addCell(1000)->addText('Progres', $tblHeaderFont, $tblHeaderPara);
                    foreach ($project->milestones as $ms) {
                        $msTbl->addRow();
                        $msTbl->addCell(2800)->addText((string) $ms->title, $tblBodyFont, $tblBodyPara);
                        $msTbl->addCell(1800)->addText((string) ($ms->pic?->name ?? '-'), $tblBodyFont, $tblBodyPara);
                        $msTbl->addCell(2200)->addText(($ms->start_date?->format('d/m/Y') ?? '-') . ' - ' . ($ms->end_date?->format('d/m/Y') ?? '-'), $tblBodyFont, $tblBodyPara);
                        $msTbl->addCell(1000)->addText($ms->progress . '%', $tblBodyFont, $tblBodyPara);
                    }
                }
            }
        }

        $slug = Str::slug($project->team_name ?: 'capstone-' . $project->id);
        $filename = "Laporan-Capstone-{$slug}.docx";

        $tmpFile = tempnam(sys_get_temp_dir(), 'capstone_docx_');
        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($tmpFile);

        return response()->download($tmpFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend(true);
    }

    private function appendHtmlToWordSection($section, string $html, CapstoneProject $project, bool $isDaftarPustaka = false): void
    {
        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->loadHTML('<?xml encoding="UTF-8"><div id="__word__">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('__word__');
        if (!$root) {
            $text = trim($this->cleanWordText(html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8')));
            if ($text !== '') {
                $section->addText($text, ['size' => 12, 'name' => 'Times New Roman'], ['alignment' => $isDaftarPustaka ? Jc::LEFT : Jc::BOTH, 'spaceAfter' => 120, 'lineHeight' => $isDaftarPustaka ? 1.0 : 2.0]);
            }

            return;
        }

        $resolveAlign = function (\DOMElement $el): ?string {
            $classAttr = ' ' . $el->getAttribute('class') . ' ';
            if (str_contains($classAttr, ' text-center ')) {
                return Jc::CENTER;
            }
            if (str_contains($classAttr, ' text-right ')) {
                return Jc::RIGHT;
            }
            if (str_contains($classAttr, ' text-justify ')) {
                return Jc::BOTH;
            }
            if (str_contains($classAttr, ' text-left ')) {
                return Jc::LEFT;
            }
            $styleAttr = $el->getAttribute('style');
            if ($styleAttr !== '' && preg_match('/text-align\s*:\s*(left|center|right|justify)\b/i', $styleAttr, $sm)) {
                return match (strtolower($sm[1])) {
                    'center' => Jc::CENTER,
                    'right' => Jc::RIGHT,
                    'justify' => Jc::BOTH,
                    default => Jc::LEFT,
                };
            }

            return null;
        };

        $applyClassStyles = function (\DOMElement $el, array &$font, array &$para): void {
            $classAttr = ' ' . $el->getAttribute('class') . ' ';
            if (preg_match('/\sfs-(9|10|11|12|13|14|16|18|20|24)\s/', $classAttr, $fm)) {
                $font['size'] = (int) $fm[1];
            }
            if (str_contains($classAttr, ' font-tnr ')) {
                $font['name'] = 'Times New Roman';
            } elseif (str_contains($classAttr, ' font-arial ')) {
                $font['name'] = 'Arial';
            } elseif (str_contains($classAttr, ' font-mono ')) {
                $font['name'] = 'Lucida Console';
            }
            if (str_contains($classAttr, ' lh-10 ')) {
                $para['lineHeight'] = 1.0;
            } elseif (str_contains($classAttr, ' lh-115 ')) {
                $para['lineHeight'] = 1.15;
            } elseif (str_contains($classAttr, ' lh-15 ')) {
                $para['lineHeight'] = 1.5;
            } elseif (str_contains($classAttr, ' lh-20 ')) {
                $para['lineHeight'] = 2.0;
            }
            if (str_contains($classAttr, ' tc-slate ')) {
                $font['color'] = '475569';
            } elseif (str_contains($classAttr, ' tc-red ')) {
                $font['color'] = 'DC2626';
            } elseif (str_contains($classAttr, ' tc-blue ')) {
                $font['color'] = '2563EB';
            } elseif (str_contains($classAttr, ' tc-green ')) {
                $font['color'] = '15803D';
            } elseif (str_contains($classAttr, ' tc-orange ')) {
                $font['color'] = 'EA580C';
            }

            // Parse safe TinyMCE inline styles
            $styleAttr = $el->getAttribute('style');
            if ($styleAttr !== '') {
                if (preg_match('/font-size\s*:\s*(\d+(?:\.\d+)?)\s*(pt|px)/i', $styleAttr, $sm)) {
                    $num = (float) $sm[1];
                    $font['size'] = (int) round(strtolower($sm[2]) === 'px' ? $num * 0.75 : $num);
                }
                if (preg_match('/font-family\s*:\s*([^;]+)/i', $styleAttr, $fm2)) {
                    $first = trim(explode(',', $fm2[1])[0], " \t\n\r\0\x0B'\"");
                    if ($first !== '') {
                        $font['name'] = $first;
                    }
                }
                if (preg_match('/line-height\s*:\s*(\d+(?:\.\d+)?)(?=\s*(?:;|$))/i', $styleAttr, $lm)) {
                    $fontLh = (float) $lm[1];
                    if ($fontLh >= 0.8 && $fontLh <= 3.0) {
                        $para['lineHeight'] = $fontLh;
                    }
                }
                if (preg_match('/(?:^|;)\s*color\s*:\s*#([0-9a-f]{6})\b/i', $styleAttr, $cm)) {
                    $font['color'] = strtoupper($cm[1]);
                }
            }
        };

        $walk = function (\DOMNode $container) use (&$walk, $section, $project, $resolveAlign, $applyClassStyles, $isDaftarPustaka): void {
            foreach ($container->childNodes as $node) {
                if ($node instanceof \DOMText) {
                    $text = trim($node->nodeValue ?? '');
                    if ($text !== '') {
                        $pStyle = $isDaftarPustaka
                            ? ['alignment' => Jc::LEFT, 'spaceBefore' => 0, 'spaceAfter' => 120, 'lineHeight' => 1.0, 'indentation' => ['left' => 709, 'hanging' => 709]]
                            : ['alignment' => Jc::BOTH, 'spaceBefore' => 0, 'spaceAfter' => 120, 'lineHeight' => 2.0];
                        $section->addText($text, ['size' => 12, 'name' => 'Times New Roman'], $pStyle);
                    }
                    continue;
                }

                if (! ($node instanceof \DOMElement)) {
                    continue;
                }

                $tag = strtolower($node->tagName);

                if (in_array($tag, ['h1', 'h2', 'h3', 'h4'], true)) {
                    $text = trim($node->textContent);
                    if ($text !== '') {
                        if ($tag === 'h1') {
                            $size = 16;
                            $pStyle = ['alignment' => Jc::CENTER, 'spaceBefore' => 0, 'spaceAfter' => 240, 'lineHeight' => 2.0];
                        } elseif ($tag === 'h2' || $tag === 'h3') {
                            $size = 14;
                            $pStyle = ['alignment' => Jc::LEFT, 'spaceBefore' => 120, 'spaceAfter' => 120, 'lineHeight' => 2.0];
                        } else {
                            $size = 13;
                            $pStyle = ['alignment' => Jc::LEFT, 'spaceBefore' => 120, 'spaceAfter' => 120, 'lineHeight' => 2.0];
                        }
                        if (($align = $resolveAlign($node)) !== null) {
                            $pStyle['alignment'] = $align;
                        }
                        $fontStyle = ['bold' => true, 'size' => $size, 'name' => 'Times New Roman'];
                        $applyClassStyles($node, $fontStyle, $pStyle);
                        $section->addText($text, $fontStyle, $pStyle);
                    }
                } elseif ($tag === 'p' || $tag === 'blockquote') {
                    $imgNodes = $node->getElementsByTagName('img');
                    if ($imgNodes->length > 0) {
                        foreach ($imgNodes as $img) {
                            $this->appendImageToWordSection($section, $img->getAttribute('src'), $img->getAttribute('alt'), $project);
                        }
                    }
                    $text = trim($node->textContent);
                    if ($text !== '') {
                        if ($tag === 'blockquote') {
                            $pStyle = ['alignment' => Jc::BOTH, 'spaceBefore' => 0, 'spaceAfter' => 120, 'lineHeight' => 1.0, 'indentation' => ['left' => 709]];
                        } elseif ($isDaftarPustaka) {
                            $pStyle = ['alignment' => Jc::LEFT, 'spaceBefore' => 0, 'spaceAfter' => 120, 'lineHeight' => 1.0, 'indentation' => ['left' => 709, 'hanging' => 709]];
                        } else {
                            $pStyle = ['alignment' => Jc::BOTH, 'spaceBefore' => 0, 'spaceAfter' => 120, 'lineHeight' => 2.0];
                        }
                        if (($align = $resolveAlign($node)) !== null) {
                            $pStyle['alignment'] = $align;
                        }
                        $fontStyle = ['size' => 12, 'name' => 'Times New Roman'];
                        $applyClassStyles($node, $fontStyle, $pStyle);
                        $spans = $node->getElementsByTagName('span');
                        if ($spans->length === 1 && trim($spans->item(0)->textContent ?? '') === $text) {
                            $applyClassStyles($spans->item(0), $fontStyle, $pStyle);
                        }
                        if ($node->getElementsByTagName('strong')->length > 0 && trim($node->getElementsByTagName('strong')->item(0)->textContent ?? '') === $text) {
                            $fontStyle['bold'] = true;
                        }
                        $section->addText($this->cleanWordText($text), $fontStyle, $pStyle);
                    }
                } elseif ($tag === 'hr') {
                    $section->addText('────────────────────────────────────────', ['color' => 'CBD5E1', 'size' => 8], ['alignment' => Jc::CENTER, 'spaceBefore' => 80, 'spaceAfter' => 80]);
                } elseif ($tag === 'ul' || $tag === 'ol') {
                    $index = 1;
                    foreach ($node->childNodes as $li) {
                        if ($li instanceof \DOMElement && strtolower($li->tagName) === 'li') {
                            $text = trim($this->cleanWordText($li->textContent));
                            if ($text !== '') {
                                $prefix = $tag === 'ol' ? "{$index}. " : '• ';
                                $pStyle = $isDaftarPustaka
                                    ? ['alignment' => Jc::LEFT, 'spaceBefore' => 0, 'spaceAfter' => 120, 'lineHeight' => 1.0, 'indentation' => ['left' => 709, 'hanging' => 709]]
                                    : ['alignment' => Jc::BOTH, 'indentation' => ['left' => 360], 'spaceBefore' => 0, 'spaceAfter' => 120, 'lineHeight' => 2.0];
                                if (($align = $resolveAlign($li)) !== null) {
                                    $pStyle['alignment'] = $align;
                                }
                                $fontStyle = ['size' => 12, 'name' => 'Times New Roman'];
                                $applyClassStyles($li, $fontStyle, $pStyle);
                                $section->addText($prefix . $text, $fontStyle, $pStyle);
                                $index++;
                            }
                        }
                    }
                } elseif ($tag === 'pre') {
                    $text = trim($this->cleanWordText($node->textContent));
                    if ($text !== '') {
                        $lines = preg_split('/\r?\n/', $text) ?: [$text];
                        foreach ($lines as $line) {
                            $section->addText($line, ['name' => 'Lucida Console', 'size' => 10], ['alignment' => Jc::LEFT, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.0]);
                        }
                        $section->addTextBreak(1);
                    }
                } elseif ($tag === 'table') {
                    $rows = $node->getElementsByTagName('tr');
                    if ($rows->length > 0) {
                        $tableRowsData = [];
                        foreach ($rows as $row) {
                            $cellsData = [];
                            foreach ($row->childNodes as $cell) {
                                if ($cell instanceof \DOMElement && in_array(strtolower($cell->tagName), ['th', 'td'], true)) {
                                    $cellsData[] = [
                                        'isHeader' => strtolower($cell->tagName) === 'th',
                                        'text' => trim($this->cleanWordText($cell->textContent)),
                                    ];
                                }
                            }
                            if (! empty($cellsData)) {
                                $tableRowsData[] = $cellsData;
                            }
                        }

                        if (! empty($tableRowsData)) {
                            $tbl = $section->addTable(['borderSize' => 6, 'borderColor' => '64748B', 'cellMargin' => 60]);
                            foreach ($tableRowsData as $cellsData) {
                                $tbl->addRow();
                                foreach ($cellsData as $cellInfo) {
                                    $font = $cellInfo['isHeader']
                                        ? ['bold' => true, 'size' => 9, 'name' => 'Arial']
                                        : ['size' => 9, 'name' => 'Arial'];
                                    $para = $cellInfo['isHeader']
                                        ? ['alignment' => Jc::CENTER, 'spaceBefore' => 40, 'spaceAfter' => 40, 'lineHeight' => 1.0]
                                        : ['alignment' => Jc::LEFT, 'spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.0];
                                    $tbl->addCell(2200)->addText($cellInfo['text'], $font, $para);
                                }
                            }
                            $section->addTextBreak(1);
                        }
                    }
                } elseif ($tag === 'figure') {
                    $classAttr = ' ' . $node->getAttribute('class') . ' ';
                    $width = 360;
                    if (str_contains($classAttr, ' w-25 ')) {
                        $width = 120;
                    } elseif (str_contains($classAttr, ' w-50 ')) {
                        $width = 225;
                    } elseif (str_contains($classAttr, ' w-75 ')) {
                        $width = 335;
                    } elseif (str_contains($classAttr, ' w-100 ')) {
                        $width = 440;
                    }

                    $alignment = Jc::CENTER;
                    if (str_contains($classAttr, ' align-left ')) {
                        $alignment = Jc::LEFT;
                    } elseif (str_contains($classAttr, ' align-right ')) {
                        $alignment = Jc::RIGHT;
                    }

                    $imgNodes = $node->getElementsByTagName('img');
                    $captionNodes = $node->getElementsByTagName('figcaption');
                    $caption = $captionNodes->length > 0 ? trim($captionNodes->item(0)->textContent ?? '') : '';

                    if ($imgNodes->length > 0) {
                        $img = $imgNodes->item(0);
                        if ($caption === '') {
                            $caption = trim($img->getAttribute('alt'));
                        }
                        $this->appendImageToWordSection($section, $img->getAttribute('src'), $caption, $project, $width, $alignment);
                    } elseif ($caption !== '') {
                        $section->addText($caption, ['size' => 10, 'name' => 'Times New Roman'], ['alignment' => $alignment, 'spaceBefore' => 120, 'spaceAfter' => 120, 'lineHeight' => 1.0]);
                    }
                } elseif ($tag === 'img') {
                    $this->appendImageToWordSection($section, $node->getAttribute('src'), $node->getAttribute('alt'), $project);
                } elseif (in_array($tag, ['div', 'section'], true)) {
                    $walk($node);
                }
            }
        };

        $walk($root);
    }

    private function appendImageToWordSection($section, string $src, string $alt, CapstoneProject $project, int $width = 360, string $alignment = Jc::CENTER): void
    {
        if (str_contains($src, 'logo_unsub.png')) {
            $logoPath = is_file(public_path('images/logo_unsub.png'))
                ? public_path('images/logo_unsub.png')
                : (is_file(public_path('logo_unsub.png')) ? public_path('logo_unsub.png') : null);
            if ($logoPath !== null) {
                try {
                    $section->addImage($logoPath, [
                        'width' => min($width, 110),
                        'alignment' => $alignment,
                    ]);
                } catch (\Throwable) {
                    // Skip cleanly if image reader unavailable
                }
            }

            return;
        }

        if (preg_match('/\/capstone\/laporan\/' . $project->id . '\/image\/([^"\'?#]+)/i', $src, $m)) {
            $safeName = basename($m[1]);
            $relativePath = "capstone-reports/{$project->id}/{$safeName}";
            if (Storage::disk('public')->exists($relativePath)) {
                try {
                    $section->addImage(Storage::disk('public')->path($relativePath), [
                        'width' => $width,
                        'alignment' => $alignment,
                    ]);
                    if (trim($alt) !== '') {
                        $section->addText(trim($alt), ['size' => 10, 'name' => 'Times New Roman'], ['alignment' => $alignment, 'spaceBefore' => 120, 'spaceAfter' => 120, 'lineHeight' => 1.0]);
                    }
                } catch (\Throwable) {
                    $section->addText('[Gambar: ' . ($alt ?: $safeName) . ']', ['italic' => true, 'size' => 10, 'name' => 'Times New Roman']);
                }
            }
        }
    }
}
