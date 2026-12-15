<?php

namespace SloukaPetr\RidimTo\Data;

final readonly class WebhookEvent
{
    public function __construct(
        public string $id,
        public string $type,
        public ?string $delivery,
        public ?Invoice $invoice,
        public bool $test,
    ) {}
}
