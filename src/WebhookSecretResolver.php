<?php

namespace SloukaPetr\RidimTo;

interface WebhookSecretResolver
{
    public function secret(string $connectionId): ?string;
}
