<?php

namespace SloukaPetr\RidimTo;

use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use SloukaPetr\RidimTo\Data\WebhookEvent;
use SloukaPetr\RidimTo\Fakes\RidimToFake;

final class RidimTo
{
    private static ?RidimToFake $fake = null;

    public static function for(Credentials $credentials): RidimToClient|RidimToFake
    {
        if (self::$fake instanceof RidimToFake) {
            return self::$fake;
        }

        return new RidimToClient(
            Psr18ClientDiscovery::find(),
            Psr17FactoryDiscovery::findRequestFactory(),
            Psr17FactoryDiscovery::findStreamFactory(),
            $credentials,
        );
    }

    public static function fake(): RidimToFake
    {
        return self::$fake = new RidimToFake;
    }

    public static function isFake(): bool
    {
        return self::$fake instanceof RidimToFake;
    }

    /**
     * @param  array<string, mixed>  $invoice
     * @return array{body: string, headers: array<string, string>, event: WebhookEvent}
     */
    public static function webhook(string $type, array $invoice, string $secret, ?string $eventId = null): array
    {
        $eventId ??= '00000000-0000-7000-8000-000000000001';
        $body = json_encode([
            'event_id' => $eventId,
            'type' => $type,
            'data' => $invoice,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, $secret);
        $headers = [
            'X-RidimTo-Event' => $type,
            'X-RidimTo-Delivery' => 'delivery-1',
            'X-RidimTo-Signature' => 't='.$timestamp.',v1='.$signature,
        ];

        return [
            'body' => $body,
            'headers' => $headers,
            'event' => WebhookVerifier::verify($body, $headers, $secret),
        ];
    }

    public static function client(Credentials $credentials, \Psr\Http\Client\ClientInterface $http): RidimToClient
    {
        return new RidimToClient(
            $http,
            Psr17FactoryDiscovery::findRequestFactory(),
            Psr17FactoryDiscovery::findStreamFactory(),
            $credentials,
        );
    }
}
