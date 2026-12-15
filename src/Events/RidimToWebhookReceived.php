<?php

namespace SloukaPetr\RidimTo\Events;

use Illuminate\Foundation\Events\Dispatchable;
use SloukaPetr\RidimTo\Data\WebhookEvent;

final class RidimToWebhookReceived
{
    use Dispatchable;

    public function __construct(public WebhookEvent $event, public string $connectionId) {}
}
