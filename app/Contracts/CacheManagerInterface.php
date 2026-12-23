<?php

namespace App\Contracts;

use Closure;
use Illuminate\Contracts\Cache\Lock;

interface CacheManagerInterface
{
    public function remember(string $key, int $ttlSeconds, Closure $callback): mixed;

    public function rememberVersioned(string $namespace, string $keySuffix, int $ttlSeconds, Closure $callback): mixed;

    public function forget(string $key): void;

    public function forgetVersioned(string $namespace, string $keySuffix): void;

    public function invalidateNamespace(string $namespace): void;

    public function lock(string $key, int $seconds = 0, ?string $owner = null): Lock;
}
