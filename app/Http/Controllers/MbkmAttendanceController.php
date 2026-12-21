<?php

namespace App\Http\Controllers;

use App\Exports\MbkmAttendancesExport;
use App\Models\AcademicPeriod;
use App\Models\ActivityLog;
use App\Models\MbkmAttendance;
use App\Models\MbkmLogbook;
use App\Models\MbkmRegistration;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class MbkmAttendanceController extends Controller
{
    public function monitor(Request $request): View
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kaprodi', 'dosen', 'mitra'], true)) {
            abort(403);
        }

        $request->session()->put('active_module', 'mbkm');

        $periods = AcademicPeriod::orderByDesc('is_active')->orderByDesc('start_date')->get();
        $filters = [
            'period_id' => trim((string) $request->input('period_id', '')),
            'date' => trim((string) $request->input('date', '')),
            'status' => trim((string) $request->input('status', '')),
            'verification_status' => trim((string) $request->input('verification_status', '')),
            'search' => trim((string) $request->input('search', '')),
            'tab' => trim((string) $request->input('tab', 'records')),
        ];

        $scopedRegsQuery = $this->scopedRegistrationsQuery($user);
        $scopedRegIds = (clone $scopedRegsQuery)->pluck('id')->all();
        $today = now()->toDateString();

        $activeRegs = (clone $scopedRegsQuery)
            ->where('status', MbkmRegistration::STATUS_APPROVED)
            ->with(['student:id,name,identifier', 'supervisor:id,name', 'supervisor2:id,name,role', 'mitraUser:id,name', 'partner:id,name'])
            ->get();

        $checkedInRegIdsToday = $scopedRegIds
            ? MbkmAttendance::whereIn('mbkm_registration_id', $scopedRegIds)
                ->whereDate('attendance_date', $today)
                ->pluck('mbkm_registration_id')
                ->unique()
                ->all()
            : [];

        $notCheckedInToday = $activeRegs
            ->reject(fn ($reg) => in_array($reg->id, $checkedInRegIdsToday, true))
            ->values();

        $baseAttQuery = MbkmAttendance::query()
            ->whereIn('mbkm_registration_id', $scopedRegIds ?: [-1]);

        $stats = [
            'checked_in_today' => count($checkedInRegIdsToday),
            'not_checked_in_today' => $notCheckedInToday->count(),
            'pending_verification' => (clone $baseAttQuery)->where('verification_status', MbkmAttendance::VERIFICATION_PENDING)->count(),
            'total_records' => (clone $baseAttQuery)->count(),
        ];

        $attendances = $this->applyMonitorFilters(clone $baseAttQuery, $filters)
            ->with([
                'student:id,name,identifier',
                'registration:id,student_id,academic_period_id,program_type,partner_name,mbkm_partner_id',
                'registration.partner:id,name',
            ])
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('mbkm.attendances', compact(
            'user',
            'periods',
            'filters',
            'stats',
            'attendances',
            'notCheckedInToday'
        ));
    }

    public function exportExcel(Request $request)
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kaprodi', 'dosen', 'mitra'], true)) {
            abort(403);
        }

        $filters = [
            'period_id' => trim((string) $request->input('period_id', '')),
            'date' => trim((string) $request->input('date', '')),
            'status' => trim((string) $request->input('status', '')),
            'verification_status' => trim((string) $request->input('verification_status', '')),
            'search' => trim((string) $request->input('search', '')),
        ];

        $scopedRegIds = $this->scopedRegistrationsQuery($user)->pluck('id')->all();
        $rows = $this->applyMonitorFilters(
            MbkmAttendance::query()->whereIn('mbkm_registration_id', $scopedRegIds ?: [-1]),
            $filters
        )
            ->with([
                'student:id,name,identifier',
                'registration:id,student_id,academic_period_id,program_type,partner_name,mbkm_partner_id',
                'registration.partner:id,name',
            ])
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->get();

        return Excel::download(
            new MbkmAttendancesExport($rows),
            'rekap-absensi-mbkm-' . now()->format('Ymd') . '.xlsx'
        );
    }

    private function scopedRegistrationsQuery($user)
    {
        $q = MbkmRegistration::query();
        if (in_array($user->role, ['admin', 'kaprodi'], true)) {
            return $q;
        }
        if ($user->role === 'dosen') {
            return $q->where(fn ($sub) => $sub->where('supervisor_id', $user->id)->orWhere('supervisor2_id', $user->id));
        }
        if ($user->role === 'mitra') {
            return $q->where(fn ($sub) => $sub->where('mitra_user_id', $user->id)->orWhere('supervisor2_id', $user->id));
        }

        return $q->whereRaw('1 = 0');
    }

    private function applyMonitorFilters($query, array $filters)
    {
        return $query
            ->when($filters['period_id'] !== '', fn ($q) => $q->whereHas('registration', fn ($rq) => $rq->where('academic_period_id', (int) $filters['period_id'])))
            ->when($filters['date'] !== '', fn ($q) => $q->whereDate('attendance_date', $filters['date']))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['verification_status'] !== '', fn ($q) => $q->where('verification_status', $filters['verification_status']))
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $s = $filters['search'];
                $q->where(function ($sub) use ($s) {
                    $sub->whereHas('student', fn ($sq) => $sq->where('name', 'like', "%{$s}%")->orWhere('identifier', 'like', "%{$s}%"))
                        ->orWhereHas('registration', fn ($rq) => $rq->where('partner_name', 'like', "%{$s}%"));
                });
            });
    }

    public function checkIn(Request $request, MbkmRegistration $registration): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'mahasiswa' || (int) $registration->student_id !== (int) $user->id) {
            abort(403);
        }

        if (! in_array($registration->status, [MbkmRegistration::STATUS_APPROVED, MbkmRegistration::STATUS_COMPLETED], true)) {
            return back()->with('error', 'Absensi hanya tersedia untuk peserta MBKM yang sudah disetujui.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in([
                MbkmAttendance::STATUS_PRESENT,
                MbkmAttendance::STATUS_WFH,
                MbkmAttendance::STATUS_PERMISSION,
                MbkmAttendance::STATUS_SICK,
            ])],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'location_note' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1500'],
            'photo_data' => ['required_if:status,present,wfh', 'nullable', 'string', 'max:2000000'],
            'proof_file' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf'],
        ], [
            'photo_data.required_if' => 'Foto kehadiran wajib diunggah (buka kamera atau pilih galeri).',
        ]);

        $today = now()->toDateString();
        $existing = MbkmAttendance::where('mbkm_registration_id', $registration->id)
            ->whereDate('attendance_date', $today)
            ->first();

        if ($existing) {
            return back()->with('error', 'Anda sudah mencatat absensi hari ini.');
        }

        $registration->loadMissing('partner');
        $lat = isset($validated['latitude']) && $validated['latitude'] !== null ? (float) $validated['latitude'] : null;
        $lng = isset($validated['longitude']) && $validated['longitude'] !== null ? (float) $validated['longitude'] : null;

        $distanceMeters = null;
        $withinGeofence = true;
        $partner = $registration->partner;
        if ($registration->usesGeofenceAttendance() && $partner && $partner->hasGeofence()) {
            if ($lat !== null && $lng !== null) {
                $distanceMeters = MbkmAttendance::haversineDistanceMeters(
                    $lat,
                    $lng,
                    (float) $partner->latitude,
                    (float) $partner->longitude
                );
                $radius = max(25, (int) ($partner->geofence_radius_m ?: 200));
                $withinGeofence = $distanceMeters <= $radius;
            } else {
                $withinGeofence = false;
            }
        }

        $status = $validated['status'];
        $verificationStatus = ($status === MbkmAttendance::STATUS_PRESENT && ($withinGeofence || ! $registration->usesGeofenceAttendance()))
            ? MbkmAttendance::VERIFICATION_APPROVED
            : MbkmAttendance::VERIFICATION_PENDING;

        $photoPath = $this->storeBase64Photo($validated['photo_data'] ?? null, 'mbkm/attendance/photos');
        if (in_array($status, [MbkmAttendance::STATUS_PRESENT, MbkmAttendance::STATUS_WFH], true) && ! $photoPath) {
            return back()->withInput()->with('error', 'Foto kehadiran tidak valid. Silakan ambil foto dari kamera atau pilih dari galeri.');
        }
        $proofPath = $request->hasFile('proof_file')
            ? $request->file('proof_file')->store('mbkm/attendance/proofs', 'public')
            : null;

        $attendance = MbkmAttendance::create([
            'mbkm_registration_id' => $registration->id,
            'student_id' => $user->id,
            'attendance_date' => $today,
            'status' => $status,
            'check_in_at' => in_array($status, [MbkmAttendance::STATUS_PRESENT, MbkmAttendance::STATUS_WFH], true) ? now() : null,
            'check_in_lat' => $lat,
            'check_in_lng' => $lng,
            'check_in_distance_m' => $distanceMeters,
            'check_in_photo_path' => $photoPath,
            'check_in_location_note' => isset($validated['location_note']) ? trim((string) $validated['location_note']) : null,
            'notes' => isset($validated['notes']) ? trim((string) $validated['notes']) : null,
            'proof_path' => $proofPath,
            'verification_status' => $verificationStatus,
            'verified_at' => $verificationStatus === MbkmAttendance::VERIFICATION_APPROVED ? now() : null,
        ]);

        ActivityLog::log(
            'Absensi MBKM',
            "Mahasiswa {$user->name} mencatat {$attendance->status_badge['label']} ({$today}).",
            'MBKM',
            $attendance
        );

        if ($registration->usesGeofenceAttendance()) {
            $msg = $verificationStatus === MbkmAttendance::VERIFICATION_APPROVED
                ? 'Absensi masuk berhasil dicatat dan terverifikasi.'
                : 'Absensi berhasil dicatat dan menunggu verifikasi pembimbing/mitra.';
        } else {
            $msg = $verificationStatus === MbkmAttendance::VERIFICATION_APPROVED
                ? 'Sesi kegiatan berhasil dimulai dan terverifikasi.'
                : 'Sesi kegiatan berhasil dicatat dan menunggu verifikasi pembimbing.';
        }

        return back()->with('success', $msg);
    }

    public function checkOut(Request $request, MbkmRegistration $registration): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'mahasiswa' || (int) $registration->student_id !== (int) $user->id) {
            abort(403);
        }

        $today = now()->toDateString();
        $attendance = MbkmAttendance::where('mbkm_registration_id', $registration->id)
            ->whereDate('attendance_date', $today)
            ->first();

        if (! $attendance || ! $attendance->check_in_at) {
            $errMsg = $registration->usesGeofenceAttendance()
                ? 'Anda belum melakukan Absen Masuk hari ini.'
                : 'Anda belum memulai sesi kegiatan hari ini.';

            return back()->with('error', $errMsg);
        }

        if ($attendance->check_out_at) {
            $errMsg = $registration->usesGeofenceAttendance()
                ? 'Absen Pulang hari ini sudah tercatat.'
                : 'Sesi kegiatan hari ini sudah diselesaikan.';

            return back()->with('error', $errMsg);
        }

        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:1500'],
            'photo_data' => ['nullable', 'string', 'max:2000000'],
            'create_logbook' => ['nullable', 'boolean'],
            'activity_summary' => ['nullable', 'string', 'min:5', 'max:3000'],
        ]);

        $registration->loadMissing('partner');
        $lat = isset($validated['latitude']) && $validated['latitude'] !== null ? (float) $validated['latitude'] : null;
        $lng = isset($validated['longitude']) && $validated['longitude'] !== null ? (float) $validated['longitude'] : null;

        $distanceMeters = null;
        $partner = $registration->partner;
        if ($registration->usesGeofenceAttendance() && $partner && $partner->hasGeofence() && $lat !== null && $lng !== null) {
            $distanceMeters = MbkmAttendance::haversineDistanceMeters(
                $lat,
                $lng,
                (float) $partner->latitude,
                (float) $partner->longitude
            );
        }

        $checkOutAt = now();
        $minutes = max(1, (int) $attendance->check_in_at->diffInMinutes($checkOutAt));
        $workHours = round($minutes / 60, 2);
        $photoPath = $this->storeBase64Photo($validated['photo_data'] ?? null, 'mbkm/attendance/photos');

        $attendance->update([
            'check_out_at' => $checkOutAt,
            'check_out_lat' => $lat,
            'check_out_lng' => $lng,
            'check_out_distance_m' => $distanceMeters,
            'check_out_photo_path' => $photoPath,
            'work_hours' => $workHours,
            'notes' => ! empty($validated['notes']) ? trim((string) $validated['notes']) : $attendance->notes,
        ]);

        $duplicateLogbookSkipped = false;
        if ($request->boolean('create_logbook') && ! empty(trim((string) ($validated['activity_summary'] ?? '')))) {
            $alreadyHasLogbook = MbkmLogbook::where('mbkm_registration_id', $registration->id)
                ->whereDate('log_date', $today)
                ->exists();

            if ($alreadyHasLogbook) {
                $duplicateLogbookSkipped = true;
            } else {
                $weekNumber = 1;
                if ($registration->start_date) {
                    $days = (int) $registration->start_date->copy()->startOfDay()->diffInDays($checkOutAt->copy()->startOfDay(), false);
                    $weekNumber = $days < 0 ? 1 : min(52, (int) floor($days / 7) + 1);
                }

                MbkmLogbook::create([
                    'mbkm_registration_id' => $registration->id,
                    'student_id' => $user->id,
                    'log_date' => $today,
                    'start_time' => $attendance->check_in_at->format('H:i'),
                    'end_time' => $checkOutAt->format('H:i'),
                    'week_number' => $weekNumber,
                    'hours' => max(0.25, min(24, $workHours)),
                    'activity_summary' => trim((string) $validated['activity_summary']),
                    'status' => MbkmLogbook::STATUS_PENDING,
                    'supervisor1_status' => MbkmLogbook::STATUS_PENDING,
                    'supervisor2_status' => MbkmLogbook::STATUS_PENDING,
                ]);
            }
        }

        $baseSuccess = $registration->usesGeofenceAttendance()
            ? 'Absen pulang berhasil dicatat.'
            : 'Sesi kegiatan berhasil diselesaikan.';

        $message = $duplicateLogbookSkipped
            ? $baseSuccess . ' Logbook untuk hari ini sudah tercatat sebelumnya.'
            : $baseSuccess;

        return back()->with('success', $message);
    }

    public function verify(Request $request, MbkmAttendance $attendance): RedirectResponse
    {
        $user = Auth::user();
        $registration = $attendance->registration;
        $isAllowed = $user && (
            in_array($user->role, ['admin', 'kaprodi'], true)
            || (int) $registration->supervisor_id === (int) $user->id
            || (int) $registration->supervisor2_id === (int) $user->id
            || (int) $registration->mitra_user_id === (int) $user->id
        );

        if (! $isAllowed) {
            abort(403);
        }

        $validated = $request->validate([
            'verification_status' => ['required', Rule::in([
                MbkmAttendance::VERIFICATION_APPROVED,
                MbkmAttendance::VERIFICATION_REJECTED,
            ])],
            'verification_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $attendance->update([
            'verification_status' => $validated['verification_status'],
            'verification_notes' => isset($validated['verification_notes']) ? trim((string) $validated['verification_notes']) : null,
            'verified_by' => $user->id,
            'verified_at' => now(),
        ]);

        return back()->with('success', 'Status verifikasi absensi berhasil diperbarui.');
    }

    public function viewFile(MbkmAttendance $attendance, string $type)
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        $registration = $attendance->registration;
        $isAllowed = in_array($user->role, ['admin', 'kaprodi'], true)
            || ($registration && (
                (int) $registration->student_id === (int) $user->id
                || (int) $registration->supervisor_id === (int) $user->id
                || (int) $registration->second_supervisor_id === (int) $user->id
                || (int) $registration->mitra_user_id === (int) $user->id
            ));

        if (! $isAllowed) {
            abort(403, 'Anda tidak memiliki akses untuk melihat foto absensi ini.');
        }

        $column = match ($type) {
            'check-in' => 'check_in_photo_path',
            'check-out' => 'check_out_photo_path',
            'proof' => 'proof_path',
            default => null,
        };

        $relativePath = $column ? $attendance->{$column} : null;
        if (! $relativePath || ! Storage::disk('public')->exists($relativePath)) {
            abort(404, 'File foto absensi tidak ditemukan.');
        }

        return response()->file(Storage::disk('public')->path($relativePath));
    }

    public function destroy(MbkmAttendance $attendance): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }

        foreach (['check_in_photo_path', 'check_out_photo_path', 'proof_path'] as $column) {
            if (! empty($attendance->{$column})) {
                Storage::disk('public')->delete($attendance->{$column});
            }
        }

        $attendance->delete();

        return back()->with('success', 'Catatan absensi berhasil dihapus.');
    }

    public function syncFromLogbooks(MbkmRegistration $registration): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }

        $logbooks = MbkmLogbook::where('mbkm_registration_id', $registration->id)
            ->orderBy('log_date')
            ->orderBy('id')
            ->get();

        $existingDates = MbkmAttendance::where('mbkm_registration_id', $registration->id)
            ->pluck('attendance_date')
            ->map(fn ($date) => \Carbon\Carbon::parse($date)->toDateString())
            ->flip()
            ->all();

        $created = 0;
        $skipped = 0;

        foreach ($logbooks as $logbook) {
            if (! $logbook->log_date) {
                $skipped++;
                continue;
            }

            $dateStr = \Carbon\Carbon::parse($logbook->log_date)->toDateString();
            if (isset($existingDates[$dateStr])) {
                $skipped++;
                continue;
            }

            $startTime = ! empty($logbook->start_time) ? substr((string) $logbook->start_time, 0, 5) : '08:00';
            $checkInAt = \Carbon\Carbon::parse($dateStr . ' ' . $startTime);

            if (! empty($logbook->end_time)) {
                $endTime = substr((string) $logbook->end_time, 0, 5);
                $checkOutAt = \Carbon\Carbon::parse($dateStr . ' ' . $endTime);
                if ($checkOutAt->lessThanOrEqualTo($checkInAt)) {
                    $checkOutAt = $checkInAt->copy()->addMinutes((int) round(max(0.25, (float) ($logbook->hours ?: 8)) * 60));
                }
            } else {
                $checkOutAt = $checkInAt->copy()->addMinutes((int) round(max(0.25, (float) ($logbook->hours ?: 8)) * 60));
            }

            $workHours = (float) ($logbook->hours ?: round($checkInAt->diffInMinutes($checkOutAt) / 60, 2));
            $isApproved = $logbook->status === MbkmLogbook::STATUS_APPROVED;

            MbkmAttendance::create([
                'mbkm_registration_id' => $registration->id,
                'student_id' => $registration->student_id,
                'attendance_date' => $dateStr,
                'status' => MbkmAttendance::STATUS_PRESENT,
                'check_in_at' => $checkInAt,
                'check_out_at' => $checkOutAt,
                'work_hours' => max(0.25, min(24, $workHours)),
                'check_in_location_note' => 'Sinkronisasi dari Logbook',
                'notes' => Str::limit(trim((string) $logbook->activity_summary), 180),
                'verification_status' => $isApproved ? MbkmAttendance::VERIFICATION_APPROVED : MbkmAttendance::VERIFICATION_PENDING,
                'verified_by' => $isApproved ? ($logbook->reviewed_by ?? $user->id) : null,
                'verified_at' => $isApproved ? ($logbook->reviewed_at ?? now()) : null,
                'verification_notes' => 'Disinkronkan dari Logbook #' . $logbook->id,
            ]);

            $existingDates[$dateStr] = true;
            $created++;
        }

        return back()->with('success', "Sinkronisasi logbook ke absensi selesai: {$created} absensi dibuat, {$skipped} dilewati (sudah ada/tidak valid).");
    }

    public function updateAttendanceMode(Request $request, MbkmRegistration $registration): RedirectResponse
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['admin', 'kaprodi'], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'attendance_mode' => ['required', Rule::in(['auto', 'geofence', 'flexible'])],
        ]);

        $registration->update(['attendance_mode' => $validated['attendance_mode']]);

        return back()->with('success', 'Mode absensi peserta berhasil diperbarui.');
    }

    public function printAttendancePdf(MbkmRegistration $registration)
    {
        $user = Auth::user();
        $isAllowed = $user && (
            in_array($user->role, ['admin', 'kaprodi'], true)
            || (int) $registration->student_id === (int) $user->id
            || (int) $registration->supervisor_id === (int) $user->id
            || (int) $registration->supervisor2_id === (int) $user->id
            || (int) $registration->mitra_user_id === (int) $user->id
        );

        if (! $isAllowed) {
            abort(403);
        }

        $registration->load([
            'academicPeriod',
            'student:id,name,identifier,study_program,entry_year',
            'supervisor:id,name,identifier',
            'supervisor2:id,name,identifier,role',
            'mitraUser:id,name,identifier',
            'partner',
            'attendances' => fn ($q) => $q->orderBy('attendance_date')->orderBy('id'),
        ]);

        $kopAssets = $this->resolveKopAssets();
        $pdf = Pdf::loadView('mbkm.pdf_attendance', [
            'registration' => $registration,
            'kopBase64' => $kopAssets['kopBase64'],
            'logoBase64' => $kopAssets['logoBase64'],
        ])->setPaper('a4', 'portrait');

        $npm = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($registration->student?->identifier ?? 'mahasiswa'));

        return $pdf->stream("daftar-hadir-mbkm-{$npm}.pdf");
    }

    private function storeBase64Photo(?string $dataUri, string $directory): ?string
    {
        if (! $dataUri || ! str_starts_with($dataUri, 'data:image/')) {
            return null;
        }

        if (! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $dataUri, $matches)) {
            return null;
        }

        $binary = base64_decode($matches[2], true);
        if ($binary === false || strlen($binary) > 2 * 1024 * 1024) {
            return null;
        }

        $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
        $path = $directory . '/' . now()->format('Y/m') . '/' . Str::uuid() . '.' . $ext;
        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    private function resolveKopAssets(): array
    {
        if (! extension_loaded('gd')) {
            return [
                'kopBase64' => null,
                'logoBase64' => null,
            ];
        }

        $kopPath = public_path('images/kop_fasilkom.png');
        $logoPath = public_path('logo_unsub.png');

        return [
            'kopBase64' => file_exists($kopPath) ? base64_encode((string) file_get_contents($kopPath)) : null,
            'logoBase64' => file_exists($logoPath) ? base64_encode((string) file_get_contents($logoPath)) : null,
        ];
    }
}
