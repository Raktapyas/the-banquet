<?php

namespace App\Exceptions;

use DomainException;
use Throwable;

class SlotUnavailableException extends DomainException
{
    public function __construct(string $message = 'The selected slot is no longer available for this date. Please choose another date or time.', ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
