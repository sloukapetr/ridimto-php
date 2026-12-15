<?php

use Http\Mock\Client;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use SloukaPetr\RidimTo\Credentials;
use SloukaPetr\RidimTo\RidimToClient;

function clientResponding(Response $response): RidimToClient
{
    $http = new Client;
    $http->addResponse($response);
    $factory = new Psr17Factory;

    return new RidimToClient($http, $factory, $factory, new Credentials('https://www.ridimto.cz/api/v1', 'secret-token'));
}

function invoiceJson(array $overrides = []): string
{
    return json_encode(array_replace([
        'id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
        'number' => null,
        'status' => 'issued',
        'total' => ['amount' => 162000, 'currency' => 'CZK'],
        'pay_url' => 'https://www.ridimto.cz/pay/1',
        'pdf_url' => null,
        'external_id' => 'O27000001',
        'kind' => 'payment_request',
        'paid_at' => null,
        'payment_request_id' => null,
        'invoice_id' => null,
        'test' => false,
        'expires_on' => '2026-12-18',
    ], $overrides), JSON_THROW_ON_ERROR);
}
