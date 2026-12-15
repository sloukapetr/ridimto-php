<?php

namespace SloukaPetr\RidimTo;

use SloukaPetr\RidimTo\Data\Invoice;
use SloukaPetr\RidimTo\Data\WebhookEvent;
use SloukaPetr\RidimTo\Exceptions\InvalidWebhook;

final class WebhookVerifier
{
    /**
     * @param  array<string, string>  $headers
     */
    public static function verify(string $body, array $headers, string $secret, int $tolerance = 300): WebhookEvent
    {
        $signature = self::header($headers, 'X-RidimTo-Signature');
        $timestamp = null;
        $given = null;

        foreach (explode(',', $signature) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');

            if ($key === 't') {
                $timestamp = $value;
            }

            if ($key === 'v1') {
                $given = $value;
            }
        }

        if ($timestamp === null || $given === null || ! ctype_digit($timestamp)) {
            throw new InvalidWebhook('Podpis webhooku chybí.');
        }

        if (abs(time() - (int) $timestamp) > $tolerance) {
            throw new InvalidWebhook('Webhook je příliš starý.');
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        if (! hash_equals($expected, $given)) {
            throw new InvalidWebhook('Podpis webhooku nesedí.');
        }

        $payload = json_decode($body, true);
        $payload = is_array($payload) ? $payload : [];
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $invoice = isset($data['id']) ? Invoice::fromArray($data) : null;

        return new WebhookEvent(
            id: (string) ($payload['event_id'] ?? $payload['id'] ?? ''),
            type: (string) ($payload['type'] ?? self::header($headers, 'X-RidimTo-Event')),
            delivery: self::header($headers, 'X-RidimTo-Delivery') ?: null,
            invoice: $invoice,
            test: (bool) ($data['test'] ?? false),
        );
    }

    /**
     * @param  array<string, string>  $headers
     */
    private static function header(array $headers, string $name): string
    {
        foreach ($headers as $key => $value) {
            if (strcasecmp($key, $name) === 0) {
                return $value;
            }
        }

        return '';
    }
}
