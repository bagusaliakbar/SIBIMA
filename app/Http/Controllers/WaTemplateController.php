<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\WaTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class WaTemplateController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware(function ($request, $next) {
                if (!in_array(Auth::user()->role, ['admin', 'kaprodi'])) {
                    abort(403);
                }
                return $next($request);
            }),
        ];
    }

    public function index(Request $request)
    {
        $this->ensureDefaultTemplatesExist();

        $selectedCategory = $request->input('category', 'all');

        $query = WaTemplate::query();

        if ($selectedCategory !== 'all') {
            $query->where('category', $selectedCategory);
        }

        $templates = $query->orderBy('category')->orderBy('id')->get();
        $categories = ['Bimbingan', 'MBKM', 'Skripsi', 'Ujian', 'Yudisium', 'Pengingat', 'Ulang Tahun'];
        $isWhatsAppGloballyEnabled = Setting::isWhatsAppEnabled();
        $isCircuitTripped = Setting::isWhatsAppCircuitTripped();
        $circuitReason = Setting::getWhatsAppCircuitReason();
        $totalCount = WaTemplate::count();
        $categoryCounts = WaTemplate::groupBy('category')
            ->selectRaw('category, count(*) as count')
            ->pluck('count', 'category')
            ->toArray();
        $birthdayStudentScope = Setting::getBirthdayStudentScope();
        $birthdayAlumniEnabled = Setting::isBirthdayAlumniEnabled();

        return view('wa_templates.index', compact('templates', 'categories', 'selectedCategory', 'isWhatsAppGloballyEnabled', 'isCircuitTripped', 'circuitReason', 'totalCount', 'categoryCounts', 'birthdayStudentScope', 'birthdayAlumniEnabled'));
    }

    public function updateBirthdayScope(Request $request)
    {
        $validated = $request->validate([
            'scope' => ['required', 'in:all_active,thesis_only'],
            'alumni_enabled' => ['nullable', 'boolean'],
        ]);

        Setting::setBirthdayStudentScope($validated['scope']);
        $alumniEnabled = $request->boolean('alumni_enabled');
        Setting::setBirthdayAlumniEnabled($alumniEnabled);

        $label = $validated['scope'] === 'all_active'
            ? 'Semua Mahasiswa Aktif (Global)'
            : 'Hanya Mahasiswa Skripsi Aktif';
        $alumniLabel = $alumniEnabled ? 'Aktif' : 'Nonaktif';

        return redirect()->route('wa-templates.index', ['category' => 'Ulang Tahun'])
            ->with('success', "Pengaturan ucapan ulang tahun disimpan — Mahasiswa: {$label}, Alumni: {$alumniLabel}.");
    }

    /**
     * Reset the emergency circuit breaker so outgoing WhatsApp can resume.
     */
    public function resetCircuit(Request $request)
    {
        Setting::resetWhatsAppCircuit();
        return redirect()->back()->with('success', 'Sirkuit darurat WhatsApp berhasil direset. Sistem siap mencoba mengirimkan pesan kembali.');
    }

    /**
     * Toggle the global WhatsApp master switch and synchronize all templates.
     */
    public function toggleGlobal(Request $request)
    {
        $current = Setting::isWhatsAppEnabled();
        $newState = !$current;
        Setting::setWhatsAppEnabled($newState);

        // Synchronize all templates in DB with the new master switch state
        WaTemplate::query()->update(['is_active' => $newState]);
        WaTemplate::clearCache();

        $message = $newState 
            ? 'Seluruh notifikasi WhatsApp berhasil DIAKTIFKAN. Saklar utama dan seluruh template kartu aktif.' 
            : 'Seluruh notifikasi WhatsApp berhasil DINONAKTIFKAN. Saklar utama dan seluruh template kartu dimatikan.';

        return redirect()->back()->with('success', $message);
    }

    /**
     * Toggle the status (active/inactive) for a specific template.
     */
    public function toggleStatus(Request $request, WaTemplate $waTemplate)
    {
        $newStatus = !$waTemplate->is_active;
        $waTemplate->update([
            'is_active' => $newStatus,
        ]);

        WaTemplate::clearCache($waTemplate->code);

        // If at least 1 template is active, keep master switch enabled; if all are inactive, disable master switch.
        $anyActive = WaTemplate::where('is_active', true)->exists();
        Setting::setWhatsAppEnabled($anyActive);

        $statusText = $newStatus ? 'diaktifkan' : 'dinonaktifkan';
        $message = "Template notifikasi '{$waTemplate->name}' berhasil {$statusText}.";

        return redirect()->back()->with('success', $message);
    }

    /**
     * Auto-ensure all required standard templates exist in the database (useful for hosting/production).
     */
    private function ensureDefaultTemplatesExist(): void
    {
        $requiredCodes = [
            'mentoring_requested',
            'mentoring_scheduled_by_dosen',
            'mentoring_status_updated',
            'mentoring_rescheduled',
            'mentoring_cancelled',
            'mentoring_reminder',
            'supervisor_assigned',
            'thesis_accepted',
            'acc_given',
            'revision_requested',
            'revision_submitted',
            'thesis_completed',
            'schedule_published',
            'schedule_published_lecturer',
            'schedule_reminder',
            'critical_student_reminder',
            'kaprodi_critical_summary',
            'birthday_student',
            'birthday_lecturer',
            'birthday_alumni',
            'skl_published',
            'graduation_rejected',
            'dosen_belum_selesai_bimbingan',
            'mahasiswa_bimbingan_pasif',
            'mahasiswa_belum_seminar',
            'mahasiswa_belum_sidang',
            'mahasiswa_belum_skripsi',
            'dosen_penguji_gelombang',
            'dosen_pembimbing_aktif',
            'dosen_penguji_belum_revisi',
            'mahasiswa_belum_balas_revisi',
            'all_mahasiswa_aktif',
            'mbkm_registration_approved',
            'mbkm_registration_revision',
            'mbkm_registration_rejected',
            'mbkm_supervisor_assigned',
            'mbkm_mentoring_scheduled',
            'mbkm_mentoring_reminder',
            'mbkm_seminar_scheduled',
            'mbkm_seminar_reminder',
            'mbkm_logbook_overdue',
        ];

        $existingCount = WaTemplate::whereIn('code', $requiredCodes)->count();
        if ($existingCount < count($requiredCodes)) {
            try {
                $seeder = new \Database\Seeders\WaTemplateSeeder();
                $seeder->run();
            } catch (\Throwable $e) {
                // Ignore if DB connection or permissions issue occurs
            }
        }

        // Ensure any birthday templates with legacy/different category or old student title are synced
        try {
            WaTemplate::whereIn('code', ['birthday_student', 'birthday_lecturer', 'birthday_alumni'])
                ->where('category', '!=', 'Ulang Tahun')
                ->update(['category' => 'Ulang Tahun']);

            $birthdayStudentTpl = WaTemplate::where('code', 'birthday_student')->first();
            $birthdayAlumniExists = WaTemplate::where('code', 'birthday_alumni')->exists();
            if (! $birthdayAlumniExists || ($birthdayStudentTpl && (
                $birthdayStudentTpl->name !== 'Ucapan Selamat Ulang Tahun (ke Mahasiswa)'
                || ! array_key_exists('prodi', $birthdayStudentTpl->available_variables ?? [])
            ))) {
                $seeder = new \Database\Seeders\WaTemplateSeeder();
                $seeder->run();
                WaTemplate::clearCache('birthday_student');
                WaTemplate::clearCache('birthday_alumni');
            }
        } catch (\Throwable $e) {
            // Ignore
        }
    }

    public function edit(WaTemplate $waTemplate)
    {
        return view('wa_templates.edit', compact('waTemplate'));
    }

    public function update(Request $request, WaTemplate $waTemplate)
    {
        $request->validate([
            'content' => 'required|string|min:5',
        ]);

        $updateData = [
            'content' => $request->input('content'),
            'is_customized' => true,
        ];

        if ($request->has('is_active')) {
            $updateData['is_active'] = (bool) $request->input('is_active');
        }

        $waTemplate->update($updateData);

        WaTemplate::clearCache($waTemplate->code);

        return redirect()->route('wa-templates.index', ['category' => $waTemplate->category])
            ->with('success', "Template WhatsApp '{$waTemplate->name}' berhasil diperbarui.");
    }

    public function reset(WaTemplate $waTemplate)
    {
        // Mark not customized first so seeder will overwrite content with factory default
        $waTemplate->update(['is_customized' => false]);

        // Re-run seeder data
        $seeder = new \Database\Seeders\WaTemplateSeeder();
        $seeder->run();

        // Refetch and clear cache
        $waTemplate->refresh();
        WaTemplate::clearCache($waTemplate->code);

        return redirect()->back()->with('success', "Template WhatsApp '{$waTemplate->name}' berhasil dikembalikan ke format default pabrikan.");
    }
}
