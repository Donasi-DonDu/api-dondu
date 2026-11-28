<?php

namespace App\Repositories\Contracts;

interface SettingInterface
{
    /** @return array<string, string|null> */
    public function getAllAsMap(): array;

    /** @param array<string, string|null> $settings */
    public function upsertMany(array $settings): void;
}
