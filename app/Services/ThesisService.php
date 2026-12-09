<?php

namespace App\Services;

use App\Models\Thesis;
use App\Models\User;
use App\Models\ActivityLog;
use App\Notifications\GeneralNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;

class ThesisService
{
    /**
     * Create a new thesis application.
     */
    public function createThesis(array $data)
    {
        $isStaff = Auth::check() && in_array(Auth::user()->role, ['admin', 'kaprodi'], true);
        $studentId = $isStaff ? ($data['student_id'] ?? Auth::id()) : Auth::id();
        $student = User::findOrFail($studentId);

        $existing = Thesis::where('student_id', $studentId)
            ->whereIn('status', ['pending', 'active'])
            ->first();

        if ($existing) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'title' => ['Mahasiswa ini sudah memiliki pengajuan skripsi aktif/pending.']
            ]);
        }

        $thesis = Thesis::create([
            'student_id'               => $studentId,
            'title'                    => $data['title'],
            'abstract'                 => $data['abstract'],
            'requested_pembimbing1_id' => $data['requested_pembimbing1_id'] ?? null,
            'requested_pembimbing2_id' => $data['requested_pembimbing2_id'] ?? null,
            'status'                   => 'pending',
        ]);

        $submitterName = Auth::user()->name;
        ActivityLog::log('Pengajuan Judul', "Pengajuan judul skripsi baru untuk {$student->name}: {$data['title']} (Diajukan oleh {$submitterName})", 'Skripsi', $thesis, [
            'title' => $data['title'],
            'status' => 'pending'
        ]);

        // Notify Admins & Kaprodi
        $admins = User::whereIn('role', ['admin', 'kaprodi'])->get();
        Notification::send($admins, new GeneralNotification(
            'Pengajuan Judul Baru',
            "Pengajuan judul skripsi baru untuk mahasiswa " . $student->name . ".",
            route('theses.index'),
            'info'
        ));

        return $thesis;
    }

    /**
     * Assign supervisors to a thesis.
     */
    public function assignPembimbing(Thesis $thesis, array $data)
    {
        $thesis->update([
            'pembimbing1_id' => $data['pembimbing1_id'],
            'pembimbing2_id' => $data['pembimbing2_id'],
            'status' => 'active',
        ]);

        // Define relations first so they are available for logging and notifications
        $student = $thesis->student;
        $p1 = $thesis->pembimbing1;
        $p2 = $thesis->pembimbing2;

        ActivityLog::log('Penugasan Pembimbing', "Admin menetapkan pembimbing dan mengaktifkan status skripsi untuk mahasiswa {$student->name}.", 'Skripsi', $thesis, [
            'pembimbing1' => $p1->name,
            'pembimbing2' => $p2->name,
            'status' => 'active'
        ]);

        // Notify Student & Dosens

        if ($student) {
            $student->notify(new GeneralNotification(
                'Dosen Pembimbing Ditetapkan',
                "Dosen pembimbing Anda telah ditetapkan: {$p1->name} dan {$p2->name}.",
                route('dashboard'),
                'success'
            ));
            
            $student->notify(new \App\Notifications\ThesisAccepted($thesis));
        }

        Notification::send([$p1, $p2], new GeneralNotification(
            'Penugasan Pembimbing Baru',
            "Anda telah ditugaskan sebagai pembimbing skripsi mahasiswa {$student->name}.",
            route('theses.index'),
            'info'
        ));
        
        if ($p1) {
            $p1->notify(new \App\Notifications\SupervisorAssigned($thesis, 'Pembimbing 1'));
        }
        if ($p2) {
            $p2->notify(new \App\Notifications\SupervisorAssigned($thesis, 'Pembimbing 2'));
        }
    }

    /**
     * Unassign / Rollback supervisors for a thesis back to pending status.
     */
    public function unassignPembimbing(Thesis $thesis)
    {
        $oldP1Name = $thesis->pembimbing1?->name ?? 'Belum ada';
        $oldP2Name = $thesis->pembimbing2?->name ?? 'Belum ada';
        $student = $thesis->student;

        $thesis->update([
            'pembimbing1_id' => null,
            'pembimbing2_id' => null,
            'status'         => 'pending',
            'acc_up_p1'      => false,
            'acc_up_p2'      => false,
            'acc_sidang_p1'  => false,
            'acc_sidang_p2'  => false,
        ]);

        $userName = Auth::user()->name ?? 'Admin';
        ActivityLog::log('Rollback Pembimbing', "{$userName} membatalkan penugasan pembimbing (sebelumnya P1: {$oldP1Name}, P2: {$oldP2Name}) dan mengembalikan status skripsi {$student->name} ke Menunggu (Pending).", 'Skripsi', $thesis, [
            'previous_p1' => $oldP1Name,
            'previous_p2' => $oldP2Name,
            'status' => 'pending'
        ]);

        if ($student) {
            $student->notify(new GeneralNotification(
                'Penugasan Pembimbing Dibatalkan / Di-reset',
                "Penugasan pembimbing skripsi Anda telah di-reset oleh Kaprodi/Admin ke status Menunggu (Pending).",
                route('dashboard'),
                'warning'
            ));
        }
    }

    /**
     * Update thesis data.
     */
    public function updateThesis(Thesis $thesis, array $data)
    {
        if (Auth::user()->role === 'mahasiswa') {
            if (
                $thesis->status === 'completed'
                || $thesis->acc_up_p1
                || $thesis->acc_up_p2
                || $thesis->acc_sidang_p1
                || $thesis->acc_sidang_p2
            ) {
                abort(403, 'Judul skripsi tidak dapat diubah mandiri setelah mendapat ACC pembimbing atau dinyatakan lulus.');
            }

            $thesis->update([
                'title' => $data['title'],
                'final_title' => $data['title'],
                'abstract' => $data['abstract'] ?? $thesis->abstract,
            ]);
            
            ActivityLog::log('Revisi Judul', "Mahasiswa merevisi judul atau deskripsi skripsi.", 'Skripsi', $thesis, [
                'title' => $data['title']
            ]);
        } else {
            $thesis->update([
                'title' => $data['final_title'],
                'final_title' => $data['final_title'],
                'pembimbing1_id' => $data['pembimbing1_id'],
                'pembimbing2_id' => $data['pembimbing2_id'],
            ]);
        }
    }

    /**
     * Toggle ACC status for a thesis.
     */
    public function toggleAcc(Thesis $thesis, string $type, ?string $slot = null, bool $viaKaprodi = false)
    {
        $user = Auth::user();
        $isBypass = false;

        if (in_array($user->role, ['admin', 'kaprodi'], true)) {
            $targetSlot = $slot ?? request('slot', 'p1');
            $viaKaprodi = $viaKaprodi || request()->boolean('via_kaprodi');

            if ($targetSlot === 'p2') {
                $column = $type === 'up' ? 'acc_up_p2' : 'acc_sidang_p2';
                $isBypass = $viaKaprodi || ((int) $user->id !== (int) $thesis->pembimbing2_id);
            } elseif ($targetSlot === 'all') {
                $col1 = $type === 'up' ? 'acc_up_p1' : 'acc_sidang_p1';
                $col2 = $type === 'up' ? 'acc_up_p2' : 'acc_sidang_p2';
                $newVal = !($thesis->$col1 && $thesis->$col2);
                $thesis->$col1 = $newVal;
                $thesis->$col2 = $newVal;
                $thesis->save();

                $typeName = $type === 'up' ? 'Seminar UP' : 'Sidang Akhir';
                $statusText = $newVal ? 'memberikan' : 'membatalkan';
                ActivityLog::log('ACC Bimbingan', "{$user->role} ({$user->name}) {$statusText} ACC {$typeName} (P1 & P2) untuk mahasiswa {$thesis->student->name}.", 'Skripsi', $thesis);
                if ($newVal) {
                    $thesis->student->notify(new \App\Notifications\AccNotification($thesis, $type, $user, true));
                }
                return $newVal ? 'diberikan' : 'dibatalkan';
            } else {
                $column = $type === 'up' ? 'acc_up_p1' : 'acc_sidang_p1';
                $isBypass = $viaKaprodi || ((int) $user->id !== (int) $thesis->pembimbing1_id);
            }
        } else {
            $column = $this->getAccColumn($thesis, (int) $user->id, $type);
        }

        if (!$column) {
            throw new \Exception('Anda tidak memiliki otoritas untuk memberikan ACC pada mahasiswa ini.');
        }

        $thesis->$column = !$thesis->$column;
        $thesis->save();

        $typeName = $type === 'up' ? 'Seminar UP' : 'Sidang Akhir';
        $statusText = $thesis->$column ? 'memberikan' : 'membatalkan';

        ActivityLog::log('ACC Bimbingan', "{$user->name} ({$user->role}) {$statusText} ACC {$typeName} untuk mahasiswa {$thesis->student->name}.", 'Skripsi', $thesis, [
            'type' => $type,
            'action' => $statusText,
            'user' => $user->name
        ]);
        
        if ($thesis->$column) {
            $thesis->student->notify(new \App\Notifications\AccNotification($thesis, $type, $user, $isBypass));
        }

        return $thesis->$column ? 'diberikan' : 'dibatalkan';
    }

    private function getAccColumn(Thesis $thesis, int $userId, string $type)
    {
        if ($userId === (int) $thesis->pembimbing1_id) {
            return $type === 'up' ? 'acc_up_p1' : 'acc_sidang_p1';
        } elseif ($userId === (int) $thesis->pembimbing2_id) {
            return $type === 'up' ? 'acc_up_p2' : 'acc_sidang_p2';
        }
        return null;
    }

    /**
     * Create a new migrated thesis bypass
     */
    public function createMigrationThesis(array $data)
    {
        $student = User::find($data['student_id']);
        
        $thesis = Thesis::create([
            'student_id'               => $data['student_id'],
            'title'                    => $data['title'],
            'abstract'                 => $data['abstract'],
            'pembimbing1_id'           => $data['pembimbing1_id'],
            'pembimbing2_id'           => $data['pembimbing2_id'],
            'status'                   => 'active',
            'is_migrated'              => true,
            'acc_up_p1'                => in_array($data['current_stage'], ['Selesai Seminar UP', 'Siap Sidang']),
            'acc_up_p2'                => in_array($data['current_stage'], ['Selesai Seminar UP', 'Siap Sidang']),
        ]);

        $submitterName = Auth::user()->name;
        ActivityLog::log('Input Data Migrasi Skripsi', "Admin menginput data skripsi berjalan (migrasi) untuk {$student->name} pada tahap {$data['current_stage']}.", 'Skripsi', $thesis, [
            'title' => $data['title'],
            'status' => 'active',
            'stage' => $data['current_stage']
        ]);

        return $thesis;
    }
}
