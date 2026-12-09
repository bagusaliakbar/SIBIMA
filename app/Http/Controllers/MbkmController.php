<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MbkmController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if (! in_array($user->role, ['mahasiswa', 'dosen', 'kaprodi', 'admin', 'mitra'], true)) {
            abort(403);
        }

        if (! config('modules.items.mbkm.is_available', false)) {
            return redirect()->route('portal.index')
                ->with('info', 'Modul MBKM & Praktik Kerja segera hadir (Coming Soon).');
        }

        $request->session()->put('active_module', 'mbkm');

        $activePeriod = null;
        try {
            $activePeriod = AcademicPeriod::active();
        } catch (\Throwable $e) {
            $activePeriod = null;
        }

        $programs = config('modules.mbkm_programs', []);

        return view('mbkm.index', compact('user', 'activePeriod', 'programs'));
    }
}
