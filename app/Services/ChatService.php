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

        if ($user->role === 'mahasiswa') {
            $thesis = Thesis::where('student_id', $user->id)->first();
            $allowedIds = $thesis ? array_filter([$thesis->pembimbing1_id, $thesis->pembimbing2_id]) : [];

            if (Schema::hasTable('academic_advisors')) {
                $paIds = AcademicAdvisor::where('student_id', $user->id)
                    ->pluck('advisor_id')
                    ->all();
                $allowedIds = array_merge($allowedIds, $paIds);
            }

            if (Schema::hasTable('mbkm_registrations')) {
                $mbkmIds = MbkmRegistration::where('student_id', $user->id)
                    ->get(['supervisor_id', 'supervisor2_id', 'mitra_user_id'])
                    ->flatMap(fn ($reg) => [$reg->supervisor_id, $reg->supervisor2_id, $reg->mitra_user_id])
                    ->all();
                $allowedIds = array_merge($allowedIds, $mbkmIds);
            }

            $allowedIds = array_values(array_unique(array_filter($allowedIds)));
            $query->where(function ($q) use ($allowedIds) {
                $q->whereIn('id', $allowedIds)->orWhereIn('role', ['admin', 'kaprodi']);
            });
        } elseif ($user->role === 'dosen') {
            $studentIds = Thesis::where(function ($q) use ($user) {
                    $q->where('pembimbing1_id', $user->id)
                        ->orWhere('pembimbing2_id', $user->id);
                })
                ->where('status', '!=', 'completed')
                ->pluck('student_id')
                ->all();

            if (Schema::hasTable('academic_advisors')) {
                $paStudentIds = AcademicAdvisor::where('advisor_id', $user->id)
                    ->pluck('student_id')
                    ->all();
                $studentIds = array_merge($studentIds, $paStudentIds);
            }

            if (Schema::hasTable('mbkm_registrations')) {
                $mbkmStudentIds = MbkmRegistration::where(function ($q) use ($user) {
                        $q->where('supervisor_id', $user->id)
                            ->orWhere('supervisor2_id', $user->id);
                    })
                    ->pluck('student_id')
                    ->all();
                $studentIds = array_merge($studentIds, $mbkmStudentIds);
            }

            $studentIds = array_values(array_unique(array_filter($studentIds)));
            $query->where(function ($q) use ($studentIds) {
                $q->whereIn('id', $studentIds)->orWhereIn('role', ['admin', 'kaprodi']);
            });
        } elseif ($user->role === 'mitra') {
            $studentIds = [];
            if (Schema::hasTable('mbkm_registrations')) {
                $studentIds = MbkmRegistration::where(function ($q) use ($user) {
                        $q->where('mitra_user_id', $user->id)
                            ->orWhere('supervisor2_id', $user->id);
                    })
                    ->pluck('student_id')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
            }

            $query->where(function ($q) use ($studentIds) {
                $q->whereIn('id', $studentIds)->orWhereIn('role', ['admin', 'kaprodi']);
            });
        }
        
        return $query->orderBy('name', 'asc')->get();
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
