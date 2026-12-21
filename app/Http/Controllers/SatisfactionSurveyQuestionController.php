<?php

namespace App\Http\Controllers;

use App\Models\SatisfactionSurvey;
use App\Models\SatisfactionSurveyQuestion;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SatisfactionSurveyQuestionController extends Controller
{
    private function ensureManager(): User
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Hanya Admin atau Kaprodi yang dapat mengelola instrumen survei.');
        }

        return $user;
    }

    private function parseScaleOptions(Request $request, string $category): array
    {
        $scores = $request->input('scale_scores', []);
        $labels = $request->input('scale_labels', []);

        $options = [];
        $seenScores = [];
        foreach ($scores as $idx => $rawScore) {
            $label = trim((string) ($labels[$idx] ?? ''));
            if (! is_numeric($rawScore) || $label === '') {
                continue;
            }
            $score = (int) $rawScore;
            if ($score < 1 || $score > 10 || isset($seenScores[$score])) {
                continue;
            }
            $seenScores[$score] = true;
            $options[] = [
                'score' => $score,
                'label' => $label,
            ];
        }

        if (count($options) < 2) {
            return $category === 'pengguna_lulusan'
                ? SatisfactionSurveyQuestion::EMPLOYER_SCALE_OPTIONS
                : SatisfactionSurveyQuestion::DEFAULT_SCALE_OPTIONS;
        }

        usort($options, fn (array $a, array $b) => $b['score'] <=> $a['score']);

        return $options;
    }

    public function index(Request $request)
    {
        $this->ensureManager();

        $categories = SatisfactionSurvey::CATEGORIES;
        $selectedCategory = (string) $request->query('category', 'dosen');
        if (! array_key_exists($selectedCategory, $categories)) {
            $selectedCategory = 'dosen';
        }

        foreach (array_keys($categories) as $catKey) {
            SatisfactionSurveyQuestion::ensureSeededForCategory($catKey);
        }

        $questions = SatisfactionSurveyQuestion::query()
            ->where('category', $selectedCategory)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $sections = $questions->groupBy('section_title');
        $existingSectionTitles = $sections->keys()->values()->all();

        $categoryCounts = SatisfactionSurveyQuestion::query()
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $defaultScale = $questions->first()?->effectiveScaleOptions()
            ?? ($selectedCategory === 'pengguna_lulusan'
                ? SatisfactionSurveyQuestion::EMPLOYER_SCALE_OPTIONS
                : SatisfactionSurveyQuestion::DEFAULT_SCALE_OPTIONS);

        $reminderEnabled = (string) Setting::get('dosen_survey_reminder_enabled', '1') === '1';
        $mahasiswaReminderEnabled = (string) Setting::get('mahasiswa_survey_reminder_enabled', '1') === '1';
        $mitraReminderEnabled = (string) Setting::get('mitra_survey_reminder_enabled', '1') === '1';
        $seminarDefenseGateEnabled = SatisfactionSurvey::isSeminarDefenseGateEnabled();

        return view('tracer-study.manage_surveys', compact(
            'categories',
            'selectedCategory',
            'questions',
            'sections',
            'existingSectionTitles',
            'categoryCounts',
            'defaultScale',
            'reminderEnabled',
            'mahasiswaReminderEnabled',
            'mitraReminderEnabled',
            'seminarDefenseGateEnabled'
        ));
    }

    public function toggleReminder(Request $request)
    {
        $this->ensureManager();
        $current = (string) Setting::get('dosen_survey_reminder_enabled', '1') === '1';
        $next = ! $current;
        Setting::set('dosen_survey_reminder_enabled', $next ? '1' : '0', 'boolean');

        $statusLabel = $next ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Himbauan pengisian survei kepuasan saat dosen login berhasil {$statusLabel}.");
    }

    public function toggleMahasiswaReminder(Request $request)
    {
        $this->ensureManager();
        $current = (string) Setting::get('mahasiswa_survey_reminder_enabled', '1') === '1';
        $next = ! $current;
        Setting::set('mahasiswa_survey_reminder_enabled', $next ? '1' : '0', 'boolean');

        $statusLabel = $next ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Himbauan pengisian survei kepuasan saat mahasiswa login berhasil {$statusLabel}.");
    }

    public function toggleMitraReminder(Request $request)
    {
        $this->ensureManager();
        $current = (string) Setting::get('mitra_survey_reminder_enabled', '1') === '1';
        $next = ! $current;
        Setting::set('mitra_survey_reminder_enabled', $next ? '1' : '0', 'boolean');

        $statusLabel = $next ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Himbauan pengisian survei kepuasan saat mitra login berhasil {$statusLabel}.");
    }

    public function toggleSeminarDefenseGate(Request $request)
    {
        $this->ensureManager();
        $current = SatisfactionSurvey::isSeminarDefenseGateEnabled();
        $next = ! $current;
        Setting::set('require_survey_before_seminar_defense', $next ? '1' : '0', 'boolean');

        $statusLabel = $next ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Kewajiban survei kepuasan sebelum pendaftaran Seminar Proposal & Sidang Skripsi berhasil {$statusLabel}.");
    }

    public function store(Request $request)
    {
        $this->ensureManager();

        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(SatisfactionSurvey::CATEGORIES))],
            'section_title' => ['required', 'string', 'max:255'],
            'question_text' => ['required', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'scale_scores' => ['nullable', 'array'],
            'scale_labels' => ['nullable', 'array'],
        ]);

        $category = $validated['category'];
        $scaleOptions = $this->parseScaleOptions($request, $category);

        $baseKey = Str::of($validated['question_text'])->slug('_')->limit(42, '')->toString();
        if ($baseKey === '') {
            $baseKey = 'item';
        }
        $questionKey = 'q_' . $baseKey . '_' . Str::lower(Str::random(4));

        $nextOrder = $validated['sort_order'] ?? (
            ((int) SatisfactionSurveyQuestion::where('category', $category)->max('sort_order')) + 1
        );

        SatisfactionSurveyQuestion::create([
            'category' => $category,
            'section_title' => trim($validated['section_title']),
            'question_key' => $questionKey,
            'question_text' => trim($validated['question_text']),
            'scale_options' => $scaleOptions,
            'sort_order' => $nextOrder,
            'is_active' => true,
        ]);

        return redirect()
            ->route('tracer-study.manage-surveys.index', ['category' => $category])
            ->with('success', 'Pertanyaan / pernyataan survei berhasil ditambahkan.');
    }

    public function update(Request $request, SatisfactionSurveyQuestion $question)
    {
        $this->ensureManager();

        $validated = $request->validate([
            'section_title' => ['required', 'string', 'max:255'],
            'question_text' => ['required', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
            'scale_scores' => ['nullable', 'array'],
            'scale_labels' => ['nullable', 'array'],
        ]);

        $scaleOptions = $this->parseScaleOptions($request, $question->category);

        $question->update([
            'section_title' => trim($validated['section_title']),
            'question_text' => trim($validated['question_text']),
            'sort_order' => $validated['sort_order'] ?? $question->sort_order,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $question->is_active,
            'scale_options' => $scaleOptions,
        ]);

        return redirect()
            ->route('tracer-study.manage-surveys.index', ['category' => $question->category])
            ->with('success', 'Pertanyaan / poin survei berhasil diperbarui.');
    }

    public function bulkUpdateScale(Request $request)
    {
        $this->ensureManager();

        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(SatisfactionSurvey::CATEGORIES))],
            'scale_scores' => ['required', 'array', 'min:2'],
            'scale_labels' => ['required', 'array', 'min:2'],
        ]);

        $category = $validated['category'];
        $scaleOptions = $this->parseScaleOptions($request, $category);

        SatisfactionSurveyQuestion::where('category', $category)
            ->update(['scale_options' => $scaleOptions]);

        return redirect()
            ->route('tracer-study.manage-surveys.index', ['category' => $category])
            ->with('success', 'Skala poin penilaian untuk seluruh pertanyaan kategori ini berhasil diperbarui.');
    }

    public function toggle(SatisfactionSurveyQuestion $question)
    {
        $this->ensureManager();
        $question->update(['is_active' => ! $question->is_active]);

        return redirect()
            ->route('tracer-study.manage-surveys.index', ['category' => $question->category])
            ->with('success', 'Status pertanyaan survei berhasil diubah.');
    }

    public function destroy(SatisfactionSurveyQuestion $question)
    {
        $this->ensureManager();
        $category = $question->category;
        $question->delete();

        return redirect()
            ->route('tracer-study.manage-surveys.index', ['category' => $category])
            ->with('success', 'Pertanyaan survei berhasil dihapus.');
    }
}
