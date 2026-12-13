<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\StudentDistributionMapService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PerwalianMapController extends Controller
{
    public function index(Request $request, StudentDistributionMapService $mapService): View
    {
        $user = Auth::user();
        if (! in_array($user->role, ['dosen', 'kaprodi', 'admin'], true)) {
            abort(403, 'Hanya dosen, kaprodi, atau admin yang dapat mengakses peta sebaran mahasiswa.');
        }

        $isAdminOrKaprodi = in_array($user->role, ['admin', 'kaprodi'], true);

        $filters = [
            'study_program' => trim((string) $request->input('study_program', '')),
            'entry_year' => trim((string) $request->input('entry_year', '')),
            'advisor_id' => $isAdminOrKaprodi ? trim((string) $request->input('advisor_id', '')) : '',
        ];

        $baseQuery = User::query()
            ->where('role', 'mahasiswa')
            ->where('is_active', true);

        if ($user->role === 'dosen') {
            $baseQuery->whereHas('academicAdvisorAssignment', fn ($q) => $q->where('advisor_id', $user->id));
        }

        $studyPrograms = (clone $baseQuery)
            ->whereNotNull('study_program')
            ->where('study_program', '!=', '')
            ->distinct()
            ->orderBy('study_program')
            ->pluck('study_program');

        $entryYears = (clone $baseQuery)
            ->whereNotNull('entry_year')
            ->distinct()
            ->orderByDesc('entry_year')
            ->pluck('entry_year');

        $advisors = $isAdminOrKaprodi
            ? User::query()
                ->where('role', 'dosen')
                ->where('is_active', true)
                ->whereHas('advisees')
                ->orderBy('name')
                ->get(['id', 'name', 'identifier'])
            : collect();

        $students = (clone $baseQuery)
            ->when($filters['study_program'] !== '', fn ($q) => $q->where('study_program', $filters['study_program']))
            ->when($filters['entry_year'] !== '', fn ($q) => $q->where('entry_year', (int) $filters['entry_year']))
            ->when($isAdminOrKaprodi && $filters['advisor_id'] !== '', function ($q) use ($filters) {
                $q->whereHas('academicAdvisorAssignment', fn ($aq) => $aq->where('advisor_id', (int) $filters['advisor_id']));
            })
            ->orderBy('name')
            ->get(['id', 'name', 'identifier', 'study_program', 'entry_year', 'address']);

        $mapData = $mapService->buildMapData($students);

        return view('perwalian.distribution_map', compact(
            'user',
            'isAdminOrKaprodi',
            'filters',
            'studyPrograms',
            'entryYears',
            'advisors',
            'mapData'
        ));
    }

    public function geocode(Request $request, StudentDistributionMapService $mapService): JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        if (! in_array($user->role, ['kaprodi', 'admin'], true)) {
            abort(403, 'Hanya kaprodi atau admin yang dapat memperbarui koordinat wilayah.');
        }

        $students = User::query()
            ->where('role', 'mahasiswa')
            ->where('is_active', true)
            ->whereNotNull('address')
            ->where('address', '!=', '')
            ->get(['id', 'address']);

        $result = $mapService->geocodeMissingRegions($students, 15);

        $message = $result['processed'] === 0
            ? 'Semua wilayah pada alamat mahasiswa sudah memiliki koordinat.'
            : "Pembaruan koordinat selesai: {$result['resolved']} wilayah berhasil dipetakan"
                . ($result['failed'] > 0 ? ", {$result['failed']} wilayah belum ditemukan" : '')
                . ($result['remaining'] > 0 ? ", {$result['remaining']} wilayah tersisa (klik lagi untuk melanjutkan)." : '.');

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => $message,
                'result' => $result,
            ]);
        }

        return redirect()->route('perwalian.map.index')->with('status', $message);
    }
}
