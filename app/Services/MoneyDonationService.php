<?php

namespace App\Services;

use App\Contracts\CacheManagerInterface;
use App\Contracts\PaymentGatewayInterface;
use App\Contracts\TransactionManagerInterface;
use App\Enums\CampaignStatus;
use App\Enums\DonationType;
use App\Enums\MoneyDonationStatus;
use App\Models\User;
use App\Repositories\Contracts\CampaignInterface;
use App\Repositories\Contracts\MoneyDonationInterface;
use App\Repositories\Contracts\PaymentLogInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class MoneyDonationService
{
    public function __construct(
        private readonly MoneyDonationInterface $moneyDonationRepo,
        private readonly PaymentLogInterface $paymentLogRepo,
        private readonly CampaignInterface $campaignRepo,
        private readonly PaymentGatewayInterface $paymentGateway,
        private readonly TransactionManagerInterface $transactionManager,
        private readonly CacheManagerInterface $cacheManager,
    ) {}

    public function create(User $user, array $data): array
    {
        $campaign = $this->campaignRepo->findById((int) $data['campaign_id']);

        if (
            ! $campaign
            || $campaign->status !== CampaignStatus::ACTIVE
            || ($campaign->end_date !== null && $campaign->end_date->startOfDay()->isPast())
            || $campaign->donation_type !== DonationType::MONEY
        ) {
            throw ValidationException::withMessages([
                'campaign_id' => [trans('money_donation.campaign_not_eligible')],
            ]);
        }

        $amount = filter_var($data['amount'], FILTER_VALIDATE_INT);

        if ($amount === false) {
            throw ValidationException::withMessages([
                'amount' => trans('money_donation.amount_integer'),
            ]);
        }

        if ($amount < 10000) {
            throw ValidationException::withMessages([
                'amount' => trans('money_donation.amount_min', ['min' => number_format(10000, 0, ',', '.')]),
            ]);
        }

        // M-3: Wrap transaction_code generation + donation insert in transaction with retry on unique violation
        $maxAttempts = 5;
        $attempt = 0;

        do {
            $transactionCode = $this->generateUniqueTransactionCode();
            $gatewayData = $this->paymentGateway->createTransaction(
                $transactionCode,
                (float) $amount,
                $data['payment_method'],
                [
                    'card_token_id' => $data['card_token_id'] ?? null,
                    'callback_url' => $data['callback_url'] ?? null,
                    'customer' => [
                        'first_name' => $user->name,
                        'email' => $user->email,
                        'phone' => $data['customer_phone'] ?? $user->phone,
                    ],
                ]
            );

            try {
                $donation = $this->transactionManager->run(function () use ($user, $transactionCode, $amount, $gatewayData, $data, $campaign): array {
                    $donation = $this->moneyDonationRepo->create([
                        'user_id' => $user->id,
                        'campaign_id' => $campaign->id,
                        'transaction_code' => $transactionCode,
                        'amount' => $amount,
                        'donor_name' => $user->name,
                        'is_anonymous' => (bool) ($data['is_anonymous'] ?? false),
                        'message' => $data['message'] ?? null,
                        'payment_status' => MoneyDonationStatus::Pending->value,
                        'payment_code' => $gatewayData['payment_code'],
                        'payment_method' => $data['payment_method'],
                        'payment_url' => $gatewayData['payment_url'],
                        'expired_at' => $gatewayData['expired_at'],
                    ]);

                    return ['money_donation' => $donation];
                });

                return $donation;
            } catch (Throwable $e) {
                // M-3: Retry on unique violation SQLSTATE 23505 (duplicate transaction_code)
                if ($e->getCode() === '23505' || str_contains($e->getMessage(), 'unique') || method_exists($e, 'previous') && $e->previous?->getCode() === '23505') {
                    $attempt++;
                    if ($attempt >= $maxAttempts) {
                        throw $e;
                    }

                    continue;
                }

                throw $e;
            }
        } while ($attempt > 0 && $attempt < $maxAttempts);

        return ['money_donation' => $donation];
    }

    public function getHistory(int $userId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->moneyDonationRepo->getByUserId($userId, $perPage);
    }

    public function getFundraiserCampaignDonations(int $campaignId, int $fundraiserId, array $filters = [], int $perPage = 15): array
    {
        $campaign = $this->campaignRepo->findById($campaignId);

        if (! $campaign) {
            throw new NotFoundHttpException(trans('campaign.not_found'));
        }

        if ($campaign->user_id !== $fundraiserId) {
            throw new AccessDeniedHttpException(trans('campaign.unauthorized'));
        }

        return [
            'money_summary' => [
                'target_amount' => (float) $campaign->target_amount,
                'collected_amount' => (float) $campaign->collected_amount,
                'donor_count' => (int) ($campaign->donor_count ?? 0),
            ],
            'money_donations' => $this->moneyDonationRepo->getByCampaignIdPaginated($campaign->id, $filters, $perPage),
        ];
    }

    public function findDetail(int $id, User $user): array
    {
        $donation = $this->moneyDonationRepo->findByIdWithRelations($id);

        if (! $donation) {
            throw new NotFoundHttpException(trans('money_donation.not_found'));
        }

        $isOwner = $donation->user_id === $user->id;
        $isCampaignFundraiser = $donation->campaign?->user_id === $user->id;

        if (! $isOwner && ! $isCampaignFundraiser && ! $user->isAdmin()) {
            throw new AccessDeniedHttpException(trans('money_donation.unauthorized'));
        }

        return ['money_donation' => $donation];
    }

    public function handleWebhook(array $payload): array
    {
        $didTransitionToPaid = false;

        $result = $this->transactionManager->run(function () use ($payload, &$didTransitionToPaid): array {
            $donation = $this->moneyDonationRepo->findByTransactionCodeForUpdate((string) $payload['transaction_code']);

            if (! $donation) {
                throw new NotFoundHttpException(trans('money_donation.not_found'));
            }

            $grossAmountCents = (int) round((float) $payload['gross_amount'] * 100);
            $donationAmountCents = (int) round((float) $donation->amount * 100);

            if ($grossAmountCents !== $donationAmountCents) {
                throw ValidationException::withMessages([
                    'gross_amount' => [trans('money_donation.gross_amount_mismatch')],
                ]);
            }

            if ($this->paymentLogRepo->existsByDonationAndReference(
                $donation->id,
                (string) $payload['gateway_reference'],
                $payload['transaction_status']
            )) {
                return [
                    'payment_log_id' => $this->paymentLogRepo->findLatestByDonationIdAndReference(
                        $donation->id,
                        (string) $payload['gateway_reference'],
                        $payload['transaction_status']
                    )?->id,
                    'transaction_code' => $donation->transaction_code,
                    'updated_payment_status' => $donation->payment_status,
                ];
            }

            $paymentLog = $this->paymentLogRepo->create([
                'money_donation_id' => $donation->id,
                'external_reference' => $payload['gateway_reference'],
                'payment_channel' => $payload['payment_type'],
                'raw_payload' => $payload,
                'webhook_status' => $payload['transaction_status'],
                'received_at' => now(),
            ]);

            $webhookStatus = $payload['transaction_status'];

            // Idempotency: return early if donation already settled/failed/expired
            if ($donation->payment_status === MoneyDonationStatus::Paid->value
                && in_array($webhookStatus, ['settlement', 'capture'], true)
            ) {
                return [
                    'payment_log_id' => $paymentLog->id,
                    'transaction_code' => $donation->transaction_code,
                    'updated_payment_status' => $donation->payment_status,
                ];
            }

            if ($donation->payment_status !== MoneyDonationStatus::Pending->value) {
                return [
                    'payment_log_id' => $paymentLog->id,
                    'transaction_code' => $donation->transaction_code,
                    'updated_payment_status' => $donation->payment_status,
                ];
            }

            if (in_array($webhookStatus, ['settlement', 'capture'], true)) {
                $fraudStatus = $payload['fraud_status'] ?? '';

                if (empty($fraudStatus) || $fraudStatus === 'accept') {
                    $paidAt = isset($payload['settlement_time'])
                        ? Carbon::parse($payload['settlement_time'])
                        : now();

                    $donation = $this->moneyDonationRepo->update($donation, [
                        'payment_status' => MoneyDonationStatus::Paid->value,
                        'paid_at' => $paidAt,
                    ]);
                    $campaign = $this->moneyDonationRepo->lockCampaignForUpdate($donation->campaign_id);
                    if ($campaign) {
                        $this->moneyDonationRepo->incrementCampaignCollectedAndDonorCount($campaign, $donation->amount);
                    }
                    $didTransitionToPaid = true;
                }
            } elseif (
                in_array($webhookStatus, ['expire', 'expired'], true)
                && $donation->payment_status === MoneyDonationStatus::Pending->value
            ) {
                $donation = $this->moneyDonationRepo->update($donation, [
                    'payment_status' => MoneyDonationStatus::Expired->value,
                ]);
            } elseif (
                in_array($webhookStatus, ['cancel', 'deny', 'failed', 'failure'], true)
                && $donation->payment_status === MoneyDonationStatus::Pending->value
            ) {
                $donation = $this->moneyDonationRepo->update($donation, [
                    'payment_status' => MoneyDonationStatus::Failed->value,
                ]);
            }

            return [
                'payment_log_id' => $paymentLog->id,
                'transaction_code' => $donation->transaction_code,
                'updated_payment_status' => $donation->payment_status,
            ];
        });

        if ($didTransitionToPaid) {
            $this->cacheManager->invalidateNamespace(CampaignService::PUBLIC_CACHE_NAMESPACE);
            $this->cacheManager->forget(AdminDashboardService::CACHE_KEY);
        }

        return $result;
    }

    private function generateUniqueTransactionCode(): string
    {
        $date = now()->format('Ymd');

        do {
            $code = sprintf('DONDU-%s-%06d', $date, random_int(0, 999999));
        } while ($this->moneyDonationRepo->existsByTransactionCode($code));

        return $code;
    }
}
