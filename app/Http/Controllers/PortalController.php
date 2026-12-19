<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\BirthdayWish;
use App\Models\SatisfactionSurvey;
use App\Models\Setting;
use App\Models\Thesis;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PortalController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $activePeriod = null;
        try {
            $activePeriod = AcademicPeriod::active();
        } catch (\Throwable $e) {
            $activePeriod = null;
        }

        $configuredModules = config('modules.items', []);
        $role = $user->role ?? 'mahasiswa';
        $isAlumniEligible = $user->isAlumniEligible();

        $lastModuleKey = session('active_module') ?? $request->cookie('sibima_last_module');
        $lastModule = ($lastModuleKey
            && isset($configuredModules[$lastModuleKey])
            && ($configuredModules[$lastModuleKey]['is_available'] ?? false)
            && ($lastModuleKey !== 'alumni' || $isAlumniEligible)
            && in_array($role, $configuredModules[$lastModuleKey]['roles'] ?? [], true))
            ? $configuredModules[$lastModuleKey]
            : null;

        $thesisSummary = null;
        $activeThesisCount = null;
        if ($role === 'mahasiswa') {
            $thesis = Thesis::where('student_id', $user->id)->first();
            $thesisSummary = $thesis ? $thesis->getCurrentAcademicStage()['label'] : 'Belum mengajukan judul';
        } elseif ($role === 'dosen') {
            $activeThesisCount = Thesis::where(function ($q) use ($user) {
                $q->where('pembimbing1_id', $user->id)
                    ->orWhere('pembimbing2_id', $user->id);
            })->where('status', 'active')->count();
        } elseif (in_array($role, ['admin', 'kaprodi'], true)) {
            $activeThesisCount = Thesis::where('status', 'active')->count();
        }

        $modules = collect($configuredModules)
            ->filter(fn (array $mod) => in_array($role, $mod['roles'] ?? [], true))
            ->map(function (array $mod) use ($activePeriod, $role, $thesisSummary, $activeThesisCount, $lastModuleKey, $isAlumniEligible) {
                $statusText = match ($mod['key']) {
                    'skripsi', 'perwalian', 'mbkm', 'tracer_study' => $activePeriod
                        ? 'Periode: ' . $activePeriod->name
                        : 'Periode belum aktif',
                    'executive' => $activePeriod
                        ? 'Periode: ' . $activePeriod->name
                        : 'Ringkasan Lintas Modul',
                    'alumni' => 'Direktori & Pelacakan Karier Lulusan',
                    'sistem' => 'Panel Pengaturan & Pemeliharaan',
                    default => '',
                };

                $isAvailable = (bool) ($mod['is_available'] ?? false);
                $isLocked = $isAvailable && $mod['key'] === 'alumni' && ! $isAlumniEligible;

                return array_merge($mod, [
                    'is_available' => $isAvailable,
                    'is_locked' => $isLocked,
                    'lock_title' => $isLocked ? 'Anda Belum Berstatus Alumni' : null,
                    'lock_message' => $isLocked
                        ? 'Modul Pengelolaan Alumni hanya dapat diakses setelah status kelulusan Anda terverifikasi di sistem.'
                        : null,
                    'status_text' => ! $isAvailable
                        ? 'Sedang dalam pengembangan'
                        : ($isLocked ? 'Khusus Lulusan / Alumni' : $statusText),
                    'is_last' => $isAvailable && ! $isLocked && $lastModuleKey === $mod['key'],
                    'switch_url' => ($isAvailable && ! $isLocked) ? route('portal.switch', $mod['key']) : null,
                ]);
            })
            ->values()
            ->all();

        $showDosenSurveyReminder = false;
        if ($role === 'dosen') {
            $reminderEnabled = true;
            try {
                $reminderEnabled = (string) Setting::get('dosen_survey_reminder_enabled', '1') === '1';
            } catch (\Throwable $e) {
                $reminderEnabled = true;
            }

            if ($reminderEnabled) {
                try {
                    $alreadySubmitted = SatisfactionSurvey::where('category', 'dosen')
                        ->where('user_id', $user->id)
                        ->when(
                            $activePeriod,
                            fn ($q) => $q->where('academic_period_id', $activePeriod->id),
                            fn ($q) => $q->where('survey_year', (int) date('Y'))
                        )
                        ->exists();
                    $showDosenSurveyReminder = ! $alreadySubmitted;
                } catch (\Throwable $e) {
                    $showDosenSurveyReminder = false;
                }
            }
        }

        $showMahasiswaSurveyReminder = false;
        $pendingMahasiswaSurveys = [];
        if ($role === 'mahasiswa' && ! $isAlumniEligible) {
            $mhsReminderEnabled = true;
            try {
                $mhsReminderEnabled = (string) Setting::get('mahasiswa_survey_reminder_enabled', '1') === '1';
            } catch (\Throwable $e) {
                $mhsReminderEnabled = true;
            }

            if ($mhsReminderEnabled) {
                try {
                    $submittedCats = SatisfactionSurvey::whereIn('category', ['mahasiswa', 'mahasiswa_pendidikan'])
                        ->where('user_id', $user->id)
                        ->when(
                            $activePeriod,
                            fn ($q) => $q->where('academic_period_id', $activePeriod->id),
                            fn ($q) => $q->where('survey_year', (int) date('Y'))
                        )
                        ->pluck('category')
                        ->all();

                    foreach (['mahasiswa', 'mahasiswa_pendidikan'] as $catKey) {
                        if (! in_array($catKey, $submittedCats, true)) {
                            $pendingMahasiswaSurveys[] = [
                                'key' => $catKey,
                                'title' => SatisfactionSurvey::CATEGORIES[$catKey]['title'],
                                'url' => route('tracer-study.satisfaction.form', $catKey),
                            ];
                        }
                    }

                    $showMahasiswaSurveyReminder = count($pendingMahasiswaSurveys) > 0;
                } catch (\Throwable $e) {
                    $showMahasiswaSurveyReminder = false;
                    $pendingMahasiswaSurveys = [];
                }
            }
        }

        $showMitraSurveyReminder = false;
        if ($role === 'mitra') {
            $mitraReminderEnabled = true;
            try {
                $mitraReminderEnabled = (string) Setting::get('mitra_survey_reminder_enabled', '1') === '1';
            } catch (\Throwable $e) {
                $mitraReminderEnabled = true;
            }

            if ($mitraReminderEnabled) {
                try {
                    $alreadySubmitted = SatisfactionSurvey::where('category', 'mitra')
                        ->where('user_id', $user->id)
                        ->when(
                            $activePeriod,
                            fn ($q) => $q->where('academic_period_id', $activePeriod->id),
                            fn ($q) => $q->where('survey_year', (int) date('Y'))
                        )
                        ->exists();
                    $showMitraSurveyReminder = ! $alreadySubmitted;
                } catch (\Throwable $e) {
                    $showMitraSurveyReminder = false;
                }
            }
        }

        $whatsappMaintenance = false;
        try {
            $whatsappMaintenance = ! Setting::isWhatsAppEnabled() || Setting::isWhatsAppCircuitTripped();
        } catch (\Throwable $e) {
            $showMitraSurveyReminder = false;
        if ($role === 'mitra') {
            $mitraReminderEnabled = true;
            try {
                $mitraReminderEnabled = (string) Setting::get('mitra_survey_reminder_enabled', '1') === '1';
            } catch (\Throwable $e) {
                $mitraReminderEnabled = true;
            }

            if ($mitraReminderEnabled) {
                try {
                    $alreadySubmitted = SatisfactionSurvey::where('category', 'mitra')
                        ->where('user_id', $user->id)
                        ->when(
                            $activePeriod,
                            fn ($q) => $q->where('academic_period_id', $activePeriod->id),
                            fn ($q) => $q->where('survey_year', (int) date('Y'))
                        )
                        ->exists();
                    $showMitraSurveyReminder = ! $alreadySubmitted;
                } catch (\Throwable $e) {
                    $showMitraSurveyReminder = false;
                }
            }
        }

        $whatsappMaintenance = false;
        }

        $todayBirthdays = collect();
        $wishedUserIds = [];
        try {
            $todayBirthdays = User::query()
                ->birthdayToday()
                ->selectRaw('id, name, role, identifier, email, birth_date, CASE WHEN avatar IS NOT NULL AND avatar != "" THEN 1 ELSE 0 END as has_avatar')
                ->orderByRaw("CASE WHEN role = 'dosen' THEN 1 WHEN role = 'kaprodi' THEN 2 ELSE 3 END")
                ->orderBy('name')
                ->get();

            if ($todayBirthdays->isNotEmpty()) {
                $wishedUserIds = BirthdayWish::where('from_user_id', $user->id)
                    ->where('year', now()->year)
                    ->pluck('to_user_id')
                    ->toArray();
            }
        } catch (\Throwable $e) {
            $todayBirthdays = collect();
            $wishedUserIds = [];
        }

        return view('portal.index', compact(
            'user',
            'activePeriod',
            'lastModule',
            'modules',
            'showDosenSurveyReminder',
            'showMahasiswaSurveyReminder',
            'pendingMahasiswaSurveys',
            'showMitraSurveyReminder',
            'whatsappMaintenance',
            'todayBirthdays',
            'wishedUserIds'
        ));
    }

    public function switch(Request $request, string $module)
    {
        $configuredModules = config('modules.items', []);
        if (! isset($configuredModules[$module])) {
            abort(404);
        }

        $target = $configuredModules[$module];
        $user = Auth::user();
        if (! in_array($user->role, $target['roles'] ?? [], true)) {
            abort(403);
        }

        if (! ($target['is_available'] ?? false)) {
            return redirect()->route('portal.index')
                ->with('info', "Modul {$target['name']} segera hadir (Coming Soon).");
        }

        if ($module === 'alumni' && ! $user->isAlumniEligible()) {
            return redirect()->route('portal.index')
                ->with('alumni_locked', true)
                ->with('info', 'Modul Pengelolaan Alumni hanya aktif bagi mahasiswa yang sudah dinyatakan lulus / menjadi alumni.');
        }

        $request->session()->put('active_module', $module);
        cookie()->queue('sibima_last_module', $module, 60 * 24 * 30);

        if ($module === 'tracer_study') {
            if (in_array($user->role, ['dosen', 'mitra'], true) || ($user->role === 'mahasiswa' && ! $user->isAlumniEligible())) {
                return redirect()->route('tracer-study.employer-surveys');
            }
            if ($user->role === 'mahasiswa') {
                return redirect()->route('tracer-study.questionnaire');
            }
        }

        return redirect()->route($target['route']);
    }
}
