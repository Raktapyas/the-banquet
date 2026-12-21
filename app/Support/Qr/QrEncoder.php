<?php

namespace App\Support\Qr;

use InvalidArgumentException;

final class QrEncoder
{
    private const MAX_BYTES = 180;

    private const ECC_FORMAT_BITS_M = 0b00;

    private const FORMAT_MASK = 0x5412;

    private const FORMAT_GENERATOR = 0x537;

    private const VERSION_GENERATOR = 0x1F25;

    /** @var array<int, int> */
    private const CAPACITIES = [
        1 => 14,
        2 => 26,
        3 => 42,
        4 => 62,
        5 => 84,
        6 => 106,
        7 => 122,
        8 => 152,
        9 => 180,
    ];

    /** @var array<int, array{0: int, 1: list<array{0: int, 1: int}>}> */
    private const BLOCKS = [
        1 => [10, [[1, 16]]],
        2 => [16, [[1, 28]]],
        3 => [26, [[1, 44]]],
        4 => [18, [[2, 32]]],
        5 => [24, [[2, 43]]],
        6 => [16, [[4, 27]]],
        7 => [18, [[4, 31]]],
        8 => [22, [[2, 38], [2, 39]]],
        9 => [22, [[3, 36], [2, 37]]],
    ];

    /** @var array<int, list<int>> */
    private const ALIGNMENT_CENTERS = [
        1 => [],
        2 => [6, 18],
        3 => [6, 22],
        4 => [6, 26],
        5 => [6, 30],
        6 => [6, 34],
        7 => [6, 22, 38],
        8 => [6, 24, 42],
        9 => [6, 26, 46],
    ];

    private const FINDER_DARK_DISTANCES = [0, 1, 3];

    /**
     * @return list<list<bool>>
     */
    public static function encode(string $text): array
    {
        self::validateText($text);

        $length = strlen($text);
        $version = self::selectVersion($length);
        $size = 17 + 4 * $version;

        $matrix = array_fill(0, $size, array_fill(0, $size, false));
        $function = array_fill(0, $size, array_fill(0, $size, false));

        self::drawFunctionPatterns($matrix, $function, $version, $size);
        self::drawDataBits($matrix, $function, self::dataBitStream($text, $version), $size);

        return self::selectBestMask($matrix, $function, $size);
    }

    private static function validateText(string $text): void
    {
        $length = strlen($text);

        if ($length === 0) {
            throw new InvalidArgumentException('QR code text must not be empty.');
        }

        if ($length > self::MAX_BYTES) {
            throw new InvalidArgumentException('QR code text must not exceed 180 bytes.');
        }
    }

    private static function selectVersion(int $length): int
    {
        foreach (self::CAPACITIES as $version => $capacity) {
            if ($length <= $capacity) {
                return $version;
            }
        }

        throw new InvalidArgumentException('QR code text must not exceed 180 bytes.');
    }

    private static function dataCodewordCount(int $version): int
    {
        $total = 0;

        foreach (self::BLOCKS[$version][1] as [$count, $dataLength]) {
            $total += $count * $dataLength;
        }

        return $total;
    }

    /**
     * @return list<int>
     */
    private static function dataCodewords(string $text, int $version): array
    {
        $capacityBits = self::dataCodewordCount($version) * 8;
        $bits = [];

        self::appendBits($bits, 0b0100, 4);
        self::appendBits($bits, strlen($text), 8);

        for ($i = 0, $length = strlen($text); $i < $length; $i++) {
            self::appendBits($bits, ord($text[$i]), 8);
        }

        $terminator = min(4, $capacityBits - count($bits));
        self::appendBits($bits, 0, $terminator);

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $padBytes = [0xEC, 0x11];
        $padIndex = 0;

        while (count($bits) < $capacityBits) {
            self::appendBits($bits, $padBytes[$padIndex % 2], 8);
            $padIndex++;
        }

        $codewords = [];

        foreach (array_chunk($bits, 8) as $chunk) {
            $byte = 0;

            foreach ($chunk as $bit) {
                $byte = ($byte << 1) | $bit;
            }

            $codewords[] = $byte;
        }

        return $codewords;
    }

