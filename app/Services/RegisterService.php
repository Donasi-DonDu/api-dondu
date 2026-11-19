<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class RegisterService
{
    public function __construct(private UserInterface $userRepo) {}

    public function register(array $data): User
    {
        $email = $data['email'];

        if ($this->userRepo->findByEmail($email)) {
            throw ValidationException::withMessages([
                'email' => trans('auth.email_already_used'),
            ]);
        }

        $data['password'] = Hash::make($data['password']);

        return $this->userRepo->create([
            ...$data,
            'role' => 'user',
        ]);
    }
}
