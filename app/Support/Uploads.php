<?php

namespace App\Support;

/**
 * Upload size limits for dashboard fields. A field never promises more than the server accepts:
 * PHP's upload_max_filesize / post_max_size and Livewire's temporary upload rule (config/livewire.php).
 * Above that the upload fails with no clear reason; capped, the dashboard says "maximum is N MB" before sending.
 */
class Uploads
{
    /** The field limit in KB, lowered to what the server takes. */
    public static function kb(int $kb): int
    {
        return max(1, min($kb, self::serverKb()));
    }

    public static function serverKb(): int
    {
        $limits = [self::iniKb('upload_max_filesize'), self::iniKb('post_max_size')];
        foreach ((array) config('livewire.temporary_file_upload.rules') as $rule) {
            if (is_string($rule) && preg_match('/^max:(\d+)$/', $rule, $m)) {
                $limits[] = (int) $m[1];
            }
        }

        return min(array_filter($limits) ?: [PHP_INT_MAX]);
    }

    private static function iniKb(string $key): int
    {
        $value = trim((string) ini_get($key));
        if ($value === '' || $value === '0' || $value === '-1') {
            return 0;
        }
        $number = (float) $value;

        return (int) match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 * 1024,
            'm' => $number * 1024,
            'k' => $number,
            default => $number / 1024,
        };
    }
}
