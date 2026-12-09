<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\BugReport;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BugReportController extends Controller
{
    /**
     * Submit a new bug report (Mahasiswa, Dosen, etc.)
     */
    public function store(Request $request)
    {
        if (!\App\Models\Setting::isBugReportEnabled() && !in_array(Auth::user()?->role, ['admin', 'kaprodi'], true)) {
            abort(403, 'Fitur pelaporan bug sedang dinonaktifkan.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|in:ui_ux,functionality,performance,security,data_error,feature_request,improvement,other',
            'severity' => 'required|string|in:low,medium,high,critical',
            'page_url' => [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $url = trim((string) $value);
                    if ($url === '') {
                        return;
                    }
                    $isSafeRelative = str_starts_with($url, '/') && !str_starts_with($url, '//');
                    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
                    $isSafeHttp = in_array($scheme, ['http', 'https'], true) && filter_var($url, FILTER_VALIDATE_URL) !== false;
                    if (!$isSafeRelative && !$isSafeHttp) {
                        $fail('URL halaman tidak valid (hanya mendukung tautan HTTP/HTTPS atau path lokal).');
                    }
                },
            ],
            'description' => 'required|string|max:5000',
            'steps_to_reproduce' => 'nullable|string|max:5000',
            'device_info' => 'nullable|string|max:500',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif,pdf|max:5120',
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentPath = $file->store('bug_reports', config('filesystems.default'));
        }

        $isFeature = in_array($validated['category'], ['feature_request', 'improvement'])
            || $request->input('report_type') === 'feature';

        // Generate unique ticket number: REQ-YYYYMMDD-XXXX (Usulan Fitur) or BUG-YYYYMMDD-XXXX (Kendala Bug)
        $prefix = $isFeature ? 'REQ-' : 'BUG-';
        $ticketNumber = $prefix . date('Ymd') . '-' . strtoupper(Str::random(4));
        while (BugReport::where('ticket_number', $ticketNumber)->exists()) {
            $ticketNumber = $prefix . date('Ymd') . '-' . strtoupper(Str::random(4));
        }

        $bugReport = BugReport::create([
            'ticket_number' => $ticketNumber,
            'user_id' => Auth::id(),
            'title' => $validated['title'],
            'category' => $validated['category'],
            'severity' => $validated['severity'],
            'status' => 'open',
            'page_url' => $validated['page_url'] ?? url()->previous(),
            'description' => $validated['description'],
            'steps_to_reproduce' => $validated['steps_to_reproduce'] ?? null,
            'device_info' => $validated['device_info'] ?? null,
            'attachment_path' => $attachmentPath,
        ]);

        // Send notifications to all active Admins & Kaprodi
        $recipients = User::whereIn('role', ['admin', 'kaprodi'])
            ->where('is_active', true)
            ->where('id', '!=', Auth::id())
            ->get();

        $severityUpper = strtoupper($bugReport->severity);
        $roleLabel = ucfirst(Auth::user()->role);

        $notifTitle = $isFeature
            ? 'Usulan Fitur Baru #' . $bugReport->ticket_number
            : 'Laporan Bug Baru #' . $bugReport->ticket_number;
        $notifMessage = $isFeature
            ? Auth::user()->name . " ({$roleLabel}) mengusulkan fitur [{$severityUpper}]: " . Str::limit($bugReport->title, 45)
            : Auth::user()->name . " ({$roleLabel}) melaporkan kendala [{$severityUpper}]: " . Str::limit($bugReport->title, 45);
        $notifType = $isFeature ? 'info' : ($bugReport->severity === 'critical' ? 'danger' : 'warning');

        foreach ($recipients as $recipient) {
            $recipient->notify(new GeneralNotification(
                title: $notifTitle,
                message: $notifMessage,
                url: route('admin.bug-reports.index', ['highlight' => $bugReport->id]),
                type: $notifType
            ));
        }

        $successMsg = $isFeature
            ? 'Usulan fitur berhasil dikirim! Terima kasih atas masukan Anda untuk kemajuan SIBIMA.'
            : 'Laporan bug berhasil dikirim! Tim Admin/Kaprodi akan segera meninjaunya.';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
                'ticket_number' => $bugReport->ticket_number,
                'report' => $bugReport,
            ]);
        }

        return back()->with('success', $successMsg . ' Kode tiket: ' . $bugReport->ticket_number);
    }

    /**
     * Get reports submitted by current logged-in user (JSON)
     */
    public function myReports(Request $request)
    {
        $reports = BugReport::where('user_id', Auth::id())
            ->with(['resolver:id,name,role'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($report) {
                return [
                    'id' => $report->id,
                    'ticket_number' => $report->ticket_number,
                    'title' => $report->title,
                    'category' => $report->category,
                    'category_label' => $report->category_label,
                    'severity' => $report->severity,
                    'severity_label' => $report->severity_label,
                    'status' => $report->status,
                    'status_label' => $report->status_label,
                    'page_url' => $report->page_url,
                    'description' => $report->description,
                    'steps_to_reproduce' => $report->steps_to_reproduce,
                    'attachment_path' => $report->attachment_path,
                    'attachment_url' => $report->attachment_url,
                    'is_attachment_image' => $report->is_attachment_image,
                    'is_feature_request' => $report->is_feature_request,
                    'attachment_filename' => $report->attachment_path ? basename($report->attachment_path) : null,
                    'admin_notes' => $report->admin_notes,
                    'resolver_name' => $report->resolver ? $report->resolver->name : null,
                    'resolved_at' => $report->resolved_at ? $report->resolved_at->translatedFormat('d M Y H:i') : null,
                    'created_at_formatted' => $report->created_at->translatedFormat('d M Y H:i'),
                    'created_at_human' => $report->created_at->diffForHumans(),
                ];
            });

        return response()->json([
            'success' => true,
            'reports' => $reports,
        ]);
    }

    /**
     * Admin & Kaprodi Management Panel
     */
    public function index(Request $request)
    {
        $query = BugReport::with(['user', 'resolver']);

        // Filter status
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Filter severity
        if ($request->filled('severity') && $request->severity !== 'all') {
            $query->where('severity', $request->severity);
        }

        // Filter user role (mahasiswa / dosen)
        if ($request->filled('role') && $request->role !== 'all') {
            $query->whereHas('user', function ($q) use ($request) {
                $q->where('role', $request->role);
            });
        }

        // Filter type: all, bug, feature
        if ($request->filled('type') && $request->type !== 'all') {
            if ($request->type === 'feature') {
                $query->where(function ($q) {
                    $q->whereIn('category', ['feature_request', 'improvement'])
                        ->orWhere('ticket_number', 'like', 'REQ-%');
                });
            } elseif ($request->type === 'bug') {
                $query->where(function ($q) {
                    $q->whereNotIn('category', ['feature_request', 'improvement'])
                        ->where('ticket_number', 'not like', 'REQ-%');
                });
            }
        }

        // Keyword Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', "%{$search}%")
                            ->orWhere('identifier', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        $bugReports = $query->orderByRaw("CASE WHEN status = 'open' THEN 1 WHEN status = 'in_progress' THEN 2 ELSE 3 END")
            ->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Metrics Summary
        $rawStats = BugReport::selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN status = 'open' THEN 1 ELSE 0 END) as `open`,
            SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
            SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
            SUM(CASE WHEN severity = 'critical' AND status IN ('open', 'in_progress') THEN 1 ELSE 0 END) as critical,
            SUM(CASE WHEN category IN ('feature_request', 'improvement') OR ticket_number LIKE 'REQ-%' THEN 1 ELSE 0 END) as feature_requests
        ")->first();

        $stats = [
            'total' => (int) ($rawStats->total ?? 0),
            'open' => (int) ($rawStats->open ?? 0),
            'in_progress' => (int) ($rawStats->in_progress ?? 0),
            'resolved' => (int) ($rawStats->resolved ?? 0),
            'critical' => (int) ($rawStats->critical ?? 0),
            'feature_requests' => (int) ($rawStats->feature_requests ?? 0),
        ];

        $isBugReportEnabled = Setting::isBugReportEnabled();

        return view('bug_reports.index', compact('bugReports', 'stats', 'isBugReportEnabled'));
    }

    /**
     * Toggle global Bug Report & Feature Request feature (Admin & Kaprodi).
     */
    public function toggleFeature()
    {
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
            abort(403);
        }

        $newState = !Setting::isBugReportEnabled();
        Setting::setBugReportEnabled($newState);

        $statusLabel = $newState ? 'diaktifkan (ditampilkan)' : 'dinonaktifkan (disembunyikan)';
        ActivityLog::log(
            'Konfigurasi Sistem',
            Auth::user()->name . " mengatur Floating Widget Lapor Bug menjadi {$statusLabel}.",
            'Sistem'
        );

        return back()->with('success', "Floating Widget Lapor Bug berhasil {$statusLabel}.");
    }

    /**
     * Show single bug report details (JSON or modal)
     */
    public function show(BugReport $bugReport)
    {
        // Check authorization: must be admin, kaprodi, or the owner
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi']) && $bugReport->user_id !== Auth::id()) {
            abort(403, 'Anda tidak berhak melihat laporan ini.');
        }

        $bugReport->load(['user', 'resolver']);

        return response()->json([
            'success' => true,
            'report' => [
                'id' => $bugReport->id,
                'ticket_number' => $bugReport->ticket_number,
                'title' => $bugReport->title,
                'category' => $bugReport->category,
                'category_label' => $bugReport->category_label,
                'severity' => $bugReport->severity,
                'severity_label' => $bugReport->severity_label,
                'status' => $bugReport->status,
                'status_label' => $bugReport->status_label,
                'page_url' => $bugReport->page_url,
                'description' => $bugReport->description,
                'steps_to_reproduce' => $bugReport->steps_to_reproduce,
                'device_info' => $bugReport->device_info,
                'attachment_path' => $bugReport->attachment_path,
                'attachment_url' => $bugReport->attachment_url,
                'is_attachment_image' => $bugReport->is_attachment_image,
                'attachment_filename' => $bugReport->attachment_path ? basename($bugReport->attachment_path) : null,
                'admin_notes' => $bugReport->admin_notes,
                'user' => [
                    'name' => $bugReport->user->name,
                    'email' => $bugReport->user->email,
                    'role' => ucfirst($bugReport->user->role),
                    'identifier' => $bugReport->user->identifier,
                    'avatar_url' => $bugReport->user->avatar_url,
                ],
                'resolver' => $bugReport->resolver ? [
                    'name' => $bugReport->resolver->name,
                    'role' => ucfirst($bugReport->resolver->role),
                ] : null,
                'resolved_at' => $bugReport->resolved_at ? $bugReport->resolved_at->translatedFormat('d M Y H:i') : null,
                'created_at' => $bugReport->created_at->translatedFormat('d M Y H:i'),
                'created_at_human' => $bugReport->created_at->diffForHumans(),
            ],
        ]);
    }

    /**
     * Update bug report status & admin notes (Kaprodi / Admin)
     */
    public function updateStatus(Request $request, BugReport $bugReport)
    {
        $validated = $request->validate([
            'status' => 'required|string|in:open,in_progress,resolved,rejected',
            'admin_notes' => 'nullable|string|max:5000',
        ]);

        $prevStatus = $bugReport->status;
        $bugReport->status = $validated['status'];
        $bugReport->admin_notes = $validated['admin_notes'] ?? $bugReport->admin_notes;
        $bugReport->resolved_by = Auth::id();

        if (in_array($validated['status'], ['resolved', 'rejected'])) {
            $bugReport->resolved_at = now();
        } elseif ($validated['status'] === 'open') {
            $bugReport->resolved_at = null;
        }

        $bugReport->save();

        // Notify the reporter if status changed and the user exists
        if ($bugReport->user && $bugReport->user_id !== Auth::id()) {
            $statusLabel = $bugReport->status_label;
            $notesSnippet = $bugReport->admin_notes ? ' | Catatan: ' . Str::limit($bugReport->admin_notes, 60) : '';

            $bugReport->user->notify(new GeneralNotification(
                title: 'Update Tiket Bug #' . $bugReport->ticket_number,
                message: "Laporan bug '{$bugReport->title}' kini berstatus: {$statusLabel}{$notesSnippet}",
                url: route('dashboard'),
                type: $bugReport->status === 'resolved' ? 'success' : 'info'
            ));
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Status laporan bug berhasil diperbarui.',
                'report' => $bugReport->load(['user', 'resolver']),
            ]);
        }

        return back()->with('success', 'Status laporan #' . $bugReport->ticket_number . ' berhasil diubah menjadi ' . $bugReport->status_label);
    }

    /**
     * Stream attachment file securely (handles images & PDFs directly)
     */
    public function attachment(BugReport $bugReport)
    {
        // Authorization check: must be admin, kaprodi, or report owner
        if (!in_array(Auth::user()->role, ['admin', 'kaprodi']) && $bugReport->user_id !== Auth::id()) {
            abort(403, 'Anda tidak berhak melihat lampiran ini.');
        }

        if (!$bugReport->attachment_path) {
            abort(404, 'Lampiran tidak ditemukan.');
        }

        $defaultDisk = config('filesystems.default');
        $candidatePaths = [
            Storage::disk($defaultDisk)->path($bugReport->attachment_path),
            storage_path('app/private/' . $bugReport->attachment_path),
            Storage::disk('public')->path($bugReport->attachment_path),
            storage_path('app/public/' . $bugReport->attachment_path),
            storage_path('app/' . $bugReport->attachment_path),
            public_path('storage/' . $bugReport->attachment_path),
        ];

        $resolvedPath = null;
        foreach ($candidatePaths as $path) {
            if (file_exists($path) && is_file($path)) {
                $resolvedPath = $path;
                break;
            }
        }

        if (!$resolvedPath) {
            abort(404, 'File fisik lampiran tidak ditemukan di server.');
        }

        $detectedMime = strtolower((string) (mime_content_type($resolvedPath) ?: 'application/octet-stream'));
        $safeInlineMimes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
        ];
        $isSafeInline = in_array($detectedMime, $safeInlineMimes, true);
        $mimeType = $isSafeInline ? $detectedMime : 'application/octet-stream';
        $disposition = $isSafeInline ? 'inline' : 'attachment';
        $filename = preg_replace('/[^A-Za-z0-9._\- ]/', '_', basename($resolvedPath)) ?: 'attachment';

        return response()->file($resolvedPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => $disposition . '; filename="' . $filename . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    /**
     * Delete a bug report (Admin only)
     */
    public function destroy(BugReport $bugReport)
    {
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Hanya Administrator yang berhak menghapus laporan bug.');
        }

        if ($bugReport->attachment_path) {
            $defaultDisk = config('filesystems.default');
            if (Storage::disk($defaultDisk)->exists($bugReport->attachment_path)) {
                Storage::disk($defaultDisk)->delete($bugReport->attachment_path);
            }
            if (Storage::disk('public')->exists($bugReport->attachment_path)) {
                Storage::disk('public')->delete($bugReport->attachment_path);
            }
        }

        $ticket = $bugReport->ticket_number;
        $bugReport->delete();

        return back()->with('success', 'Laporan bug #' . $ticket . ' berhasil dihapus.');
    }
}
