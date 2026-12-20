<?php

namespace App\Payments\Contracts;

use App\Enums\PaymentProvider;
use App\Models\Payment;
use App\Payments\PaymentStart;
use App\Payments\PaymentVerification;

interface PaymentGateway
{
    /**
     * The payment provider this gateway talks to.
     */
    public function provider(): PaymentProvider;

    /**
     * Whether the gateway has the credentials it needs to sign and verify payment data.
     */
    public function isConfigured(): bool;

    /**
     * Build the provider-specific start payload for a stored payment attempt.
     */
    public function start(Payment $payment): PaymentStart;

    /**
     * Verify a provider callback for a stored payment attempt without trusting client data.
     *
     * @param  array<string, mixed>  $callback
     */
    public function verify(Payment $payment, array $callback): PaymentVerification;

    /**
     * Re-check a stored payment attempt directly with the provider.
     */
    public function reconcile(Payment $payment): PaymentVerification;
}
