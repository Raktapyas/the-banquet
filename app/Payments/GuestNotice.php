<?php

namespace App\Payments;

final readonly class GuestNotice
{
    private function __construct(
        public string $key,
        public string $message,
    ) {}

    public static function success(string $message): self
    {
        return new self('status', $message);
    }

    public static function error(string $message): self
    {
        return new self('error', $message);
    }
}
