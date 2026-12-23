<?php

namespace App\Repositories\Eloquents;

use App\Repositories\Contracts\RegistrationTokenInterface;
use Illuminate\Support\Facades\DB;

class RegistrationTokenEloquent implements RegistrationTokenInterface
{
    public function findByToken(string $token): ?object
    {
        return DB::table('registration_tokens')
            ->where('token', hash('sha256', $token))
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->first();
    }

    public function findByEmail(string $email): ?object
    {
        return DB::table('registration_tokens')
            ->where('email', $email)
            ->whereNull('deleted_at')
            ->first();
    }

    public function store(string $email, string $token): void
    {
        DB::table('registration_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => hash('sha256', $token),
                'created_at' => now(),
                'deleted_at' => null,
            ]
        );
    }

    public function deleteByEmail(string $email): void
    {
        DB::table('registration_tokens')
            ->where('email', $email)
            ->update(['deleted_at' => now()]);
    }

    public function deleteByToken(string $token): void
    {
        DB::table('registration_tokens')
            ->where('token', hash('sha256', $token))
            ->update(['deleted_at' => now()]);
    }
}
