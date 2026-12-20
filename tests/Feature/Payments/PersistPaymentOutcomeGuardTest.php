<?php

namespace Tests\Feature\Payments;

use App\Actions\Payments\PersistPaymentOutcome;
use App\Enums\BookingStatus;
use App\Enums\PaymentOutcome;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use App\Payments\PaymentVerification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PersistPaymentOutcomeGuardTest extends TestCase
{
    use InteractsWithPaymentFixtures;
    use RefreshDatabase;

    private const NEEDS_REVIEW = 'We received your payment response, but it needs manual review. The venue will contact you; please do not pay again.';

    #[Test]
    public function failed_outcome_does_not_overwrite_a_needs_review_flagged_payment(): void
    {
        [$payment, $booking, $payloadBefore, $notesBefore] = $this->makeFlaggedPayment();

        $result = app(PersistPaymentOutcome::class)->handle(
            $payment,
            new PaymentVerification(PaymentOutcome::Failed, ['lookup' => ['status' => 'Expired']], null, 'provider_failed')
        );

        $this->assertSame(PaymentOutcome::NeedsReview, $result->outcome);
        $this->assertTrue($result->alreadyHandled);
        $this->assertFalse($result->confirmedBooking);
        $this->assertSame('error', $result->notice->key);
        $this->assertSame(self::NEEDS_REVIEW, $result->notice->message);
        $this->assertSame('amount_mismatch', $result->reason);

        $this->assertFlaggedPaymentUnchanged($payment, $booking, $payloadBefore, $notesBefore);
    }

    #[Test]
    public function succeeded_outcome_does_not_confirm_a_needs_review_flagged_payment(): void
    {
        [$payment, $booking, $payloadBefore, $notesBefore] = $this->makeFlaggedPayment();

        $result = app(PersistPaymentOutcome::class)->handle(
            $payment,
            new PaymentVerification(PaymentOutcome::Succeeded, ['lookup' => ['status' => 'Completed']], 'KHALTI-TXN-1', null)
        );

        $this->assertSame(PaymentOutcome::NeedsReview, $result->outcome);
        $this->assertTrue($result->alreadyHandled);
        $this->assertFalse($result->confirmedBooking);
        $this->assertSame('error', $result->notice->key);
        $this->assertSame(self::NEEDS_REVIEW, $result->notice->message);

        $this->assertFlaggedPaymentUnchanged($payment, $booking, $payloadBefore, $notesBefore);
    }

    /**
     * @return array{0: Payment, 1: Booking, 2: array<string, mixed>, 3: string}
     */
    private function makeFlaggedPayment(): array
    {
        $booking = $this->makePendingBooking();
        $payment = $this->makeAttempt($booking, PaymentProvider::Khalti, [
            'status' => PaymentStatus::Pending,
            'response_payload' => [
                'outcome' => 'needs_review',
                'reason' => 'amount_mismatch',
                'lookup' => ['status' => 'Completed', 'total_amount' => 1],
            ],
        ]);

        $marker = "[payment:{$payment->id}:review]";
        $booking->update(['notes' => $marker.' Provider reported completed but consistency check failed.']);

        $freshPayment = $payment->fresh();

        return [$payment, $booking, $freshPayment->response_payload, (string) $booking->fresh()->notes];
    }

    /**
     * @param  array<string, mixed>  $payloadBefore
     */
    private function assertFlaggedPaymentUnchanged(Payment $payment, Booking $booking, array $payloadBefore, string $notesBefore): void
    {
        $freshPayment = $payment->fresh();
        $marker = "[payment:{$payment->id}:review]";

        $this->assertSame(PaymentStatus::Pending, $freshPayment->status);
        $this->assertTrue($freshPayment->isFlaggedForReview());
        $this->assertSame($payloadBefore, $freshPayment->response_payload);
        $this->assertNull($freshPayment->paid_at);
        $this->assertNull($freshPayment->provider_transaction_id);

        $freshBooking = $booking->fresh();
        $this->assertSame(BookingStatus::PendingPayment, $freshBooking->status);
        $this->assertSame($notesBefore, $freshBooking->notes);
        $this->assertSame(1, substr_count((string) $freshBooking->notes, $marker));
        $this->assertStringNotContainsString("[payment:{$payment->id}:verified]", (string) $freshBooking->notes);
        $this->assertNull($freshBooking->confirmed_at);
    }
}
