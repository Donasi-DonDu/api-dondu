<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Notifications\PasswordChangedNotification;
use App\Repositories\Contracts\OtpInterface;
use App\Repositories\Contracts\ResetTokenInterface;
use App\Repositories\Contracts\UserInterface;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ResetPasswordService
{
    private const OTP_PURPOSE = 'password_reset';

    public function __construct(
        private readonly UserInterface $userRepo,
        private readonly OtpInterface $otpRepo,
        private readonly ResetTokenInterface $resetTokenRepo,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /**
     * @param  array{email: string, reset_token: string, password: string}  $data
     *
     * @throws ValidationException token reset tidak valid (422) atau password sama dengan yang lama (422)
     */
    public function reset(array $data): void
    {
        $this->transactionManager->run(function () use ($data) {
            $email = $data['email'];

            $user = $this->userRepo->findByEmail($email);
            $record = $this->otpRepo->findByEmail($email, self::OTP_PURPOSE);
            $resetTokenRecord = $this->resetTokenRepo->findByEmail($email);

            if (! $user || ! $record || ! $resetTokenRecord || ! $this->hasValidResetToken($resetTokenRecord, $data['reset_token'])) {
                throw ValidationException::withMessages([
                    'reset_token' => trans('auth.reset_session_expired'),
                ]);
            }

            if (Hash::check($data['password'], $user->password)) {
                throw ValidationException::withMessages([
                    'password' => trans('auth.password_must_differ'),
                ]);
            }

            $this->userRepo->updatePassword($user, Hash::make($data['password']));
            $this->userRepo->revokeAllTokens($user);
            $this->userRepo->revokeAllSessions($user);
            $this->otpRepo->deleteByEmail($email, self::OTP_PURPOSE);
            $this->resetTokenRepo->deleteByEmail($email);

            $user->notify(new PasswordChangedNotification);
        });
    }

    /**
     * @param  object  $resetTokenRecord
     */
    private function hasValidResetToken($resetTokenRecord, string $resetToken): bool
    {
        return $resetTokenRecord !== null
            && $resetTokenRecord->token !== null
            && Carbon::parse($resetTokenRecord->created_at)->addMinutes(config('auth.passwords.users.expire', 60))->isFuture()
            && Hash::check($resetToken, $resetTokenRecord->token);
    }
}
