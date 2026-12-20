<?php

namespace App\Support;

use App\Models\Banquet;

final class ContactLinks
{
    public static function tel(?string $phone): ?string
    {
        $value = trim((string) $phone);

        if ($value === '') {
            return null;
        }

        $number = preg_replace('/[^0-9+]/', '', $value);

        if ($number === null || $number === '' || ! preg_match('/\d/', $number)) {
            return null;
        }

        return 'tel:'.$number;
    }

    public static function whatsapp(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === null || $digits === '') {
            return null;
        }

        return 'https://wa.me/'.$digits;
    }

    public static function viber(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === null || $digits === '') {
            return null;
        }

        return 'viber://chat?number=%2B'.$digits;
    }

    public static function mapEmbedForBanquet(Banquet $banquet): ?string
    {
        $mapUrl = trim((string) $banquet->map_url);

        if ($mapUrl !== '') {
            return $mapUrl;
        }

        if ($banquet->latitude !== null && $banquet->longitude !== null) {
            $coordinates = $banquet->latitude.','.$banquet->longitude;

            return 'https://www.google.com/maps?q='.rawurlencode($coordinates).'&z=15&output=embed';
        }

        return null;
    }

    public static function mapSearchForBanquet(Banquet $banquet): string
    {
        $parts = array_filter([
            $banquet->name,
            $banquet->area,
            $banquet->district?->label(),
            'Nepal',
        ]);

        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(implode(' ', $parts));
    }

    /**
     * @param  array<string, string|null>  $site
     */
    public static function siteMapEmbed(array $site): string
    {
        $embed = trim((string) ($site['map_embed_url'] ?? ''));

        if ($embed !== '') {
            return $embed;
        }

        $query = trim((string) ($site['address'] ?? ''));

        if ($query === '') {
            $query = 'Kathmandu Valley, Nepal';
        }

        return 'https://www.google.com/maps?q='.rawurlencode($query).'&z=13&output=embed';
    }
}
