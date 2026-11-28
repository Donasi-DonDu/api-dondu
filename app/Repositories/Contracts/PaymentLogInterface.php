<?php

namespace App\Repositories\Contracts;

use App\Models\PaymentLog;

interface PaymentLogInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): PaymentLog;
}
