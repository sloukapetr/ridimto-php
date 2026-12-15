<?php

namespace SloukaPetr\RidimTo;

final readonly class Credentials
{
    public function __construct(
        public string $baseUrl,
        public string $token,
    ) {}

    public function __debugInfo(): array
    {
        return ['baseUrl' => $this->baseUrl, 'token' => '[hidden]'];
    }
}
