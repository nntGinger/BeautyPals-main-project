<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Storage;

final class MediaUrl
{
    /** @var array<string, string|null> */
    private static array $cache = [];

    public static function product(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        if (array_key_exists($path, self::$cache)) {
            return self::$cache[$path];
        }

        $url = Storage::disk('public')->exists($path)
            ? '/storage/'.ltrim($path, '/')
            : null;

        return self::$cache[$path] = $url;
    }

    public static function reset(): void
    {
        self::$cache = [];
    }
}
