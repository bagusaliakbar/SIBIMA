<?php

namespace App\Http\Controllers;

use App\Services\ConflictService;
use Illuminate\Http\Request;

class ScheduleConflictController extends Controller
{
    protected $conflictService;

    public function __construct(ConflictService $conflictService)
    {
        $this->conflictService = $conflictService;
    }

    public function checkDosenAvailability(Request $request)
    {
        if (!in_array(\Illuminate\Support\Facades\Auth::user()?->role, ['admin', 'kaprodi', 'dosen'], true)) {
            abort(403, 'Akses terbatas untuk Administrator, Kaprodi, dan Dosen.');
        }

        $request->validate([
            'dosen_ids' => 'required|array|min:1|max:20',
            'dosen_ids.*' => 'exists:users,id',
            'date' => 'required|date',
            'start_time' => 'required',
            'end_time' => 'required',
            'current_schedule_id' => 'nullable',
            'schedule_type' => 'required|in:seminar,defense'
        ]);

        $distinctDosenIds = array_values(array_unique(array_map('intval', $request->dosen_ids)));

        $conflicts = $this->conflictService->checkDosenConflicts(
            $distinctDosenIds,
            $request->date,
            $request->start_time,
            $request->end_time,
            $request->current_schedule_id,
            $request->schedule_type
        );

        return response()->json([
            'has_conflict' => !empty($conflicts),
            'conflicts' => $conflicts
        ]);
    }
}
