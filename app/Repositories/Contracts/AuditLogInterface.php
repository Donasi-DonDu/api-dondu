<?php

namespace App\Repositories\Contracts;

use App\Models\AuditLog;

interface AuditLogInterface
{
    public function create(array $data): AuditLog;
}
