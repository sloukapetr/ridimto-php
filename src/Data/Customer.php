<?php

namespace SloukaPetr\RidimTo\Data;

final readonly class Customer
{
    public function __construct(
        public string $name,
        public ?string $email = null,
        public ?string $companyNumber = null,
        public ?string $street = null,
        public ?string $city = null,
        public ?string $postalCode = null,
        public string $country = 'CZ',
        public ?string $vatNumber = null,
    ) {}

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'email' => $this->email,
            'company_number' => $this->companyNumber,
            'street' => $this->street,
            'city' => $this->city,
            'postal_code' => $this->postalCode,
            'country' => $this->country,
            'vat_number' => $this->vatNumber,
        ];
    }
}