    /**
     * @param  list<int>  $bits
     */
    private static function appendBits(array &$bits, int $value, int $length): void
    {
        for ($i = $length - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    /**
     * @return list<int>
     */
    private static function dataBitStream(string $text, int $version): array
    {
        $codewords = self::dataCodewords($text, $version);
        [$eccLength, $groups] = self::BLOCKS[$version];

        $blocks = self::splitIntoBlocks($codewords, $groups);
        $eccBlocks = array_map(
            static fn (array $block): array => ReedSolomon::encode($block, $eccLength),
            $blocks,
        );

        $interleaved = array_merge(
            self::interleaveData($blocks),
            self::interleaveEcc($eccBlocks, $eccLength),
        );

        $bits = [];

        foreach ($interleaved as $byte) {
            self::appendBits($bits, $byte, 8);
        }

        return $bits;
    }

    /**
     * @param  list<int>  $codewords
     * @param  list<array{0: int, 1: int}>  $groups
     * @return list<list<int>>
     */
    private static function splitIntoBlocks(array $codewords, array $groups): array
    {
        $blocks = [];
        $offset = 0;

        foreach ($groups as [$count, $length]) {
            for ($i = 0; $i < $count; $i++) {
                $blocks[] = array_slice($codewords, $offset, $length);
                $offset += $length;
            }
        }

        return $blocks;
    }

    /**
     * @param  list<list<int>>  $blocks
     * @return list<int>
     */
    private static function interleaveData(array $blocks): array
    {
        $longest = max(array_map('count', $blocks));
        $result = [];

        for ($index = 0; $index < $longest; $index++) {
            foreach ($blocks as $block) {
                if (isset($block[$index])) {
                    $result[] = $block[$index];
                }
            }
        }

        return $result;
    }

    /**
     * @param  list<list<int>>  $eccBlocks
     * @return list<int>
     */
    private static function interleaveEcc(array $eccBlocks, int $eccLength): array
    {
        $result = [];

        for ($index = 0; $index < $eccLength; $index++) {
            foreach ($eccBlocks as $block) {
                $result[] = $block[$index];
            }
        }

        return $result;
    }

    /**
     * @param  list<list<bool>>  $matrix
     * @param  list<list<bool>>  $function
     */
    private static function drawFunctionPatterns(array &$matrix, array &$function, int $version, int $size): void
    {
        self::drawFinder($matrix, $function, 3, 3, $size);
        self::drawFinder($matrix, $function, $size - 4, 3, $size);
        self::drawFinder($matrix, $function, 3, $size - 4, $size);

        self::drawTiming($matrix, $function, $size);
        self::drawAlignment($matrix, $function, $version);
        self::reserveFormatAreas($function, $size);
        self::drawVersionInfo($matrix, $function, $version, $size);
    }

    /**
     * @param  list<list<bool>>  $matrix
     * @param  list<list<bool>>  $function
     */
    private static function drawFinder(array &$matrix, array &$function, int $centerX, int $centerY, int $size): void
    {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $x = $centerX + $dx;
                $y = $centerY + $dy;

                if ($x < 0 || $x >= $size || $y < 0 || $y >= $size) {
                    continue;
                }

                $distance = max(abs($dx), abs($dy));
                $matrix[$y][$x] = in_array($distance, self::FINDER_DARK_DISTANCES, true);
                $function[$y][$x] = true;
            }
        }
    }

    /**
     * @param  list<list<bool>>  $matrix
     * @param  list<list<bool>>  $function
     */
    private static function drawTiming(array &$matrix, array &$function, int $size): void
    {
        for ($i = 0; $i < $size; $i++) {
            if (! $function[6][$i]) {
                $matrix[6][$i] = $i % 2 === 0;
                $function[6][$i] = true;
            }

            if (! $function[$i][6]) {
                $matrix[$i][6] = $i % 2 === 0;
                $function[$i][6] = true;
            }
        }
    }

