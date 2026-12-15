<?php

namespace SloukaPetr\RidimTo\Data;

final readonly class Invoice
{
    public function __construct(
        public string $id,
        public ?string $number,
        public string $status,
        public Money $total,
        public ?string $payUrl,
        public ?string $pdfUrl,
        public ?string $externalId,
        public ?string $kind,
        public ?string $paidAt,
        public ?string $paymentRequestId,
        public ?string $invoiceId,
        public bool $test,
        public ?string $expiresOn,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        $total = is_array($payload['total'] ?? null) ? $payload['total'] : [];

        return new self(
            id: (string) ($payload['id'] ?? ''),
            number: isset($payload['number']) ? (string) $payload['number'] : null,
            status: (string) ($payload['status'] ?? ''),
            total: Money::fromArray($total),
            payUrl: isset($payload['pay_url']) ? (string) $payload['pay_url'] : null,
            pdfUrl: isset($payload['pdf_url']) ? (string) $payload['pdf_url'] : null,
            externalId: isset($payload['external_id']) ? (string) $payload['external_id'] : null,
            kind: isset($payload['kind']) ? (string) $payload['kind'] : null,
            paidAt: isset($payload['paid_at']) ? (string) $payload['paid_at'] : null,
            paymentRequestId: isset($payload['payment_request_id']) ? (string) $payload['payment_request_id'] : null,
            invoiceId: isset($payload['invoice_id']) ? (string) $payload['invoice_id'] : null,
            test: (bool) ($payload['test'] ?? false),
            expiresOn: isset($payload['expires_on']) ? (string) $payload['expires_on'] : null,
        );
    }
}
