<?php

namespace App\Contracts;

use Closure;

interface CacheManagerInterface
{
    public function remember(string $key, int $ttlSeconds, Closure $callback): mixed;

    public function rememberVersioned(string $namespace, string $keySuffix, int $ttlSeconds, Closure $callback): mixed;

    public function forget(string $key): void;

    public function forgetVersioned(string $namespace, string $keySuffix): void;

    public function invalidateNamespace(string $namespace): void;
}
