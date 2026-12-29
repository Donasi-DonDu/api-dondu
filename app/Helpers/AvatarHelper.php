<?php

namespace App\Helpers;

use App\Contracts\FileStorageInterface;

class AvatarHelper
{
    public static function resolveUrl(?string $avatar): ?string
    {
        $avatar = $avatar !== null ? trim($avatar) : null;

        if ($avatar === null || $avatar === '') {
            return null;
        }

        if (preg_match('/^https?:\/\//i', $avatar) === 1) {
            return $avatar;
        }

        return app(FileStorageInterface::class)->url(ltrim($avatar, '/'), 'public');
    }
}
