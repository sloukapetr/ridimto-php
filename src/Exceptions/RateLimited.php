<?php

namespace SloukaPetr\RidimTo\Exceptions;

final class RateLimited extends RidimToException
{
    public function __construct(string $message, public readonly ?int $retryAfter = null)
    {
        parent::__construct($message);
    }
}
