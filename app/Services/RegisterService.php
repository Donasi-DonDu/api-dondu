<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\Hash;

class RegisterService
{
    public function __construct(
        private readonly UserInterface $userRepo,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /**
     * Registrasi user baru secara langsung.
     */
    public function register(array $data): array
    {
        return $this->transactionManager->run(function () use ($data) {
            $email = strtolower(trim($data['email']));

            $user = $this->userRepo->create([
                'name' => $data['name'],
                'email' => $email,
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'role' => 'user',
                'email_verified_at' => null,
            ]);

            return [
                'user' => $user,
            ];
        });
    }
}
