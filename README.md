# sloukapetr/ridimto-php

Klient fakturačního API ŘídímTo. Založí výzvu k platbě nebo fakturu, přečte stav, stáhne PDF, zruší doklad a vrátí peníze. Ověří webhook.

## Instalace

```bash
composer require sloukapetr/ridimto-php
```

Laravel balíček objeví sám. `illuminate/*` není povinná závislost.

## Použití

```php
use SloukaPetr\RidimTo\Credentials;
use SloukaPetr\RidimTo\Data\Customer;
use SloukaPetr\RidimTo\Data\InvoiceLine;
use SloukaPetr\RidimTo\Data\InvoiceRequest;
use SloukaPetr\RidimTo\RidimTo;

$client = RidimTo::for(new Credentials('https://www.ridimto.cz/api/v1', $token));

$result = $client->createInvoice(new InvoiceRequest(
    externalId: 'O27000001',
    customer: new Customer('Jana Nováková', 'jana@example.com'),
    lines: [new InvoiceLine('Přístup do kurzu', '1', 162000, 0)],
    kind: 'payment_request',
    expiresOn: '2026-12-18',
    returnUrl: 'https://www.it-elektro.cz/portal/orders/01ARZ3NDEKTSV4RRFFQ69G5FAV',
), '01ARZ3NDEKTSV4RRFFQ69G5FAV');
```

`201` vrátí `Invoice`. `202` vrátí `PendingApproval` a na `pay_url` se nepřesměrovává.

`getConnection()` vrátí `null`, když ŘídímTo odpoví 404. Token se dá ověřit i tím, že `GET /invoices/{neexistující}` skončí `NotFound`.

## Webhook

Hlavička `X-RidimTo-Signature: t=čas,v1=hmac`. HMAC-SHA256 se počítá z `čas.tělo` a tajemství napojení. Tolerance je 300 sekund.

```php
$event = WebhookVerifier::verify($body, $headers, $secret);
```

## Testy

```php
$fake = RidimTo::fake();
$fake->assertInvoiceCreated();
$signed = RidimTo::webhook('invoice.paid', ['id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'status' => 'paid', 'total' => ['amount' => 162000, 'currency' => 'CZK'], 'test' => false], $secret);
```

Testy nesahají na síť.
