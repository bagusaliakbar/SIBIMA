<?php

use App\Notifications\GeneralNotification;
use App\Notifications\MentoringRequested;
use App\Notifications\MentoringStatusUpdatedNotification;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        $pairedTypesByTitle = [
            'Pengajuan Bimbingan' => MentoringRequested::class,
            'Status Bimbingan Diperbarui' => MentoringStatusUpdatedNotification::class,
        ];

        $idsToDelete = [];

        $rows = DB::table('notifications')
            ->where('type', GeneralNotification::class)
            ->select(['id', 'notifiable_type', 'notifiable_id', 'data', 'created_at'])
            ->cursor();

        foreach ($rows as $row) {
            if (! $row->created_at) {
                continue;
            }

            $payload = json_decode((string) $row->data, true);
            $title = is_array($payload) ? ($payload['title'] ?? null) : null;

            if (! is_string($title) || ! isset($pairedTypesByTitle[$title])) {
                continue;
            }

            $createdAt = Carbon::parse($row->created_at);

            $hasPair = DB::table('notifications')
                ->where('notifiable_type', $row->notifiable_type)
                ->where('notifiable_id', $row->notifiable_id)
                ->where('type', $pairedTypesByTitle[$title])
                ->whereBetween('created_at', [
                    $createdAt->copy()->subMinutes(10)->toDateTimeString(),
                    $createdAt->copy()->addMinutes(10)->toDateTimeString(),
                ])
                ->exists();

            if ($hasPair) {
                $idsToDelete[] = $row->id;
            }
        }

        foreach (array_chunk($idsToDelete, 500) as $chunk) {
            DB::table('notifications')->whereIn('id', $chunk)->delete();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // One-time cleanup migration; deleted duplicate records are not restored.
    }
};
