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

        $lastModuleKey = session('active_module') ?? $request->cookie('sibima_last_module');
        $lastModule = ($lastModuleKey
            && isset($configuredModules[$lastModuleKey])
            && ($configuredModules[$lastModuleKey]['is_available'] ?? false)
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
            ->map(function (array $mod) use ($activePeriod, $role, $thesisSummary, $activeThesisCount, $lastModuleKey) {
                $statusText = match ($mod['key']) {
                    'skripsi' => $role === 'mahasiswa'
                        ? $thesisSummary
                        : ($activeThesisCount . ' skripsi aktif dibimbing'),
                    'perwalian' => $activePeriod
                        ? 'Periode: ' . $activePeriod->name
                        : 'Siap dikonfigurasi di Fase 3.0B',
                    'mbkm' => $activePeriod
                        ? '8 Program BKP · ' . $activePeriod->name
                        : '8 Program BKP & Kerja Praktik',
                    default => '',
                };

                $isAvailable = (bool) ($mod['is_available'] ?? false);

                return array_merge($mod, [
                    'is_available' => $isAvailable,
                    'status_text' => $isAvailable ? $statusText : 'Sedang dalam pengembangan',
                    'is_last' => $isAvailable && $lastModuleKey === $mod['key'],
                    'switch_url' => $isAvailable ? route('portal.switch', $mod['key']) : null,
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

        $request->session()->put('active_module', $module);
        cookie()->queue('sibima_last_module', $module, 60 * 24 * 30);

        return redirect()->route($target['route']);
    }
}
