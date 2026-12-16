<?php

namespace SloukaPetr\RidimTo\Data;

final readonly class Connection
{
    public function __construct(
        public string $name,
        public string $companyNumber,
        public ?string $vatNumber,
        public bool $vatPayer,
        public int $vatRate,
        public string $street,
        public string $city,
        public string $postalCode,
        public string $country,
        public string $email,
        public ?string $phone,
        public ?string $registryEntry,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        $unit = is_array($payload['business_unit'] ?? null) ? $payload['business_unit'] : $payload;

        return new self(
            name: (string) ($unit['name'] ?? ''),
            companyNumber: (string) ($unit['company_number'] ?? ''),
            vatNumber: isset($unit['vat_number']) ? (string) $unit['vat_number'] : null,
            vatPayer: (bool) ($unit['vat_payer'] ?? false),
            vatRate: (int) ($unit['vat_rate'] ?? 0),
            street: (string) ($unit['street'] ?? ''),
            city: (string) ($unit['city'] ?? ''),
            postalCode: (string) ($unit['postal_code'] ?? ''),
            country: (string) ($unit['country'] ?? 'CZ'),
            email: (string) ($unit['email'] ?? ''),
            phone: isset($unit['phone']) ? (string) $unit['phone'] : null,
            registryEntry: isset($unit['registry_entry']) ? (string) $unit['registry_entry'] : null,
        );
    }
}
