<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PerwalianController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if (! in_array($user->role, ['mahasiswa', 'dosen', 'kaprodi', 'admin'], true)) {
            abort(403);
        }

        if (! config('modules.items.perwalian.is_available', false)) {
            return redirect()->route('portal.index')
                ->with('info', 'Modul Perwalian Akademik segera hadir (Coming Soon).');
        }

        $request->session()->put('active_module', 'perwalian');

        $activePeriod = null;
        try {
            $activePeriod = AcademicPeriod::active();
        } catch (\Throwable $e) {
            $activePeriod = null;
        }

        return view('perwalian.index', compact('user', 'activePeriod'));
    }
}
