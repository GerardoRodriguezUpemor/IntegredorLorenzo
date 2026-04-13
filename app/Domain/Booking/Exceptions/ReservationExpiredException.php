<?php

namespace App\Domain\Booking\Exceptions;

class ReservationExpiredException extends \RuntimeException
{
    public function __construct(string $message = 'La reservaciÃ³n ha expirado. El tiempo lÃ­mite de 5 minutos ha pasado.')
    {
        parent::__construct($message);
    }
}
