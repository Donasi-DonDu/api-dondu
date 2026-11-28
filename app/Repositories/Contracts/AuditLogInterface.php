<?php

namespace App\Repositories\Contracts;

use App\Models\AuditLog;

interface AuditLogInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): AuditLog;
}
