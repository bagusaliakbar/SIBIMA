<?php

namespace App\Services;

use App\Models\User;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Crypt;

class UserService
{
    /**
     * Create a new user.
     */
    public function createUser(array $data, $avatarFile = null)
    {
        $avatarPath = null;
        if ($avatarFile) {
            $avatarPath = $this->processAvatarFile($avatarFile);
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'username' => $data['username'] ?? $data['identifier'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'identifier' => $data['identifier'],
            'entry_year' => $data['entry_year'] ?? null,
            'birth_date' => $data['birth_date'] ?? null,
            'phone_number' => $data['phone_number'] ?? null,
            'research_interests' => $data['research_interests'] ?? null,
            'avatar' => $avatarPath,
            'is_active' => true,
        ]);

        ActivityLog::log('Tambah Pengguna', "Admin menambahkan pengguna baru: {$user->name} ({$user->role}).", 'User');

        return $user;
    }

    /**
     * Update an existing user.
     */
    public function updateUser(User $user, array $data, $avatarFile = null)
    {
        $updateData = [
            'name' => $data['name'] ?? $user->name,
            'email' => $data['email'] ?? $user->email,
            'role' => $data['role'] ?? $user->role,
            'identifier' => $data['identifier'] ?? $user->identifier,
            'nip_nik' => array_key_exists('nip_nik', $data) ? $data['nip_nik'] : $user->nip_nik,
            'entry_year' => $data['entry_year'] ?? $user->entry_year,
            'birth_date' => array_key_exists('birth_date', $data) ? $data['birth_date'] : $user->birth_date,
            'birth_place' => array_key_exists('birth_place', $data) ? $data['birth_place'] : $user->birth_place,
            'phone_number' => $data['phone_number'] ?? $user->phone_number,
            'home_phone' => array_key_exists('home_phone', $data) ? $data['home_phone'] : $user->home_phone,
            'address' => array_key_exists('address', $data) ? $data['address'] : $user->address,
            'research_interests' => $data['research_interests'] ?? $user->research_interests,
        ];

        if ($avatarFile) {
            $updateData['avatar'] = $this->processAvatarFile($avatarFile);
        }

        if (!empty($data['email']) && $data['email'] !== $user->email) {
            $user->email_verified_at = null;
        }

        $roleChanged = isset($data['role']) && $data['role'] !== $user->role;
        $passwordChanged = !empty($data['password']);

        if ($passwordChanged) {
            $updateData['password'] = Hash::make($data['password']);
        }

        $user->update($updateData);

        if ($passwordChanged || $roleChanged) {
            $user->forceFill([
                'remember_token' => \Illuminate\Support\Str::random(60),
            ])->save();

            try {
                $sessionQuery = \Illuminate\Support\Facades\DB::table('sessions')
                    ->where('user_id', $user->id);

                if (\Illuminate\Support\Facades\Auth::id() === $user->id && request()->hasSession()) {
                    $sessionQuery->where('id', '!=', request()->session()->getId());
                }

                $sessionQuery->delete();
            } catch (\Throwable $e) {
            }
        }

        ActivityLog::log('Edit Pengguna', "Data pengguna diperbarui: {$user->name}.", 'User');

        return $user;
    }

    /**
     * Delete a user.
     */
    public function deleteUser(User $user)
    {
        // Avatar is now in database, no need to delete file

        $user->delete();
        ActivityLog::log('Hapus Pengguna', "Pengguna dihapus: {$user->name}.", 'User');
    }

    /**
     * Delete multiple users in bulk.
     */
    public function bulkDeleteUsers(array $userIds): int
    {
        $users = User::whereIn('id', $userIds)
            ->where('role', '!=', 'admin')
            ->when(\Illuminate\Support\Facades\Auth::id(), fn ($q, $authId) => $q->where('id', '!=', $authId))
            ->get();

        $count = $users->count();
        if ($count === 0) {
            return 0;
        }

        $names = $users->pluck('name')->take(5)->join(', ');
        if ($count > 5) {
            $names .= " dan " . ($count - 5) . " lainnya";
        }

        foreach ($users as $user) {
            $user->delete();
        }

        ActivityLog::log('Hapus Pengguna Massal', "Menghapus {$count} pengguna secara massal ({$names}).", 'User');

        return $count;
    }

    /**
     * Toggle user active status.
     */
    public function toggleStatus(User $user)
    {
        $user->update(['is_active' => !$user->is_active]);
        if (!$user->is_active) {
            $user->forceFill([
                'remember_token' => \Illuminate\Support\Str::random(60),
            ])->save();

            try {
                \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->delete();
            } catch (\Throwable $e) {}
        }
        $status = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        ActivityLog::log('Toggle Status User', "Status akun pengguna {$user->name} {$status}.", 'User');
        return $status;
    }
    /**
     * Update user signature.
     */
    public function updateSignature(User $user, $signatureFile)
    {
        $signatureData = file_get_contents($signatureFile->getRealPath());
        $base64 = base64_encode($signatureData);
        $mime = $signatureFile->getMimeType();
        $base64String = 'data:' . $mime . ';base64,' . $base64;
        
        $encryptedContent = Crypt::encrypt($base64String);

        $user->signature = $encryptedContent;
        
        if (!$user->signature_token) {
            $user->signature_token = \Illuminate\Support\Str::uuid();
        }
        
        $user->save();
        ActivityLog::log('Update Tanda Tangan', 'User memperbarui tanda tangan digital mereka.', 'Profil');
    }

    /**
     * Resize and encode avatar image to prevent oversized data in database and cache.
     */
    private function processAvatarFile($avatarFile): string
    {
        $path = $avatarFile->getRealPath();
        $mime = $avatarFile->getMimeType();
        $imageData = file_get_contents($path);

        if (extension_loaded('gd') && function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring($imageData);
            if ($img !== false) {
                $w = imagesx($img);
                $h = imagesy($img);
                $maxDim = 300;

                if ($w > $maxDim || $h > $maxDim) {
                    $ratio = min($maxDim / $w, $maxDim / $h);
                    $newW = (int) ($w * $ratio);
                    $newH = (int) ($h * $ratio);

                    $thumb = imagecreatetruecolor($newW, $newH);
                    imagealphablending($thumb, false);
                    imagesavealpha($thumb, true);
                    imagecopyresampled($thumb, $img, 0, 0, 0, 0, $newW, $newH, $w, $h);

                    ob_start();
                    imagejpeg($thumb, null, 85);
                    $imageData = ob_get_clean();

                    imagedestroy($thumb);
                    imagedestroy($img);
                    $mime = 'image/jpeg';
                } else {
                    imagedestroy($img);
                }
            }
        }

        return 'data:' . $mime . ';base64,' . base64_encode($imageData);
    }
}
