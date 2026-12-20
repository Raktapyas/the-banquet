<?php

namespace Tests\Unit;

use App\Payments\EsewaSignature;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class EsewaSignatureTest extends TestCase
{
    #[Test]
    public function sign_matches_independently_computed_hmac(): void
    {
        // Arrange
        $signedFields = [
            'total_amount' => '290000.00',
            'transaction_uuid' => 'uuid-1',
            'product_code' => 'EPAYTEST',
        ];
        $message = 'total_amount=290000.00,transaction_uuid=uuid-1,product_code=EPAYTEST';
        $expected = base64_encode(hash_hmac('sha256', $message, 'secret', true));

        // Act
        $signature = EsewaSignature::sign($signedFields, 'secret');

        // Assert
        $this->assertSame($expected, $signature);
    }

    #[Test]
    public function sign_preserves_insertion_order(): void
    {
        $first = EsewaSignature::sign(['b' => '2', 'a' => '1'], 'secret');
        $second = EsewaSignature::sign(['a' => '1', 'b' => '2'], 'secret');

        $this->assertNotSame($first, $second);
        $this->assertSame(
            base64_encode(hash_hmac('sha256', 'b=2,a=1', 'secret', true)),
            $first
        );
    }

    #[Test]
    public function verify_accepts_valid_signed_payload(): void
    {
        // Arrange
        $payload = $this->validPayload();
        $signedFieldNames = explode(',', $payload['signed_field_names']);

        // Act
        $verified = EsewaSignature::verify($payload, $signedFieldNames, 'secret');

        // Assert
        $this->assertTrue($verified);
    }

    #[Test]
    public function verify_rejects_tampered_signed_field(): void
    {
        $payload = $this->validPayload();
        $payload['total_amount'] = '1.00';
        $signedFieldNames = explode(',', $payload['signed_field_names']);

        $this->assertFalse(EsewaSignature::verify($payload, $signedFieldNames, 'secret'));
    }

    #[Test]
    public function verify_rejects_missing_signed_field(): void
    {
        $payload = $this->validPayload();
        unset($payload['product_code']);
        $signedFieldNames = explode(',', $payload['signed_field_names']);

        $this->assertFalse(EsewaSignature::verify($payload, $signedFieldNames, 'secret'));
    }

    #[Test]
    public function verify_rejects_empty_or_missing_signature(): void
    {
        $payload = $this->validPayload();
        $signedFieldNames = explode(',', $payload['signed_field_names']);
        $emptySignature = array_merge($payload, ['signature' => '']);
        $missingSignature = $payload;
        unset($missingSignature['signature']);

        $this->assertFalse(EsewaSignature::verify($emptySignature, $signedFieldNames, 'secret'));
        $this->assertFalse(EsewaSignature::verify($missingSignature, $signedFieldNames, 'secret'));
    }

    #[Test]
    public function verify_rejects_non_scalar_signed_field(): void
    {
        $payload = $this->validPayload();
        $payload['status'] = ['COMPLETE'];
        $signedFieldNames = explode(',', $payload['signed_field_names']);

        $this->assertFalse(EsewaSignature::verify($payload, $signedFieldNames, 'secret'));
    }

    #[Test]
    public function verify_rejects_signature_signed_with_a_different_secret(): void
    {
        $payload = $this->validPayload();
        $signedFieldNames = explode(',', $payload['signed_field_names']);

        $this->assertFalse(EsewaSignature::verify($payload, $signedFieldNames, 'other-secret'));
    }

    private function validPayload(): array
    {
        $signedFieldNames = [
            'transaction_code',
            'status',
            'total_amount',
            'transaction_uuid',
            'product_code',
            'signed_field_names',
        ];

        $payload = [
            'transaction_code' => 'ABC123',
            'status' => 'COMPLETE',
            'total_amount' => '290000.00',
            'transaction_uuid' => 'uuid-1',
            'product_code' => 'EPAYTEST',
        ];
        $payload['signed_field_names'] = implode(',', $signedFieldNames);

        $message = implode(',', array_map(
            static fn (string $name): string => $name.'='.$payload[$name],
            $signedFieldNames
        ));
        $payload['signature'] = base64_encode(hash_hmac('sha256', $message, 'secret', true));

        return $payload;
    }
}
