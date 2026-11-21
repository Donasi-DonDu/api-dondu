<?php

namespace App\Repositories\Eloquents;

use App\Repositories\Contracts\ResetTokenInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ResetTokenEloquent implements ResetTokenInterface
{
    public function findByEmail(string $email): ?object
    {
        return DB::table('password_reset_tokens')->where('email', $email)->first();
    }

    public function store(string $email, string $token): void
    {
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );
    }

    public function deleteByEmail(string $email): void
    {
        DB::table('password_reset_tokens')->where('email', $email)->delete();
    }

    public function updateOrInsert(string $email, string $token): void
    {
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );
    }
}
