<?php

namespace SloukaPetr\RidimTo\Data;

final readonly class InvoiceRequest
{
    /**
     * @param  list<InvoiceLine>  $lines
     */
    public function __construct(
        public string $externalId,
        public Customer $customer,
        public array $lines,
        public string $currency = 'CZK',
        public string $kind = 'invoice',
        public ?string $expiresOn = null,
        public ?string $returnUrl = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'external_id' => $this->externalId,
            'customer' => $this->customer->toArray(),
            'lines' => array_map(fn (InvoiceLine $line): array => $line->toArray(), $this->lines),
            'currency' => $this->currency,
            'kind' => $this->kind,
            'expires_on' => $this->expiresOn,
            'return_url' => $this->returnUrl,
        ];
    }
}
