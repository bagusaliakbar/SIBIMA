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
        $capstoneActivePeriod = null;
        try {
            $activePeriod = AcademicPeriod::active();
            $capstoneActivePeriod = AcademicPeriod::activeFor('capstone');
        } catch (\Throwable $e) {
            $activePeriod = null;
            $capstoneActivePeriod = null;
        }

        $configuredModules = config('modules.items', []);
        $role = $user->role ?? 'mahasiswa';
        $isAlumniEligible = $user->isAlumniEligible();
        $isCapstoneEligible = $user->isCapstoneEligible($capstoneActivePeriod);
        $effectiveSemester = $role === 'mahasiswa' ? $user->getEffectiveSemester($capstoneActivePeriod) : null;

        $lastModuleKey = session('active_module') ?? $request->cookie('sibima_last_module');
        $lastModule = ($lastModuleKey
            && isset($configuredModules[$lastModuleKey])
            && ($configuredModules[$lastModuleKey]['is_available'] ?? false)
            && ($lastModuleKey !== 'alumni' || $isAlumniEligible)
            && ($lastModuleKey !== 'capstone' || $isCapstoneEligible)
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

        $mitraPreviewDisabledKeys = ['perwalian', 'skripsi', 'capstone'];

        $modules = collect($configuredModules)
            ->filter(fn (array $mod) => in_array($role, $mod['roles'] ?? [], true)
                || ($role === 'mitra' && in_array($mod['key'], $mitraPreviewDisabledKeys, true)))
            ->map(function (array $mod) use ($activePeriod, $role, $thesisSummary, $activeThesisCount, $lastModuleKey, $isAlumniEligible, $isCapstoneEligible, $effectiveSemester) {
                $isRoleAllowed = in_array($role, $mod['roles'] ?? [], true);
                if (! $isRoleAllowed) {
                    return array_merge($mod, [
                        'is_available' => false,
                        'is_disabled' => true,
                        'disabled_badge' => 'Khusus Civitas Internal',
                        'is_locked' => false,
                        'lock_type' => null,
                        'lock_badge' => null,
                        'lock_title' => null,
                        'lock_message' => null,
                        'status_text' => 'Khusus Civitas Internal',
                        'is_last' => false,
                        'switch_url' => null,
                    ]);
                }

                $statusText = match ($mod['key']) {
                    'skripsi', 'perwalian', 'mbkm', 'capstone', 'tracer_study' => $activePeriod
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
                $isAlumniLocked = $isAvailable && $mod['key'] === 'alumni' && ! $isAlumniEligible;
                $isCapstoneLocked = $isAvailable && $mod['key'] === 'capstone' && ! $isCapstoneEligible;
                $isLocked = $isAlumniLocked || $isCapstoneLocked;

                $lockBadge = null;
                $lockTitle = null;
                $lockMessage = null;
                $lockType = null;

                if ($isAlumniLocked) {
                    $lockType = 'alumni';
                    $lockBadge = 'Khusus Lulusan';
                    $lockTitle = 'Anda Belum Berstatus Alumni';
                    $lockMessage = 'Modul Pengelolaan Alumni hanya dapat diakses setelah status kelulusan Anda terverifikasi di sistem.';
                } elseif ($isCapstoneLocked) {
                    if ($role === 'dosen') {
                        $lockType = 'capstone_dosen';
                        $lockBadge = 'Khusus Dosen Capstone';
                        $lockTitle = 'Khusus Dosen Capstone Terplot';
                        $lockMessage = 'Modul Bimbingan Capstone Project hanya dapat diakses oleh dosen yang telah diplot oleh Kaprodi melalui menu Plot Dosen Capstone.';
                    } else {
                        $lockType = 'capstone';
                        $lockBadge = 'Khusus Semester 6';
                        $lockTitle = 'Modul Khusus Mahasiswa Semester 6';
                        $semInfo = $effectiveSemester ? "Saat ini Anda terdeteksi berada di Semester {$effectiveSemester}." : 'Data angkatan/semester Anda belum tercatat di sistem.';
                        $lockMessage = "Modul Bimbingan Capstone Project aktif otomatis untuk mahasiswa Semester 6. {$semInfo} Jika Anda mahasiswa Semester > 6 yang sudah pernah mengambil atau mengulang Capstone Project, silakan hubungi Kaprodi agar data tim Anda diinput ke sistem.";
                    }
                }

                return array_merge($mod, [
                    'is_available' => $isAvailable,
                    'is_disabled' => false,
                    'disabled_badge' => null,
                    'is_locked' => $isLocked,
                    'lock_type' => $lockType,
                    'lock_badge' => $lockBadge,
                    'lock_title' => $lockTitle,
                    'lock_message' => $lockMessage,
                    'status_text' => ! $isAvailable
                        ? 'Sedang dalam pengembangan'
                        : ($isLocked ? $lockBadge : $statusText),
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
            $activeBirthdays = User::query()
                ->activeBirthdayCelebrants()
                ->selectRaw('id, name, role, identifier, email, birth_date, CASE WHEN avatar IS NOT NULL AND avatar != "" THEN 1 ELSE 0 END as has_avatar')
                ->orderByRaw("CASE WHEN role = 'dosen' THEN 1 WHEN role = 'kaprodi' THEN 2 ELSE 3 END")
                ->orderBy('name')
                ->get()
                ->each(function ($u) {
                    $u->birthday_label = ucfirst((string) $u->role);
                    $u->is_birthday_alumni = false;
                });

            $activeIds = $activeBirthdays->pluck('id')->all();
            $alumniBirthdays = User::query()
                ->graduatedAlumniBirthdayCelebrants()
                ->when(! empty($activeIds), fn ($q) => $q->whereNotIn('id', $activeIds))
                ->selectRaw('id, name, role, identifier, email, birth_date, CASE WHEN avatar IS NOT NULL AND avatar != "" THEN 1 ELSE 0 END as has_avatar')
                ->orderBy('name')
                ->get()
                ->each(function ($u) {
                    $u->birthday_label = 'Alumni';
                    $u->is_birthday_alumni = true;
                });

            $todayBirthdays = $activeBirthdays->concat($alumniBirthdays)->values();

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

        if ($module === 'capstone' && ! $user->isCapstoneEligible()) {
            if ($user->role === 'dosen') {
                $msg = 'Modul Bimbingan Capstone Project hanya dapat diakses oleh dosen yang telah diplot oleh Kaprodi melalui menu Plot Dosen Capstone.';

                return redirect()->route('portal.index')
                    ->with('capstone_locked', true)
                    ->with('locked_title', 'Khusus Dosen Capstone Terplot')
                    ->with('locked_message', $msg);
            }

            $sem = $user->getEffectiveSemester();
            $semInfo = $sem ? "Saat ini Anda terdeteksi berada di Semester {$sem}." : 'Data angkatan/semester Anda belum tercatat di sistem.';
            $msg = "Modul Bimbingan Capstone Project aktif otomatis untuk mahasiswa Semester 6. {$semInfo} Jika Anda mahasiswa Semester > 6 yang sudah pernah mengambil atau mengulang Capstone Project, silakan hubungi Kaprodi agar data tim Anda diinput ke sistem.";

            return redirect()->route('portal.index')
                ->with('capstone_locked', true)
                ->with('locked_title', 'Modul Khusus Mahasiswa Semester 6')
                ->with('locked_message', $msg)
                ->with('info', $msg);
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
