<?php

namespace App\Contracts;

use App\Models\FundraiserApplication;
use App\Models\User;

interface FundraiserVerificationServiceInterface
{
    public function verifyKyc(User $user, array $data): FundraiserApplication;

    public function submit(User $user, array $data): FundraiserApplication;
}