    /**
     * @param  list<list<bool>>  $matrix
     * @param  list<list<bool>>  $function
     */
    private static function drawAlignment(array &$matrix, array &$function, int $version): void
    {
        $centers = self::ALIGNMENT_CENTERS[$version];
        $last = count($centers) - 1;

        foreach ($centers as $rowIndex => $centerY) {
            foreach ($centers as $columnIndex => $centerX) {
                if (($rowIndex === 0 && $columnIndex === 0)
                    || ($rowIndex === 0 && $columnIndex === $last)
                    || ($rowIndex === $last && $columnIndex === 0)) {
                    continue;
                }

                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $matrix[$centerY + $dy][$centerX + $dx] = max(abs($dx), abs($dy)) !== 1;
                        $function[$centerY + $dy][$centerX + $dx] = true;
                    }
                }
            }
        }
    }

    /**
     * @param  list<list<bool>>  $function
     */
    private static function reserveFormatAreas(array &$function, int $size): void
    {
        for ($i = 0; $i <= 5; $i++) {
            $function[$i][8] = true;
        }

        for ($i = 0; $i <= 8; $i++) {
            $function[8][$i] = true;
        }

        for ($i = 0; $i <= 7; $i++) {
            $function[8][$size - 1 - $i] = true;
        }

        for ($i = 8; $i <= 14; $i++) {
            $function[$size - 15 + $i][8] = true;
        }

        $function[$size - 8][8] = true;
    }

    /**
     * @param  list<list<bool>>  $matrix
     * @param  list<list<bool>>  $function
     */
    private static function drawVersionInfo(array &$matrix, array &$function, int $version, int $size): void
    {
        if ($version < 7) {
            return;
        }

        $remainder = $version;

        for ($i = 0; $i < 12; $i++) {
            $remainder <<= 1;

            if ($remainder & 0x1000) {
                $remainder ^= self::VERSION_GENERATOR;
            }
        }

        $bits = ($version << 12) | ($remainder & 0xFFF);

        for ($i = 0; $i < 18; $i++) {
            $bit = (($bits >> $i) & 1) === 1;
            $row = intdiv($i, 3);
            $column = $size - 11 + $i % 3;

            $matrix[$row][$column] = $bit;
            $function[$row][$column] = true;
            $matrix[$column][$row] = $bit;
            $function[$column][$row] = true;
        }
    }

    /**
     * @param  list<list<bool>>  $matrix
     * @param  list<list<bool>>  $function
     * @param  list<int>  $bits
     */
    private static function drawDataBits(array &$matrix, array $function, array $bits, int $size): void
    {
        $bitIndex = 0;
        $upward = true;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }

            for ($step = 0; $step < $size; $step++) {
                $y = $upward ? $size - 1 - $step : $step;

                for ($offset = 0; $offset < 2; $offset++) {
                    $x = $right - $offset;

                    if ($function[$y][$x]) {
                        continue;
                    }

                    $matrix[$y][$x] = ($bits[$bitIndex] ?? 0) === 1;
                    $bitIndex++;
                }
            }

            $upward = ! $upward;
        }
    }

    /**
     * @param  list<list<bool>>  $matrix
     * @param  list<list<bool>>  $function
     * @return list<list<bool>>
     */
    private static function selectBestMask(array $matrix, array $function, int $size): array
    {
        $best = null;
        $bestPenalty = PHP_INT_MAX;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = $matrix;
            self::applyMask($candidate, $function, $size, $mask);
            self::drawFormatBits($candidate, $size, $mask);

            $penalty = self::penalty($candidate, $size);

            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $best = $candidate;
            }
        }

        return $best;
    }

    /**
     * @param  list<list<bool>>  $matrix
     * @param  list<list<bool>>  $function
     */
    private static function applyMask(array &$matrix, array $function, int $size, int $mask): void
    {
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if (! $function[$y][$x] && self::maskCondition($mask, $x, $y)) {
                    $matrix[$y][$x] = ! $matrix[$y][$x];
                }
            }
        }
    }

    private static function maskCondition(int $mask, int $x, int $y): bool
    {
        return match ($mask) {
            0 => ($x + $y) % 2 === 0,
            1 => $y % 2 === 0,
            2 => $x % 3 === 0,
            3 => ($x + $y) % 3 === 0,
            4 => (intdiv($y, 2) + intdiv($x, 3)) % 2 === 0,
            5 => ((($x * $y) % 2) + (($x * $y) % 3)) === 0,
            6 => (((($x * $y) % 2) + (($x * $y) % 3)) % 2) === 0,
            7 => (((($x + $y) % 2) + (($x * $y) % 3)) % 2) === 0,
        };
    }

    /**
     * @param  list<list<bool>>  $matrix
     */
    private static function drawFormatBits(array &$matrix, int $size, int $mask): void
    {
        $bits = self::formatBits($mask);

        for ($i = 0; $i <= 5; $i++) {
            $matrix[$i][8] = (($bits >> $i) & 1) === 1;
        }

        $matrix[7][8] = (($bits >> 6) & 1) === 1;
        $matrix[8][8] = (($bits >> 7) & 1) === 1;
        $matrix[8][7] = (($bits >> 8) & 1) === 1;

        for ($i = 9; $i <= 14; $i++) {
            $matrix[8][14 - $i] = (($bits >> $i) & 1) === 1;
        }

        for ($i = 0; $i <= 7; $i++) {
            $matrix[8][$size - 1 - $i] = (($bits >> $i) & 1) === 1;
        }

        for ($i = 8; $i <= 14; $i++) {
            $matrix[$size - 15 + $i][8] = (($bits >> $i) & 1) === 1;
        }

        $matrix[$size - 8][8] = true;
    }

    private static function formatBits(int $mask): int
    {
        $data = (self::ECC_FORMAT_BITS_M << 3) | $mask;
        $remainder = $data;

        for ($i = 0; $i < 10; $i++) {
            $remainder <<= 1;

            if ($remainder & 0x400) {
                $remainder ^= self::FORMAT_GENERATOR;
            }
        }

        return (($data << 10) | ($remainder & 0x3FF)) ^ self::FORMAT_MASK;
    }

    /**
     * @param  list<list<bool>>  $matrix
     */
    private static function penalty(array $matrix, int $size): int
    {
        $penalty = self::runPenalty($matrix, $size);
        $penalty += self::blockPenalty($matrix, $size);
        $penalty += self::finderLikePenalty($matrix, $size);
        $penalty += self::balancePenalty($matrix, $size);

        return $penalty;
    }

    /**
     * @param  list<list<bool>>  $matrix
     */
    private static function runPenalty(array $matrix, int $size): int
    {
        $penalty = 0;

        for ($i = 0; $i < $size; $i++) {
            $penalty += self::lineRunPenalty($matrix[$i]);

            $column = [];

            for ($j = 0; $j < $size; $j++) {
                $column[] = $matrix[$j][$i];
            }

            $penalty += self::lineRunPenalty($column);
        }

        return $penalty;
    }

    /**
     * @param  list<bool>  $line
     */
    private static function lineRunPenalty(array $line): int
    {
        $penalty = 0;
        $run = 1;
        $length = count($line);

        for ($i = 1; $i <= $length; $i++) {
            if ($i < $length && $line[$i] === $line[$i - 1]) {
                $run++;

                continue;
            }

            if ($run >= 5) {
                $penalty += 3 + ($run - 5);
            }

            $run = 1;
        }

        return $penalty;
    }

    /**
     * @param  list<list<bool>>  $matrix
     */
    private static function blockPenalty(array $matrix, int $size): int
    {
        $penalty = 0;

        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $value = $matrix[$y][$x];

                if ($matrix[$y][$x + 1] === $value
                    && $matrix[$y + 1][$x] === $value
                    && $matrix[$y + 1][$x + 1] === $value) {
                    $penalty += 3;
                }
            }
        }

        return $penalty;
    }

    /**
     * @param  list<list<bool>>  $matrix
     */
    private static function finderLikePenalty(array $matrix, int $size): int
    {
        $penalty = 0;

        for ($i = 0; $i < $size; $i++) {
            $penalty += self::lineFinderLikePenalty(self::boolRowToString($matrix[$i]));

            $column = [];

            for ($j = 0; $j < $size; $j++) {
                $column[] = $matrix[$j][$i];
            }

            $penalty += self::lineFinderLikePenalty(self::boolRowToString($column));
        }

        return $penalty;
    }

    /**
     * @param  list<bool>  $line
     */
    private static function boolRowToString(array $line): string
    {
        $result = '';

        foreach ($line as $cell) {
            $result .= $cell ? '1' : '0';
        }

        return $result;
    }

    private static function lineFinderLikePenalty(string $line): int
    {
        $penalty = 0;
        $length = strlen($line);

        for ($i = 0; $i <= $length - 11; $i++) {
            $segment = substr($line, $i, 11);

            if ($segment === '10111010000' || $segment === '00001011101') {
                $penalty += 40;
            }
        }

        return $penalty;
    }

    /**
     * @param  list<list<bool>>  $matrix
     */
    private static function balancePenalty(array $matrix, int $size): int
    {
        $dark = 0;

        foreach ($matrix as $row) {
            foreach ($row as $cell) {
                if ($cell) {
                    $dark++;
                }
            }
        }

        $total = $size * $size;
        $steps = intdiv(abs($dark * 100 - $total * 50), $total * 5);

        return $steps * 10;
    }
}
