<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\Thesis;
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
            && (! in_array($lastModuleKey, ['alumni', 'tracer_study'], true) || $isAlumniEligible)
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
                    'skripsi', 'perwalian', 'mbkm' => $activePeriod
                        ? 'Periode: ' . $activePeriod->name
                        : 'Periode belum aktif',
                    'executive' => $activePeriod
                        ? 'Periode: ' . $activePeriod->name
                        : 'Ringkasan Lintas Modul',
                    'alumni' => 'Direktori & Pelacakan Karier Lulusan',
                    'tracer_study' => 'Kuesioner Dikti & Kepuasan Pengguna',
                    'sistem' => 'Panel Pengaturan & Pemeliharaan',
                    default => '',
                };

                $isAvailable = (bool) ($mod['is_available'] ?? false);
                $isLocked = $isAvailable && in_array($mod['key'], ['alumni', 'tracer_study'], true) && ! $isAlumniEligible;

                return array_merge($mod, [
                    'is_available' => $isAvailable,
                    'is_locked' => $isLocked,
                    'lock_title' => $isLocked ? 'Anda Belum Berstatus Alumni' : null,
                    'lock_message' => $isLocked
                        ? "Modul {$mod['name']} hanya dapat diakses setelah status kelulusan Anda terverifikasi di sistem."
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

        return view('portal.index', compact(
            'user',
            'activePeriod',
            'lastModule',
            'modules'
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

        if (in_array($module, ['alumni', 'tracer_study'], true) && ! $user->isAlumniEligible()) {
            return redirect()->route('portal.index')
                ->with('alumni_locked', true)
                ->with('info', "Modul {$target['name']} hanya aktif bagi mahasiswa yang sudah dinyatakan lulus / menjadi alumni.");
        }

        $request->session()->put('active_module', $module);
        cookie()->queue('sibima_last_module', $module, 60 * 24 * 30);

        if ($module === 'tracer_study') {
            if ($user->role === 'dosen') {
                return redirect()->route('tracer-study.employer-surveys');
            }
            if ($user->role === 'mahasiswa') {
                return redirect()->route('tracer-study.questionnaire');
            }
        }

        return redirect()->route($target['route']);
    }
}
