<?php

namespace App\Repositories\Eloquents;

use App\Models\Setting;
use App\Repositories\Contracts\SettingInterface;
use Illuminate\Support\Facades\Cache;

class SettingEloquent implements SettingInterface
{
    public function getAllAsMap(): array
    {
        return Setting::query()
            ->orderBy('key')
            ->pluck('value', 'key')
            ->all();
    }

    public function upsertMany(array $settings): void
    {
        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value !== null ? (string) $value : null]
            );
            Cache::forget("setting.{$key}");
        }
    }
}
