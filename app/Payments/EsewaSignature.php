<?php

namespace App\Payments;

final class EsewaSignature
{
    /**
     * Sign the given fields, preserving their insertion order.
     */
    public static function sign(array $signedFields, string $secret): string
    {
        $message = implode(',', array_map(
            static fn (string $key, mixed $value): string => $key.'='.$value,
            array_keys($signedFields),
            array_values($signedFields)
        ));

        return base64_encode(hash_hmac('sha256', $message, $secret, true));
    }

    /**
     * Verify a signed payload. Malformed input is never valid.
     */
    public static function verify(array $payload, array $signedFieldNames, string $secret): bool
    {
        $signature = $payload['signature'] ?? null;

        if (! is_string($signature) || $signature === '' || $signedFieldNames === []) {
            return false;
        }

        $signedFields = [];

        foreach ($signedFieldNames as $name) {
            if (! is_string($name) || ! array_key_exists($name, $payload)) {
                return false;
            }

            $value = $payload[$name];

            if (! is_scalar($value) || is_bool($value)) {
                return false;
            }

            $signedFields[$name] = $value;
        }

        return hash_equals(self::sign($signedFields, $secret), $signature);
    }
}
