<?php

namespace SloukaPetr\RidimTo\Exceptions;

final class ValidationFailed extends RidimToException
{
    /**
     * @param  array<string, mixed>  $errors
     */
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
