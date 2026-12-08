<?php

namespace App\Traits;

use App\Models\ActivityLog;

trait Auditable
{
    private const SENSITIVE_AUDIT_KEYS = [
        'password',
        'remember_token',
        'signature',
        'signature_token',
        'phone_number',
        'google_id',
        'github_id',
        'code_hash',
        'public_key_pem',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * Collect lowercase attribute keys that must never be persisted into activity_logs.
     *
     * @return array<int, string>
     */
    protected static function getSensitiveAuditableKeys(object $model): array
    {
        $keys = self::SENSITIVE_AUDIT_KEYS;

        if (method_exists($model, 'getHidden')) {
            $keys = array_merge($keys, $model->getHidden());
        }

        if (method_exists($model, 'getCasts')) {
            foreach ($model->getCasts() as $attr => $cast) {
                if (is_string($cast) && ($cast === 'encrypted' || str_starts_with($cast, 'encrypted:'))) {
                    $keys[] = $attr;
                }
            }
        }

        return array_values(array_unique(array_map('strtolower', $keys)));
    }

    /**
     * Strip hidden, secret, and encrypted attributes before writing audit log properties.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected static function sanitizeAuditableAttributes(object $model, array $attributes): array
    {
        $blocked = array_flip(static::getSensitiveAuditableKeys($model));

        return array_filter(
            $attributes,
            fn ($key) => !isset($blocked[strtolower((string) $key)]),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * Boot the Auditable trait for a model.
     *
     * @return void
     */
    public static function bootAuditable()
    {
        static::updated(function ($model) {
            $oldData = [];
            $newData = [];
            $blocked = array_flip(static::getSensitiveAuditableKeys($model));

            // Identify which fields actually changed
            foreach ($model->getChanges() as $key => $value) {
                // Ignore timestamp fields or hidden/sensitive fields
                if (
                    in_array($key, ['updated_at', 'created_at', 'last_login_at'], true)
                    || isset($blocked[strtolower((string) $key)])
                ) {
                    continue;
                }

                $oldData[$key] = $model->getOriginal($key);
                $newData[$key] = $value;
            }

            // Only log if there are actual data changes
            if (!empty($newData)) {
                ActivityLog::log(
                    activity: 'Data Diperbarui',
                    description: 'Terdapat pembaruan data pada ' . class_basename($model) . ' ID: ' . $model->id,
                    module: class_basename($model),
                    subject: $model,
                    properties: [
                        'before' => $oldData,
                        'after' => $newData,
                    ]
                );
            }
        });

        static::created(function ($model) {
            ActivityLog::log(
                activity: 'Data Dibuat',
                description: 'Data baru berhasil ditambahkan pada ' . class_basename($model) . ' ID: ' . $model->id,
                module: class_basename($model),
                subject: $model,
                properties: [
                    'after' => static::sanitizeAuditableAttributes($model, $model->getAttributes()),
                ]
            );
        });

        static::deleted(function ($model) {
            ActivityLog::log(
                activity: 'Data Dihapus',
                description: 'Data telah dihapus dari ' . class_basename($model) . ' ID: ' . $model->id,
                module: class_basename($model),
                subject: $model,
                properties: [
                    'before' => static::sanitizeAuditableAttributes($model, $model->getAttributes()),
                ]
            );
        });
    }
}
