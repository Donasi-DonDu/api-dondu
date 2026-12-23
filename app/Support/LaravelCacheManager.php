<?php

namespace App\Support;

use App\Contracts\CacheManagerInterface;
use Closure;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;

class LaravelCacheManager implements CacheManagerInterface
{
    private const VERSION_TTL_SECONDS = 315360000;

    public function remember(string $key, int $ttlSeconds, Closure $callback): mixed
    {
        return Cache::remember($key, $ttlSeconds, $callback);
    }

    public function rememberVersioned(string $namespace, string $keySuffix, int $ttlSeconds, Closure $callback): mixed
    {
        $version = $this->currentVersion($namespace);

        return Cache::remember($this->versionedKey($namespace, $version, $keySuffix), $ttlSeconds, $callback);
    }

    public function forget(string $key): void
    {
        Cache::forget($key);
    }

    public function forgetVersioned(string $namespace, string $keySuffix): void
    {
        $version = $this->currentVersion($namespace);

        Cache::forget($this->versionedKey($namespace, $version, $keySuffix));
    }

    public function invalidateNamespace(string $namespace): void
    {
        $versionKey = $this->versionKey($namespace);

        Cache::add($versionKey, 1, self::VERSION_TTL_SECONDS);

        if (Cache::increment($versionKey) === false) {
            Cache::forever($versionKey, 2);
        }
    }

    public function lock(string $key, int $seconds = 0, ?string $owner = null): Lock
    {
        return Cache::lock($key, $seconds, $owner);
    }

    private function currentVersion(string $namespace): int
    {
        return (int) Cache::get($this->versionKey($namespace), 1);
    }

    private function versionedKey(string $namespace, int $version, string $keySuffix): string
    {
        return "{$namespace}:v{$version}:{$keySuffix}";
    }

    private function versionKey(string $namespace): string
    {
        return "cache_version:{$namespace}";
    }
}
