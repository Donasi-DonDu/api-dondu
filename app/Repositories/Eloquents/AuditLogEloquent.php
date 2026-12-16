<?php

namespace App\Repositories\Eloquents;

use App\Models\AuditLog;
use App\Repositories\Contracts\AuditLogInterface;

class AuditLogEloquent implements AuditLogInterface
{
    public function create(array $data): AuditLog
    {
        return AuditLog::create($data);
    }
}
