<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
    ];

    protected $hidden = [
        'created_at',
        'updated_at',
    ];

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * Get a setting value with automatic cache.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::remember("setting.{$key}", 3600, fn () => self::where('key', $key)->value('value') ?? $default);
    }

    /**
     * Set a setting value (flush cache).
     */
    public static function set(string $key, mixed $value): bool
    {
        return self::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * Remove a setting value (flush cache).
     */
    public static function forget(string $key): bool
    {
        Cache::forget("setting.{$key}");

        return (bool) self::where('key', $key)->delete();
    }
}
