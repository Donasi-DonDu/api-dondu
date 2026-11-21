<?php

namespace App\Contracts;

interface TransactionManagerInterface
{
    /**
     * Execute a closure within a database transaction.
     *
     * @param  callable(): mixed  $callback
     */
    public function run(callable $callback): mixed;
}
