<?php

namespace SloukaPetr\RidimTo\Fakes;

use Psr\Http\Message\StreamInterface;
use SloukaPetr\RidimTo\Data\Connection;
use SloukaPetr\RidimTo\Data\Invoice;
use SloukaPetr\RidimTo\Data\InvoiceLine;
use SloukaPetr\RidimTo\Data\InvoiceRequest;
use SloukaPetr\RidimTo\Data\PendingApproval;
use SloukaPetr\RidimTo\Exceptions\RidimToException;

final class RidimToFake
{
    /** @var list<array{method: string, arguments: array<string, mixed>}> */
    public array $calls = [];

    public Invoice|PendingApproval|RidimToException $nextCreate;

    public ?Invoice $nextInvoice = null;

    public Invoice|RidimToException|null $nextRefund = null;

    public function __construct()
    {
        $this->nextCreate = new Invoice(
            id: 'inv_1',
            number: null,
            status: 'issued',
            total: new \SloukaPetr\RidimTo\Data\Money(0, 'CZK'),
            payUrl: 'https://www.ridimto.cz/pay/inv_1',
            pdfUrl: null,
            externalId: null,
            kind: 'payment_request',
            paidAt: null,
            paymentRequestId: null,
            invoiceId: null,
            test: false,
            expiresOn: null,
        );
    }

    public function createInvoice(InvoiceRequest $invoice, string $idempotencyKey): Invoice|PendingApproval
    {
        $this->calls[] = ['method' => 'createInvoice', 'arguments' => [
            'external_id' => $invoice->externalId,
            'idempotency' => $idempotencyKey,
            'kind' => $invoice->kind,
            'vat_rates' => array_map(static fn (InvoiceLine $line): int => $line->vatRate, $invoice->lines),
        ]];

        if ($this->nextCreate instanceof RidimToException) {
            throw $this->nextCreate;
        }

        return $this->nextCreate;
    }

    public function getInvoice(string $id): Invoice
    {
        $this->calls[] = ['method' => 'getInvoice', 'arguments' => ['id' => $id]];

        return $this->nextInvoice ?? $this->invoice($id);
    }

    public function cancelInvoice(string $id, string $idempotencyKey): Invoice
    {
        $this->calls[] = ['method' => 'cancelInvoice', 'arguments' => ['id' => $id, 'idempotency' => $idempotencyKey]];

        return $this->invoice($id, 'cancelled');
    }

    public function refund(string $id, int $amountMinor, string $reason, string $idempotencyKey): Invoice
    {
        $this->calls[] = ['method' => 'refund', 'arguments' => [
            'id' => $id,
            'amount' => $amountMinor,
            'reason' => $reason,
            'idempotency' => $idempotencyKey,
        ]];

        if ($this->nextRefund instanceof RidimToException) {
            throw $this->nextRefund;
        }

        return $this->nextRefund instanceof Invoice ? $this->nextRefund : $this->invoice($id, 'refunded');
    }

    public function downloadPdf(string $id): StreamInterface
    {
        $this->calls[] = ['method' => 'downloadPdf', 'arguments' => ['id' => $id]];

        return \Http\Discovery\Psr17FactoryDiscovery::findStreamFactory()->createStream('%PDF-1.4');
    }

    public ?Connection $connection = null;

    public function getConnection(): ?Connection
    {
        $this->calls[] = ['method' => 'getConnection', 'arguments' => []];

        return $this->connection;
    }

    /**
     * @param  callable(array<string, mixed>): bool|null  $callback
     */
    public function assertInvoiceCreated(?callable $callback = null): void
    {
        $matches = array_filter($this->calls, fn (array $call): bool => $call['method'] === 'createInvoice' && ($callback === null || $callback($call['arguments'])));

        if ($matches === []) {
            throw new \RuntimeException('Výzva k platbě se nezaložila.');
        }
    }

    public function assertRefunded(): void
    {
        foreach ($this->calls as $call) {
            if ($call['method'] === 'refund') {
                return;
            }
        }

        throw new \RuntimeException('Vratka se neodeslala.');
    }

    public function assertNothingSent(): void
    {
        if ($this->calls !== []) {
            throw new \RuntimeException('Klient něco odeslal.');
        }
    }

    private function invoice(string $id, string $status = 'issued'): Invoice
    {
        return new Invoice($id, null, $status, new \SloukaPetr\RidimTo\Data\Money(0, 'CZK'), null, null, null, 'payment_request', null, null, null, false, null);
    }
}
