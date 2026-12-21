<?php

namespace App\Services;

use App\Models\AcademicAdvisor;
use App\Models\ActivityLog;
use App\Models\MbkmRegistration;
use App\Models\Message;
use App\Models\Thesis;
use App\Models\User;
use App\Notifications\GeneralNotification;
use App\Events\MessageSent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ChatService
{
    /**
     * Get allowed users based on the current user's role.
     */
    public function getAllowedUsers()
    {
        $user = Auth::user();
        $query = User::where('id', '!=', $user->id);
        $contextMap = [];

        $addContext = function (?int $targetId, string $label) use (&$contextMap): void {
            if (!$targetId) {
                return;
            }
            $contextMap[$targetId] ??= [];
            if (!in_array($label, $contextMap[$targetId], true)) {
                $contextMap[$targetId][] = $label;
            }
        };

        if ($user->role === 'mahasiswa') {
            $thesis = Thesis::where('student_id', $user->id)->first();
            $allowedIds = [];
            if ($thesis) {
                if ($thesis->pembimbing1_id) {
                    $allowedIds[] = $thesis->pembimbing1_id;
                    $addContext((int) $thesis->pembimbing1_id, 'Dosen Pembimbing 1 Tugas Akhir');
                }
                if ($thesis->pembimbing2_id) {
                    $allowedIds[] = $thesis->pembimbing2_id;
                    $addContext((int) $thesis->pembimbing2_id, 'Dosen Pembimbing 2 Tugas Akhir');
                }
            }

            if (Schema::hasTable('academic_advisors')) {
                $paIds = AcademicAdvisor::where('student_id', $user->id)
                    ->pluck('advisor_id')
                    ->all();
                foreach ($paIds as $paId) {
                    $addContext((int) $paId, 'Dosen PA (Perwalian)');
                }
                $allowedIds = array_merge($allowedIds, $paIds);
            }

            if (Schema::hasTable('mbkm_registrations')) {
                $mbkmRegs = MbkmRegistration::where('student_id', $user->id)
                    ->get(['supervisor_id', 'supervisor2_id', 'mitra_user_id']);
                foreach ($mbkmRegs as $reg) {
                    if ($reg->supervisor_id) {
                        $allowedIds[] = $reg->supervisor_id;
                        $addContext((int) $reg->supervisor_id, 'Dosen Pembimbing 1 MBKM');
                    }
                    if ($reg->supervisor2_id) {
                        $allowedIds[] = $reg->supervisor2_id;
                        $addContext((int) $reg->supervisor2_id, 'Pembimbing 2 MBKM');
                    }
                    if ($reg->mitra_user_id && (int) $reg->mitra_user_id !== (int) $reg->supervisor2_id) {
                        $allowedIds[] = $reg->mitra_user_id;
                        $addContext((int) $reg->mitra_user_id, 'Pembimbing Mitra MBKM');
                    }
                }
            }

            $allowedIds = array_values(array_unique(array_filter($allowedIds)));
            $query->where(function ($q) use ($allowedIds) {
                $q->whereIn('id', $allowedIds)->orWhereIn('role', ['admin', 'kaprodi']);
            });
        } elseif ($user->role === 'dosen') {
            $theses = Thesis::where(function ($q) use ($user) {
                    $q->where('pembimbing1_id', $user->id)
                        ->orWhere('pembimbing2_id', $user->id);
                })
                ->where('status', '!=', 'completed')
                ->get(['student_id', 'pembimbing1_id', 'pembimbing2_id']);

            $studentIds = [];
            foreach ($theses as $t) {
                if ($t->student_id) {
                    $studentIds[] = $t->student_id;
                    if ((int) $t->pembimbing1_id === (int) $user->id) {
                        $addContext((int) $t->student_id, 'Mahasiswa Bimbingan 1 Tugas Akhir');
                    }
                    if ((int) $t->pembimbing2_id === (int) $user->id) {
                        $addContext((int) $t->student_id, 'Mahasiswa Bimbingan 2 Tugas Akhir');
                    }
                }
            }

            if (Schema::hasTable('academic_advisors')) {
                $paStudentIds = AcademicAdvisor::where('advisor_id', $user->id)
                    ->pluck('student_id')
                    ->all();
                foreach ($paStudentIds as $sid) {
                    $addContext((int) $sid, 'Mahasiswa Perwalian (PA)');
                }
                $studentIds = array_merge($studentIds, $paStudentIds);
            }

            if (Schema::hasTable('mbkm_registrations')) {
                $mbkmRegs = MbkmRegistration::where(function ($q) use ($user) {
                        $q->where('supervisor_id', $user->id)
                            ->orWhere('supervisor2_id', $user->id);
                    })
                    ->get(['student_id', 'supervisor_id', 'supervisor2_id', 'mitra_user_id']);

                foreach ($mbkmRegs as $reg) {
                    if ($reg->student_id) {
                        $studentIds[] = $reg->student_id;
                        if ((int) $reg->supervisor_id === (int) $user->id) {
                            $addContext((int) $reg->student_id, 'Mahasiswa Bimbingan 1 MBKM');
                            if ($reg->supervisor2_id && (int) $reg->supervisor2_id !== (int) $user->id) {
                                $studentIds[] = $reg->supervisor2_id;
                                $addContext((int) $reg->supervisor2_id, 'Pembimbing 2 MBKM');
                            }
                        }
                        if ((int) $reg->supervisor2_id === (int) $user->id) {
                            $addContext((int) $reg->student_id, 'Mahasiswa Bimbingan 2 MBKM');
                            if ($reg->supervisor_id && (int) $reg->supervisor_id !== (int) $user->id) {
                                $studentIds[] = $reg->supervisor_id;
                                $addContext((int) $reg->supervisor_id, 'Pembimbing 1 MBKM');
                            }
                        }
                    }
                    if (! empty($reg->mitra_user_id) && (int) $reg->mitra_user_id !== (int) $user->id) {
                        $studentIds[] = $reg->mitra_user_id;
                        $addContext((int) $reg->mitra_user_id, 'Mitra MBKM');
                    }
                }
            }

            $studentIds = array_values(array_unique(array_filter($studentIds)));
            $query->where(function ($q) use ($studentIds) {
                $q->whereIn('id', $studentIds)->orWhereIn('role', ['admin', 'kaprodi']);
            });
        } elseif ($user->role === 'mitra') {
            $contactIds = [];
            if (Schema::hasTable('mbkm_registrations')) {
                $mbkmRegs = MbkmRegistration::where(function ($q) use ($user) {
                        $q->where('mitra_user_id', $user->id)
                            ->orWhere('supervisor2_id', $user->id);
                    })
                    ->get(['student_id', 'supervisor_id', 'supervisor2_id', 'mitra_user_id']);

                foreach ($mbkmRegs as $reg) {
                    if ($reg->student_id) {
                        $contactIds[] = (int) $reg->student_id;
                        $addContext((int) $reg->student_id, 'Peserta MBKM');
                    }
                    if ($reg->supervisor_id && (int) $reg->supervisor_id !== (int) $user->id) {
                        $contactIds[] = (int) $reg->supervisor_id;
                        $addContext((int) $reg->supervisor_id, 'Pembimbing 1 MBKM');
                    }
                    if ($reg->supervisor2_id && (int) $reg->supervisor2_id !== (int) $user->id) {
                        $contactIds[] = (int) $reg->supervisor2_id;
                        $addContext((int) $reg->supervisor2_id, 'Pembimbing 2 MBKM');
                    }
                }
                $contactIds = array_values(array_unique(array_filter($contactIds)));
            }

            $query->where(function ($q) use ($contactIds) {
                $q->whereIn('id', $contactIds)->orWhereIn('role', ['admin', 'kaprodi']);
            });
        }

        $users = $query->orderBy('name', 'asc')->get();

        foreach ($users as $contact) {
            $labels = $contextMap[$contact->id] ?? [];

            if ($contact->role === 'kaprodi') {
                $labels[] = 'Kaprodi';
            } elseif ($contact->role === 'admin') {
                $labels[] = 'Admin Prodi';
            } elseif (empty($labels)) {
                $labels[] = match ($contact->role) {
                    'mahasiswa' => 'Mahasiswa',
                    'dosen' => 'Dosen',
                    'mitra' => 'Mitra MBKM',
                    default => ucfirst((string) $contact->role),
                };
            }

            $contact->setAttribute('chat_context_label', implode(' · ', array_values(array_unique($labels))));
        }

        return $users;
    }

    /**
     * Determine whether the currently authenticated user is allowed to chat with the target user.
     */
    public function canChatWith(User $targetUser): bool
    {
        $user = Auth::user();
        if (!$user || $user->id === $targetUser->id) {
            return false;
        }

        if (in_array($user->role, ['admin', 'kaprodi'], true) || in_array($targetUser->role, ['admin', 'kaprodi'], true)) {
            return true;
        }

        return $this->getAllowedUsers()->contains('id', $targetUser->id);
    }

    /**
     * Send a new message.
     */
    public function sendMessage(User $receiver, array $data)
    {
        $sender = Auth::user();
        $message = Message::create([
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'message' => $data['message'],
            'is_read' => false,
        ]);

        ActivityLog::log('Kirim Pesan', "User mengirim pesan chat ke {$receiver->name}.", 'Chat');
        
        broadcast(new MessageSent($message))->toOthers();

        $receiver->notify(new GeneralNotification(
            'Pesan Baru',
            $sender->name . ": " . Str::limit($data['message'], 50),
            route('chat.show', $sender->id),
            'message'
        ));

        return $message;
    }

    /**
     * Mark messages as read.
     */
    public function markAsRead(User $sender)
    {
        Message::where('sender_id', $sender->id)
            ->where('receiver_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    /**
     * Get unread counts.
     */
    public function getUnreadCounts()
    {
        return Message::where('receiver_id', Auth::id())
            ->where('is_read', false)
            ->selectRaw('sender_id, count(*) as count')
            ->groupBy('sender_id')
            ->pluck('count', 'sender_id');
    }
}
