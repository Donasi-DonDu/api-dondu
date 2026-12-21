<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\Storage;

class SeedImageHelper
{
    /**
     * Ensure a realistic placeholder JPEG exists on the specified disk.
     */
    public static function ensureImage(
        string $path,
        string $title,
        string $subtitle = 'DonDu Platform',
        string $bgHex = '#1D4ED8',
        int $width = 1200,
        int $height = 675,
        string $disk = 'public',
    ): string {
        $storage = Storage::disk($disk);

        if ($storage->exists($path)) {
            return $path;
        }

        $directory = dirname($path);
        if ($directory !== '.' && ! $storage->exists($directory)) {
            $storage->makeDirectory($directory);
        }

        $fullPath = $storage->path($path);
        self::renderCardImage($fullPath, $title, $subtitle, $bgHex, $width, $height);

        return $path;
    }

    private static function renderCardImage(
        string $fullPath,
        string $title,
        string $subtitle,
        string $bgHex,
        int $width,
        int $height,
    ): void {
        $image = imagecreatetruecolor($width, $height);
        [$r, $g, $b] = self::hexToRgb($bgHex);

        // Subtle vertical gradient background
        for ($y = 0; $y < $height; $y++) {
            $factor = 1 - ($y / max($height, 1)) * 0.28;
            $color = imagecolorallocate(
                $image,
                max(0, min(255, (int) ($r * $factor))),
                max(0, min(255, (int) ($g * $factor))),
                max(0, min(255, (int) ($b * $factor))),
            );
            imageline($image, 0, $y, $width, $y, $color);
        }

        // Decorative translucent-like accent circles
        $accent = imagecolorallocatealpha($image, 255, 255, 255, 112);
        imagefilledellipse($image, (int) ($width * 0.85), (int) ($height * 0.2), (int) ($width * 0.35), (int) ($width * 0.35), $accent);
        imagefilledellipse($image, (int) ($width * 0.12), (int) ($height * 0.85), (int) ($width * 0.28), (int) ($width * 0.28), $accent);

        $white = imagecolorallocate($image, 255, 255, 255);
        $muted = imagecolorallocate($image, 226, 232, 240);

        $lines = self::wrapText($title, 34);
        $startY = (int) ($height * 0.42) - (count($lines) * 14);

        foreach ($lines as $index => $line) {
            imagestring($image, 5, (int) ($width * 0.08), $startY + ($index * 26), $line, $white);
        }

        imagestring($image, 4, (int) ($width * 0.08), $startY + (count($lines) * 26) + 18, $subtitle, $muted);

        imagejpeg($image, $fullPath, 88);
        imagedestroy($image);
    }

    /**
     * @return array{0: int, 1: int, 2: int}
     */
    private static function hexToRgb(string $hex): array
    {
        $clean = ltrim($hex, '#');

        if (strlen($clean) !== 6) {
            return [29, 78, 216];
        }

        return [
            (int) hexdec(substr($clean, 0, 2)),
            (int) hexdec(substr($clean, 2, 2)),
            (int) hexdec(substr($clean, 4, 2)),
        ];
    }

    /**
     * @return list<string>
     */
    private static function wrapText(string $text, int $maxChars): array
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;
            if (strlen($candidate) > $maxChars && $current !== '') {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }
}
