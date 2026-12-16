<?php

namespace App\Repositories\Contracts;

interface SettingInterface
{
    public function getAllAsMap(): array;

    public function upsertMany(array $settings): void;
}
