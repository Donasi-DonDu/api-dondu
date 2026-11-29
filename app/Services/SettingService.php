<?php

namespace App\Services;

use App\Contracts\TransactionManagerInterface;
use App\Models\Setting;
use App\Repositories\Contracts\SettingInterface;

class SettingService
{
    public function __construct(
        private readonly SettingInterface $settingRepo,
        private readonly AuditLogService $auditLogService,
        private readonly TransactionManagerInterface $transactionManager,
    ) {}

    /** @return array<string, string|null> */
    public function getAll(): array
    {
        return $this->settingRepo->getAllAsMap();
    }

    /**
     * @param  array<string, string|null>  $settings
     * @return array<string, string|null>
     */
    public function updateMany(array $settings, int $adminId): array
    {
        return $this->transactionManager->run(function () use ($settings, $adminId): array {
            $oldValues = $this->settingRepo->getAllAsMap();
            $this->settingRepo->upsertMany($settings);
            $newValues = $this->settingRepo->getAllAsMap();

            $this->auditLogService->record(
                $adminId,
                'update_settings',
                Setting::class,
                0,
                $oldValues,
                $settings
            );

            return $newValues;
        });
    }
}
