<?php

namespace App\Payments;

final readonly class PaymentStart
{
    /**
     * @param  array<string, mixed>  $formFields
     * @param  array<string, mixed>  $requestPayload
     * @param  array<string, mixed>  $responsePayload
     */
    public function __construct(
        public ?string $redirectUrl = null,
        public ?string $formAction = null,
        public array $formFields = [],
        public ?string $pidx = null,
        public array $requestPayload = [],
        public array $responsePayload = [],
        public ?string $failureReason = null,
    ) {}

    /**
     * @param  array<string, mixed>  $fields
     */
    public static function form(string $action, array $fields): self
    {
        return new self(
            formAction: $action,
            formFields: $fields,
            requestPayload: $fields,
        );
    }

    /**
     * @param  array<string, mixed>  $responsePayload
     * @param  array<string, mixed>  $requestPayload
     */
    public static function redirect(string $url, string $pidx, array $responsePayload, array $requestPayload): self
    {
        return new self(
            redirectUrl: $url,
            pidx: $pidx,
            requestPayload: $requestPayload,
            responsePayload: $responsePayload,
        );
    }

    /**
     * @param  array<string, mixed>  $responsePayload
     * @param  array<string, mixed>  $requestPayload
     */
    public static function failed(string $reason, array $responsePayload = [], array $requestPayload = []): self
    {
        return new self(
            requestPayload: $requestPayload,
            responsePayload: $responsePayload,
            failureReason: $reason,
        );
    }

    public function isFailed(): bool
    {
        return $this->failureReason !== null;
    }

    public function isRedirect(): bool
    {
        return $this->redirectUrl !== null;
    }

    public function isForm(): bool
    {
        return $this->formAction !== null;
    }
}
