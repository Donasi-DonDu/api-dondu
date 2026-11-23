<?php

namespace App\Repositories\Eloquents;

use App\Repositories\Contracts\RegistrationTokenInterface;
use Illuminate\Support\Facades\DB;

class RegistrationTokenEloquent implements RegistrationTokenInterface
{
    public function findByToken(string $token): ?object
    {
        return DB::table('registration_tokens')->where('token', $token)->first();
    }

    public function findByEmail(string $email): ?object
    {
        return DB::table('registration_tokens')->where('email', $email)->first();
    }

    public function store(string $email, string $token): void
    {
        DB::table('registration_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => $token,
                'created_at' => now(),
            ]
        );
    }

    public function deleteByEmail(string $email): void
    {
        DB::table('registration_tokens')->where('email', $email)->delete();
    }

    public function deleteByToken(string $token): void
    {
        DB::table('registration_tokens')->where('token', $token)->delete();
    }
}
