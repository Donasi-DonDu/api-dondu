<?php

namespace App\Services;

use App\Helpers\ResetPasswordMessage;
use App\Models\PasswordOtp;
use App\Notifications\PasswordChangedNotification;
use App\Repositories\Contracts\PasswordOtpInterface;
use App\Repositories\Contracts\UserInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ResetPasswordService
{
    public function __construct(
        private readonly UserInterface $userRepo,
        private readonly PasswordOtpInterface $passwordOtpRepo,
    ) {}

    /**
     * @param  array{email: string, reset_token: string, password: string}  $data
     *
     * @throws ValidationException token reset tidak valid (422) atau password sama dengan yang lama (422)
     */
    public function reset(array $data): void
    {
        $email = $data['email'];

        $user = $this->userRepo->findByEmail($email);
        $record = $this->passwordOtpRepo->findByEmail($email);

        if (! $user || ! $record || ! $this->hasValidResetToken($record, $data['reset_token'])) {
            throw ValidationException::withMessages([
                'reset_token' => ResetPasswordMessage::SESSION_EXPIRED,
            ]);
        }

        if (Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => ResetPasswordMessage::PASSWORD_MUST_DIFFER,
            ]);
        }

        $this->userRepo->updatePassword($user, Hash::make($data['password']));
        $this->userRepo->revokeAllTokens($user);
        $this->userRepo->revokeAllSessions($user);
        $this->passwordOtpRepo->deleteByEmail($email);

        $user->notify(new PasswordChangedNotification);
    }

    private function hasValidResetToken(PasswordOtp $record, string $resetToken): bool
    {
        return $record->verified_at !== null
            && $record->reset_token !== null
            && $record->reset_token_expires_at?->isFuture() === true
            && Hash::check($resetToken, $record->reset_token);
    }
}
