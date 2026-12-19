<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AppSetting extends Model
{
    public const CREATED_AT = null;

    protected $fillable = [
        'key',
        'value',
        'updated_by',
        'updated_at',
    ];

    protected $casts = [
        'updated_at' => 'datetime',
    ];

    public static function getJson(string $key, mixed $default = null): mixed
    {
        try {
            if (! Schema::hasTable('app_settings')) {
                return $default;
            }

            $record = static::query()->where('key', $key)->first();
            if (! $record) {
                return $default;
            }

            $decoded = json_decode((string) $record->value, true);

            return json_last_error() === JSON_ERROR_NONE ? $decoded : $default;
        } catch (Throwable) {
            return $default;
        }
    }

    public static function setJson(string $key, mixed $value, ?int $updatedBy = null): self
    {
        return static::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => json_encode($value, JSON_UNESCAPED_UNICODE),
                'updated_by' => $updatedBy,
                'updated_at' => now(),
            ]
        );
    }

    /**
     * @return array{enabled: bool, message: ?string, enabled_at: ?string, enabled_by: ?int}
     */
    public static function getMaintenance(): array
    {
        $raw = static::getJson('maintenance', []);
        if (! is_array($raw)) {
            $raw = [];
        }

        return [
            'enabled' => (bool) ($raw['enabled'] ?? false),
            'message' => isset($raw['message']) && is_string($raw['message']) && $raw['message'] !== ''
                ? $raw['message']
                : null,
            'enabled_at' => $raw['enabled_at'] ?? null,
            'enabled_by' => isset($raw['enabled_by']) ? (int) $raw['enabled_by'] : null,
        ];
    }
}
