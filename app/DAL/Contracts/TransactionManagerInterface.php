<?php

namespace App\DAL\Contracts;

use Closure;

interface TransactionManagerInterface
{
    /**
     * Execute the given callback inside an atomic database transaction.
     *
     * @template T
     * @param  Closure(): T  $callback
     * @return T
     */
    public function run(Closure $callback): mixed;
}
