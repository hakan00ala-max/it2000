<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/** Key/value store editable from the admin Settings page. Secrets (SMS key, Telegram token) are stored encrypted. */
class Setting extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_encrypted' => 'boolean'];

    public static function get(string $key, mixed $default = null): mixed
    {
        // cache plain arrays only (Laravel 13 refuses to unserialize Eloquent objects from cache)
        $all = Cache::remember('settings.plain', 3600, fn () => static::query()->get(['key', 'value', 'is_encrypted'])
            ->mapWithKeys(fn ($r) => [$r->key => ['v' => $r->value, 'e' => (bool) $r->is_encrypted]])->all());
        $row = $all[$key] ?? null;
        if (! $row || $row['v'] === null) {
            return $default;
        }

        return $row['e'] ? Crypt::decryptString($row['v']) : $row['v'];
    }

    public static function put(string $key, mixed $value, string $group = 'general', bool $encrypted = false): void
    {
        $stored = ($encrypted && $value !== null && $value !== '') ? Crypt::encryptString((string) $value) : $value;
        static::updateOrCreate(['key' => $key], ['value' => $stored, 'group' => $group, 'is_encrypted' => $encrypted]);
        Cache::forget('settings.plain');
    }
}
