<?php

namespace App\Contracts;

use App\Models\FundraiserApplication;
use App\Models\User;

interface FundraiserVerificationServiceInterface
{
    /** @param array<string, mixed> $data */
    public function submitAutomated(User $user, array $data): FundraiserApplication;
}
