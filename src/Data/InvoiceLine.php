<?php

namespace SloukaPetr\RidimTo\Data;

final readonly class InvoiceLine
{
    public function __construct(
        public string $name,
        public string $quantity,
        public int $unitPrice,
        public int $vatRate,
    ) {}

    /**
     * @return array{name: string, quantity: string, unit_price: int, vat_rate: int}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'quantity' => $this->quantity,
            'unit_price' => $this->unitPrice,
            'vat_rate' => $this->vatRate,
        ];
    }
}
