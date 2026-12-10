<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NeoFeederSetting extends Model
{
    public const DEFAULT_WS_URL = 'http://feeder.unsub.ac.id:8100/ws/live2.php';

    protected $fillable = [
        'ws_url',
        'username',
        'password',
        'prodi_ids',
        'is_enabled',
        'last_tested_at',
        'last_test_status',
        'last_test_message',
        'last_synced_at',
        'last_sync_summary',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'password' => 'encrypted',
        'prodi_ids' => 'array',
        'is_enabled' => 'boolean',
        'last_tested_at' => 'datetime',
        'last_synced_at' => 'datetime',
    ];

    public static function current(): self
    {
        return self::firstOrCreate([], [
            'ws_url' => self::DEFAULT_WS_URL,
            'is_enabled' => false,
        ]);
    }

    public function hasCredentials(): bool
    {
        return ! empty($this->ws_url)
            && ! empty($this->username)
            && ! empty($this->password);
    }
}
