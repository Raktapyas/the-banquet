<?php

namespace Tests\Unit;

use App\Support\Qr\ReedSolomon;
use App\Support\QrCode;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class QrCodeTest extends TestCase
{
    #[Test]
    public function matrix_uses_expected_version_boundaries(): void
    {
        $cases = [
            1 => 21,
            14 => 21,
            15 => 25,
            26 => 25,
            27 => 29,
            62 => 33,
            63 => 37,
            122 => 45,
            152 => 49,
            180 => 53,
        ];

        foreach ($cases as $bytes => $expectedSize) {
            $matrix = QrCode::matrix(str_repeat('a', $bytes));

            $this->assertCount($expectedSize, $matrix, "Unexpected symbol size for {$bytes} bytes");
            $this->assertCount($expectedSize, $matrix[0], "Matrix must be square for {$bytes} bytes");
        }
    }

    #[Test]
    public function matrix_rejects_empty_text(): void
    {
        $this->expectException(InvalidArgumentException::class);

        QrCode::matrix('');
    }

    #[Test]
    public function matrix_rejects_text_over_180_bytes(): void
    {
        $this->expectException(InvalidArgumentException::class);

        QrCode::matrix(str_repeat('a', 181));
    }

    #[Test]
    public function matrix_has_finder_patterns_timing_and_format_bits(): void
    {
        $matrix = QrCode::matrix('https://thebanquet.test');
        $size = count($matrix);

        $this->assertSame(25, $size);

        $this->assertFinderPatterns($matrix);
        $this->assertTimingPatterns($matrix);

        $copyOne = $this->readFormatCopyOne($matrix);
        $copyTwo = $this->readFormatCopyTwo($matrix);

        $this->assertSame($copyOne, $copyTwo, 'Both format copies must match');
        $this->assertTrue($matrix[$size - 8][8], 'Always-dark module must be dark');

        $unmasked = $copyOne ^ 0x5412;
        $dataBits = $unmasked >> 10;

        $this->assertSame(0, ($dataBits >> 3) & 0b11, 'ECC level M format bits must be 00');

        $mask = $dataBits & 0b111;

        $this->assertGreaterThanOrEqual(0, $mask);
        $this->assertLessThanOrEqual(7, $mask);

        $remainder = $unmasked & 0x3FF;

        $this->assertSame($remainder, $this->formatBchRemainder($dataBits));
    }

    #[Test]
    public function matrix_draws_alignment_patterns_on_timing_lines_and_skips_finder_corners(): void
    {
        $cases = [
            2 => ['bytes' => 26, 'size' => 25, 'centers' => [6, 18]],
            3 => ['bytes' => 42, 'size' => 29, 'centers' => [6, 22]],
            7 => ['bytes' => 122, 'size' => 45, 'centers' => [6, 22, 38]],
            9 => ['bytes' => 180, 'size' => 53, 'centers' => [6, 26, 46]],
        ];

        foreach ($cases as $version => $case) {
            $matrix = QrCode::matrix(str_repeat('a', $case['bytes']));
            $this->assertCount($case['size'], $matrix);
            $this->assertFinderPatterns($matrix);

            $centers = $case['centers'];
            $last = count($centers) - 1;

            foreach ($centers as $rowIndex => $cy) {
                foreach ($centers as $columnIndex => $cx) {
                    if (($rowIndex === 0 && $columnIndex === 0)
                        || ($rowIndex === 0 && $columnIndex === $last)
                        || ($rowIndex === $last && $columnIndex === 0)) {
                        continue;
                    }

                    for ($dy = -2; $dy <= 2; $dy++) {
                        for ($dx = -2; $dx <= 2; $dx++) {
                            $expected = max(abs($dx), abs($dy)) !== 1;

                            $this->assertSame(
                                $expected,
                                $matrix[$cy + $dy][$cx + $dx],
                                "v{$version} alignment mismatch at (".($cx + $dx).','.($cy + $dy).')',
                            );
                        }
                    }
                }
            }
        }
    }

    #[Test]
    public function version_information_is_valid_for_versions_seven_to_nine(): void
    {
        $cases = [
            7 => ['bits' => 0x07C94, 'bytes' => 122],
            8 => ['bits' => 0x085BC, 'bytes' => 152],
            9 => ['bits' => 0x09A99, 'bytes' => 180],
        ];

        foreach ($cases as $version => $case) {
            $matrix = QrCode::matrix(str_repeat('a', $case['bytes']));
            $size = count($matrix);

            $this->assertSame(17 + 4 * $version, $size);

            for ($i = 0; $i < 18; $i++) {
                $bit = (($case['bits'] >> $i) & 1) === 1;
                $a = $size - 11 + $i % 3;
                $b = intdiv($i, 3);

                $this->assertSame($bit, $matrix[$b][$a], "v{$version} top-right version bit {$i}");
                $this->assertSame($bit, $matrix[$a][$b], "v{$version} bottom-left version bit {$i}");
            }
        }
    }

    #[Test]
    public function matrix_is_deterministic(): void
    {
        $text = 'https://thebanquet.test';

        $this->assertSame(QrCode::matrix($text), QrCode::matrix($text));
        $this->assertSame(QrCode::svg($text, 'Scan'), QrCode::svg($text, 'Scan'));
    }

    #[Test]
    public function svg_contains_quiet_zone_role_title_and_dark_path(): void
    {
        $label = 'Scan <&" test';

        $svg = QrCode::svg('https://thebanquet.test', $label);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertStringContainsString('xmlns="http://www.w3.org/2000/svg"', $svg);
        $this->assertStringContainsString('role="img"', $svg);
        $this->assertStringContainsString('viewBox="0 0 33 33"', $svg);
        $this->assertStringContainsString('class="block h-auto w-full"', $svg);
        $this->assertStringContainsString('shape-rendering="crispEdges"', $svg);
        $this->assertStringContainsString('<rect', $svg);
        $this->assertStringContainsString('fill="#ffffff"', $svg);
        $this->assertStringContainsString('<path', $svg);
        $this->assertStringContainsString('fill="#30140e"', $svg);
        $this->assertStringContainsString('aria-label="Scan &lt;&amp;&quot; test"', $svg);
        $this->assertStringContainsString('<title>Scan &lt;&amp;&quot; test</title>', $svg);
        $this->assertStringNotContainsString($label, $svg);
        $this->assertStringNotContainsString('<&"', $svg);
    }

    #[Test]
    public function svg_rejects_invalid_text(): void
    {
        $this->expectException(InvalidArgumentException::class);

        QrCode::svg(str_repeat('a', 181));
    }

    #[Test]
    public function reed_solomon_returns_codewords_with_valid_syndromes(): void
    {
        $vectors = [
            array_fill(0, 16, 0x10),
            [0x00, 0x11, 0x22, 0x33, 0x44, 0x55, 0x66, 0x77, 0x88, 0x99, 0xAA, 0xBB, 0xCC, 0xDD, 0xEE, 0xFF],
        ];

        foreach ($vectors as $data) {
            $ecc = ReedSolomon::encode($data, 10);

            $this->assertCount(10, $ecc);
            $this->assertNotSame(array_fill(0, 10, 0), $ecc);

            $codeword = array_merge($data, $ecc);

            for ($i = 0; $i < 10; $i++) {
                $this->assertSame(
                    0,
                    $this->evaluateSyndrome($codeword, $this->gfPower(2, $i)),
                    "Syndrome for root alpha^{$i} must be zero"
                );
            }
        }
    }

    /**
     * @param  list<list<bool>>  $matrix
     */
    private function assertFinderPatterns(array $matrix): void
    {
        $size = count($matrix);
        $centers = [[3, 3], [$size - 4, 3], [3, $size - 4]];

        foreach ($centers as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $x = $cx + $dx;
                    $y = $cy + $dy;

                    if ($x < 0 || $x >= $size || $y < 0 || $y >= $size) {
                        continue;
                    }

                    $distance = max(abs($dx), abs($dy));
                    $expected = in_array($distance, [0, 1, 3], true);

                    $this->assertSame($expected, $matrix[$y][$x], "Finder mismatch at ({$x},{$y}) around ({$cx},{$cy})");
                }
            }
        }
    }

    /**
     * @param  list<list<bool>>  $matrix
     */
    private function assertTimingPatterns(array $matrix): void
    {
        $size = count($matrix);

        for ($i = 8; $i <= $size - 9; $i++) {
            $expected = $i % 2 === 0;

            $this->assertSame($expected, $matrix[6][$i], "Horizontal timing mismatch at x={$i}");
            $this->assertSame($expected, $matrix[$i][6], "Vertical timing mismatch at y={$i}");
        }
    }

    /**
     * @param  list<list<bool>>  $matrix
     */
    private function readFormatCopyOne(array $matrix): int
    {
        $bits = 0;

        for ($i = 0; $i <= 5; $i++) {
            $bits |= (int) $matrix[$i][8] << $i;
        }

        $bits |= (int) $matrix[7][8] << 6;
        $bits |= (int) $matrix[8][8] << 7;
        $bits |= (int) $matrix[8][7] << 8;

        for ($i = 9; $i <= 14; $i++) {
            $bits |= (int) $matrix[8][14 - $i] << $i;
        }

        return $bits;
    }

    /**
     * @param  list<list<bool>>  $matrix
     */
    private function readFormatCopyTwo(array $matrix): int
    {
        $size = count($matrix);
        $bits = 0;

        for ($i = 0; $i <= 7; $i++) {
            $bits |= (int) $matrix[8][$size - 1 - $i] << $i;
        }

        for ($i = 8; $i <= 14; $i++) {
            $bits |= (int) $matrix[$size - 15 + $i][8] << $i;
        }

        return $bits;
    }

    private function formatBchRemainder(int $dataBits): int
    {
        $remainder = $dataBits;

        for ($i = 0; $i < 10; $i++) {
            $remainder <<= 1;

            if ($remainder & 0x400) {
                $remainder ^= 0x537;
            }
        }

        return $remainder & 0x3FF;
    }

    /**
     * @param  list<int>  $codeword
     */
    private function evaluateSyndrome(array $codeword, int $root): int
    {
        $accumulator = 0;

        foreach ($codeword as $byte) {
            $accumulator = $this->gfMultiply($accumulator, $root) ^ $byte;
        }

        return $accumulator;
    }

    private function gfPower(int $base, int $exponent): int
    {
        $result = 1;

        for ($i = 0; $i < $exponent; $i++) {
            $result = $this->gfMultiply($result, $base);
        }

        return $result;
    }

    private function gfMultiply(int $a, int $b): int
    {
        $result = 0;

        while ($b > 0) {
            if ($b & 1) {
                $result ^= $a;
            }

            $a <<= 1;

            if ($a & 0x100) {
                $a ^= 0x11D;
            }

            $b >>= 1;
        }

        return $result;
    }
}
