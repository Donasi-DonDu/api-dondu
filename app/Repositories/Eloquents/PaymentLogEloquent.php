<?php

namespace App\Repositories\Eloquents;

use App\Models\PaymentLog;
use App\Repositories\Contracts\PaymentLogInterface;

class PaymentLogEloquent implements PaymentLogInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): PaymentLog
    {
        return PaymentLog::create($data);
    }
}
