<?php

use Nyholm\Psr7\Response;
use SloukaPetr\RidimTo\Data\Customer;
use SloukaPetr\RidimTo\Data\InvoiceLine;
use SloukaPetr\RidimTo\Data\InvoiceRequest;
use SloukaPetr\RidimTo\Data\PendingApproval;
use SloukaPetr\RidimTo\Exceptions\Conflict;
use SloukaPetr\RidimTo\Exceptions\Forbidden;
use SloukaPetr\RidimTo\Exceptions\InvalidWebhook;
use SloukaPetr\RidimTo\Exceptions\NotFound;
use SloukaPetr\RidimTo\Exceptions\RateLimited;
use SloukaPetr\RidimTo\Exceptions\ServerError;
use SloukaPetr\RidimTo\Exceptions\TransportError;
use SloukaPetr\RidimTo\Exceptions\Unauthenticated;
use SloukaPetr\RidimTo\Exceptions\ValidationFailed;
use SloukaPetr\RidimTo\RidimTo;
use SloukaPetr\RidimTo\WebhookVerifier;

function request(): InvoiceRequest
{
    return new InvoiceRequest('O27000001', new Customer('Jana Nováková', 'jana@example.com'), [
        new InvoiceLine('Přístup', '1', 162000, 0),
    ], kind: 'payment_request');
}

it('creates a payment request and reads it back', function (): void {
    $invoice = clientResponding(new Response(201, [], invoiceJson()))->createInvoice(request(), 'key-1');

    expect($invoice->payUrl)->toBe('https://www.ridimto.cz/pay/1')
        ->and($invoice->total->amount)->toBe(162000);
});

it('returns pending approval for 202', function (): void {
    $result = clientResponding(new Response(202, [], invoiceJson(['status' => 'pending_approval'])))->createInvoice(request(), 'key-1');

    expect($result)->toBeInstanceOf(PendingApproval::class);
});

it('maps problem responses to typed exceptions', function (int $status, string $exception): void {
    $body = json_encode([
        'type' => 'about:blank',
        'title' => 'Chyba',
        'status' => $status,
        'code' => 'invalid',
        'errors' => ['lines' => ['Chybí řádek.']],
    ], JSON_THROW_ON_ERROR);

    expect(fn () => clientResponding(new Response($status, ['Retry-After' => '12'], $body))->getInvoice('missing'))->toThrow($exception);
})->with([
    [401, Unauthenticated::class],
    [403, Forbidden::class],
    [404, NotFound::class],
    [409, Conflict::class],
    [422, ValidationFailed::class],
    [429, RateLimited::class],
    [500, ServerError::class],
]);

it('keeps validation errors and the retry delay', function (): void {
    $body = '{"title":"Neplatné","status":422,"code":"invalid","type":"about:blank","errors":{"lines":["Chybí řádek."]}}';

    try {
        clientResponding(new Response(422, [], $body))->getInvoice('x');
    } catch (ValidationFailed $exception) {
        expect($exception->errors['lines'])->toBe(['Chybí řádek.']);
    }

    try {
        clientResponding(new Response(429, ['Retry-After' => '12'], '{"title":"Moc požadavků","status":429,"code":"too_many_requests","type":"about:blank"}'))->getInvoice('x');
    } catch (RateLimited $exception) {
        expect($exception->retryAfter)->toBe(12);
    }
});

it('hides the token from an exception message', function (): void {
    try {
        clientResponding(new Response(401, [], '{"title":"Nepřihlášen","status":401,"code":"unauthenticated","type":"about:blank"}'))->getInvoice('x');
    } catch (Unauthenticated $exception) {
        expect($exception->getMessage())->not->toContain('secret-token');
    }
});

it('returns null when the connection endpoint is missing', function (): void {
    expect(clientResponding(new Response(404, [], '{"title":"Nenalezeno","status":404,"code":"not_found","type":"about:blank"}'))->getConnection())->toBeNull();
});

it('reads the business unit from the connection endpoint', function (): void {
    $connection = clientResponding(new Response(200, [], json_encode([
        'name' => 'IT-Elektro s.r.o.',
        'company_number' => '12345678',
        'vat_number' => 'CZ12345678',
        'vat_payer' => true,
        'vat_rate' => 21,
        'street' => 'Ulice 1',
        'city' => 'Brno',
        'postal_code' => '602 00',
        'country' => 'CZ',
        'email' => 'info@it-elektro.cz',
        'phone' => '+420735865471',
        'registry_entry' => 'C 12345 vedená u Krajského soudu v Brně',
    ], JSON_THROW_ON_ERROR)))->getConnection();

    expect($connection)->not->toBeNull()
        ->and($connection->name)->toBe('IT-Elektro s.r.o.')
        ->and($connection->companyNumber)->toBe('12345678')
        ->and($connection->vatNumber)->toBe('CZ12345678')
        ->and($connection->vatPayer)->toBeTrue()
        ->and($connection->vatRate)->toBe(21)
        ->and($connection->registryEntry)->toBe('C 12345 vedená u Krajského soudu v Brně');
});

it('downloads a pdf stream', function (): void {
    expect((string) clientResponding(new Response(200, [], '%PDF-1.4'))->downloadPdf('01ARZ3NDEKTSV4RRFFQ69G5FAV'))->toBe('%PDF-1.4');
});

it('turns a network failure into a transport error', function (): void {
    $http = new Http\Mock\Client;
    $http->addException(new Http\Client\Exception\NetworkException('down', (new Nyholm\Psr7\Factory\Psr17Factory)->createRequest('GET', 'https://www.ridimto.cz')));
    $factory = new Nyholm\Psr7\Factory\Psr17Factory;
    $client = new SloukaPetr\RidimTo\RidimToClient($http, $factory, $factory, new SloukaPetr\RidimTo\Credentials('https://www.ridimto.cz/api/v1', 'secret-token'));

    expect(fn () => $client->getInvoice('x'))->toThrow(TransportError::class);
});

it('accepts a fresh signature and rejects a bad or old one', function (): void {
    $signed = RidimTo::webhook('invoice.paid', json_decode(invoiceJson(['status' => 'paid', 'test' => true]), true), 'top-secret');

    expect($signed['event']->type)->toBe('invoice.paid')->and($signed['event']->test)->toBeTrue();

    expect(fn () => WebhookVerifier::verify($signed['body'], ['X-RidimTo-Signature' => 't=1,v1=nope'], 'top-secret'))
        ->toThrow(InvalidWebhook::class);

    $old = (string) (time() - 1000);
    $body = $signed['body'];
    $headers = ['X-RidimTo-Signature' => 't='.$old.',v1='.hash_hmac('sha256', $old.'.'.$body, 'top-secret')];

    expect(fn () => WebhookVerifier::verify($body, $headers, 'top-secret'))->toThrow(InvalidWebhook::class);
});

it('records fake calls', function (): void {
    $fake = RidimTo::fake();
    $fake->createInvoice(request(), 'key-1');
    $fake->refund('01ARZ3NDEKTSV4RRFFQ69G5FAV', 145800, 'odstoupení', 'key-1');
    $fake->assertInvoiceCreated();
    $fake->assertRefunded();

    expect($fake->calls)->toHaveCount(2);
});
