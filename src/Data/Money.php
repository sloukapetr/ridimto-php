<?php

namespace SloukaPetr\RidimTo\Data;

final readonly class Money
{
    public function __construct(
        public int $amount,
        public string $currency,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self((int) ($payload['amount'] ?? 0), (string) ($payload['currency'] ?? 'CZK'));
    }
}
