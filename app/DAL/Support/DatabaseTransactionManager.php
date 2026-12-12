<?php

namespace App\DAL\Support;

use App\DAL\Contracts\TransactionManagerInterface;
use Closure;
use Illuminate\Support\Facades\DB;

class DatabaseTransactionManager implements TransactionManagerInterface
{
    public function run(Closure $callback): mixed
    {
        return DB::transaction($callback);
    }
}
