<?php

namespace App\Support;

use App\Support\Qr\QrEncoder;

final class QrCode
{
    private const QUIET_ZONE = 4;

    private const LIGHT_COLOR = '#ffffff';

    private const DARK_COLOR = '#30140e';

    /**
     * @return list<list<bool>>
     */
    public static function matrix(string $text): array
    {
        return QrEncoder::encode($text);
    }

    public static function svg(string $text, string $label = 'QR code'): string
    {
        $matrix = self::matrix($text);
        $size = count($matrix);
        $dimension = $size + self::QUIET_ZONE * 2;
        $escapedLabel = htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE | ENT_XML1, 'UTF-8');

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" class="block h-auto w-full" role="img" aria-label="%2$s" shape-rendering="crispEdges"><title>%2$s</title><rect width="%1$d" height="%1$d" fill="%3$s"/><path d="%4$s" fill="%5$s"/></svg>',
            $dimension,
            $escapedLabel,
            self::LIGHT_COLOR,
            self::pathData($matrix),
            self::DARK_COLOR,
        );
    }

    /**
     * @param  list<list<bool>>  $matrix
     */
    private static function pathData(array $matrix): string
    {
        $path = '';

        foreach ($matrix as $y => $row) {
            $x = 0;
            $width = count($row);

            while ($x < $width) {
                if (! $row[$x]) {
                    $x++;

                    continue;
                }

                $start = $x;

                while ($x < $width && $row[$x]) {
                    $x++;
                }

                $run = $x - $start;
                $path .= 'M'.($start + self::QUIET_ZONE).','.($y + self::QUIET_ZONE).'h'.$run.'v1h-'.$run.'z';
            }
        }

        return $path;
    }
}
