<?php

namespace App\Support;

use App\Contracts\CacheManagerInterface;
use Closure;
use Illuminate\Support\Facades\Cache;

class LaravelCacheManager implements CacheManagerInterface
{
    public function remember(string $key, int $ttlSeconds, Closure $callback): mixed
    {
        return Cache::remember($key, $ttlSeconds, $callback);
    }

    public function rememberVersioned(string $namespace, string $keySuffix, int $ttlSeconds, Closure $callback): mixed
    {
        $version = (int) Cache::get($this->versionKey($namespace), 1);

        return Cache::remember("{$namespace}:v{$version}:{$keySuffix}", $ttlSeconds, $callback);
    }

    public function forget(string $key): void
    {
        Cache::forget($key);
    }

    public function invalidateNamespace(string $namespace): void
    {
        $versionKey = $this->versionKey($namespace);
        $nextVersion = ((int) Cache::get($versionKey, 1)) + 1;

        Cache::forever($versionKey, $nextVersion);
    }

    private function versionKey(string $namespace): string
    {
        return "cache_version:{$namespace}";
    }
}
