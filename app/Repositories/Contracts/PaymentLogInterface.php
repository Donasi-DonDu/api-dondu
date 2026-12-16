<?php

namespace App\Repositories\Contracts;

use App\Models\PaymentLog;

interface PaymentLogInterface
{
    public function create(array $data): PaymentLog;
}
