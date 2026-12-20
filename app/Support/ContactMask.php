<?php

namespace App\Support;

final class ContactMask
{
    public static function phone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === null || $digits === '') {
            return '—';
        }

        $length = strlen($digits);

        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        return substr($digits, 0, 2).str_repeat('*', $length - 4).substr($digits, -2);
    }

    public static function email(?string $email): ?string
    {
        $value = trim((string) $email);

        if ($value === '') {
            return null;
        }

        $parts = explode('@', $value, 2);

        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return '***';
        }

        return substr($parts[0], 0, 1).'***@'.$parts[1];
    }
}
