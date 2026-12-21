<?php

namespace App\Support\Qr;

use InvalidArgumentException;

final class ReedSolomon
{
    private const PRIMITIVE = 0x11D;

    private const FIELD_SIZE = 255;

    /** @var list<int>|null */
    private static ?array $exponents = null;

    /** @var list<int>|null */
    private static ?array $logarithms = null;

    /**
     * @param  list<int>  $data
     * @return list<int>
     */
    public static function encode(array $data, int $eccLength): array
    {
        if ($eccLength < 1) {
            throw new InvalidArgumentException('ECC length must be at least one codeword.');
        }

        self::buildTables();

        $data = array_values($data);
        $generator = self::generatorPolynomial($eccLength);
        $message = array_merge($data, array_fill(0, $eccLength, 0));

        foreach ($data as $position => $unused) {
            $coefficient = $message[$position];

            if ($coefficient === 0) {
                continue;
            }

            foreach ($generator as $offset => $factor) {
                $message[$position + $offset] ^= self::multiply($factor, $coefficient);
            }
        }

        return array_slice($message, count($data));
    }

    private static function buildTables(): void
    {
        if (self::$exponents !== null) {
            return;
        }

        $exponents = array_fill(0, self::FIELD_SIZE, 0);
        $logarithms = array_fill(0, 256, 0);
        $value = 1;

        for ($i = 0; $i < self::FIELD_SIZE; $i++) {
            $exponents[$i] = $value;
            $logarithms[$value] = $i;
            $value <<= 1;

            if ($value & 0x100) {
                $value ^= self::PRIMITIVE;
            }
        }

        self::$exponents = $exponents;
        self::$logarithms = $logarithms;
    }

    /**
     * @return list<int>
     */
    private static function generatorPolynomial(int $eccLength): array
    {
        $polynomial = [1];

        for ($i = 0; $i < $eccLength; $i++) {
            $next = array_fill(0, count($polynomial) + 1, 0);
            $root = self::$exponents[$i];

            foreach ($polynomial as $degree => $coefficient) {
                $next[$degree] ^= $coefficient;
                $next[$degree + 1] ^= self::multiply($coefficient, $root);
            }

            $polynomial = $next;
        }

        return $polynomial;
    }

    private static function multiply(int $a, int $b): int
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }

        return self::$exponents[(self::$logarithms[$a] + self::$logarithms[$b]) % self::FIELD_SIZE];
    }
}
