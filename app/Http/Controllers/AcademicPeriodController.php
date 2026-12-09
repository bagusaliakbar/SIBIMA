<?php

namespace App\Http\Controllers;

use App\Models\AcademicPeriod;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AcademicPeriodController extends Controller
{
    private function authorizeManager(): void
    {
        if (! in_array(Auth::user()?->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }
    }

    public function index()
    {
        $this->authorizeManager();

        $periods = AcademicPeriod::orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(15);

        $activePeriod = AcademicPeriod::active();

        return view('admin.academic-periods.index', compact('periods', 'activePeriod'));
    }

    public function store(Request $request)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:academic_periods,code'],
            'name' => ['required', 'string', 'max:120'],
            'academic_year' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'string', Rule::in(['ganjil', 'genap', 'pendek'])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'advising_start_date' => ['nullable', 'date'],
            'advising_end_date' => ['nullable', 'date', 'required_with:advising_start_date', 'after_or_equal:advising_start_date'],
            'advising_notes' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $activateNow = $request->boolean('is_active');
        $validated['is_active'] = false;

        $period = AcademicPeriod::create($validated);

        if ($activateNow) {
            $period->activate();
        }

        ActivityLog::log(
            'Tambah Periode Akademik',
            "Menambahkan periode akademik {$period->name} ({$period->code}).",
            'Periode Akademik',
            $period
        );

        return redirect()->route('admin.academic-periods.index')
            ->with('success', "Periode akademik {$period->name} berhasil ditambahkan.");
    }

    public function update(Request $request, AcademicPeriod $academicPeriod)
    {
        $this->authorizeManager();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('academic_periods', 'code')->ignore($academicPeriod->id)],
            'name' => ['required', 'string', 'max:120'],
            'academic_year' => ['required', 'string', 'max:20'],
            'semester' => ['required', 'string', Rule::in(['ganjil', 'genap', 'pendek'])],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'advising_start_date' => ['nullable', 'date'],
            'advising_end_date' => ['nullable', 'date', 'required_with:advising_start_date', 'after_or_equal:advising_start_date'],
            'advising_notes' => ['nullable', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $academicPeriod->update($validated);

        ActivityLog::log(
            'Perbarui Periode Akademik',
            "Memperbarui periode akademik {$academicPeriod->name} ({$academicPeriod->code}).",
            'Periode Akademik',
            $academicPeriod
        );

        return redirect()->route('admin.academic-periods.index')
            ->with('success', "Periode akademik {$academicPeriod->name} berhasil diperbarui.");
    }

    public function activate(AcademicPeriod $academicPeriod)
    {
        $this->authorizeManager();

        $academicPeriod->activate();

        ActivityLog::log(
            'Aktifkan Periode Akademik',
            "Mengaktifkan periode akademik {$academicPeriod->name} ({$academicPeriod->code}).",
            'Periode Akademik',
            $academicPeriod
        );

        return redirect()->route('admin.academic-periods.index')
            ->with('success', "Periode akademik {$academicPeriod->name} sekarang aktif di seluruh modul.");
    }

    public function destroy(AcademicPeriod $academicPeriod)
    {
        $this->authorizeManager();

        if ($academicPeriod->is_active) {
            return redirect()->route('admin.academic-periods.index')
                ->with('error', 'Periode akademik yang sedang aktif tidak dapat dihapus. Aktifkan periode lain terlebih dahulu.');
        }

        $label = "{$academicPeriod->name} ({$academicPeriod->code})";
        $academicPeriod->delete();

        ActivityLog::log(
            'Hapus Periode Akademik',
            "Menghapus periode akademik {$label}.",
            'Periode Akademik'
        );

        return redirect()->route('admin.academic-periods.index')
            ->with('success', "Periode akademik {$label} berhasil dihapus.");
    }
}
