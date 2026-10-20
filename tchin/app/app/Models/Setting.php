<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    /** Lecture (avec cache) + valeur par défaut. */
    public static function get(string $key, $default = null)
    {
        return Cache::rememberForever("setting:$key", function () use ($key, $default) {
            $row = static::query()->find($key);
            return $row ? $row->value : $default;
        });
    }

    /** Écriture + invalidation du cache. */
    public static function put(string $key, $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget("setting:$key");
    }

    /** Lecture d'un secret (déchiffré). */
    public static function getSecret(string $key, $default = null)
    {
        $v = static::get($key);
        if ($v === null || $v === '') {
            return $default;
        }
        try {
            return Crypt::decryptString($v);
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /** Écriture d'un secret (chiffré). */
    public static function putSecret(string $key, ?string $value): void
    {
        static::put($key, ($value === null || $value === '') ? null : Crypt::encryptString($value));
    }
}
