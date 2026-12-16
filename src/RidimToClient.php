<?php

namespace SloukaPetr\RidimTo;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;
use SloukaPetr\RidimTo\Data\Connection;
use SloukaPetr\RidimTo\Data\Invoice;
use SloukaPetr\RidimTo\Data\InvoiceRequest;
use SloukaPetr\RidimTo\Data\PendingApproval;
use SloukaPetr\RidimTo\Exceptions\Conflict;
use SloukaPetr\RidimTo\Exceptions\Forbidden;
use SloukaPetr\RidimTo\Exceptions\NotFound;
use SloukaPetr\RidimTo\Exceptions\RateLimited;
use SloukaPetr\RidimTo\Exceptions\RidimToException;
use SloukaPetr\RidimTo\Exceptions\ServerError;
use SloukaPetr\RidimTo\Exceptions\TransportError;
use SloukaPetr\RidimTo\Exceptions\Unauthenticated;
use SloukaPetr\RidimTo\Exceptions\ValidationFailed;

final class RidimToClient
{
    public function __construct(
        private ClientInterface $http,
        private RequestFactoryInterface $requests,
        private StreamFactoryInterface $streams,
        private Credentials $credentials,
    ) {}

    public function createInvoice(InvoiceRequest $invoice, string $idempotencyKey): Invoice|PendingApproval
    {
        $response = $this->send('POST', '/invoices', $invoice->toArray(), $idempotencyKey);
        $parsed = Invoice::fromArray($this->json($response));

        return $response->getStatusCode() === 202 ? new PendingApproval($parsed) : $parsed;
    }

    public function getInvoice(string $id): Invoice
    {
        return Invoice::fromArray($this->json($this->send('GET', '/invoices/'.rawurlencode($id), null, null)));
    }

    public function cancelInvoice(string $id, string $idempotencyKey): Invoice
    {
        return Invoice::fromArray($this->json($this->send('POST', '/invoices/'.rawurlencode($id).'/cancel', [], $idempotencyKey)));
    }

    public function refund(string $id, int $amountMinor, string $reason, string $idempotencyKey): Invoice
    {
        return Invoice::fromArray($this->json($this->send('POST', '/invoices/'.rawurlencode($id).'/refunds', [
            'amount' => $amountMinor,
            'reason' => $reason,
        ], $idempotencyKey)));
    }

    public function downloadPdf(string $id): StreamInterface
    {
        $response = $this->send('GET', '/invoices/'.rawurlencode($id).'/pdf', null, null, 'application/pdf');

        return $response->getBody();
    }

    public function getConnection(): ?Connection
    {
        try {
            $payload = $this->json($this->send('GET', '/connection', null, null));
        } catch (NotFound) {
            return null;
        }

        return Connection::fromArray($payload);
    }

    /**
     * @param  array<string, mixed>|null  $json
     */
    private function send(string $method, string $path, ?array $json, ?string $idempotencyKey, string $accept = 'application/json'): ResponseInterface
    {
        $request = $this->requests
            ->createRequest($method, rtrim($this->credentials->baseUrl, '/').$path)
            ->withHeader('Authorization', 'Bearer '.$this->credentials->token)
            ->withHeader('Accept', $accept);

        if ($idempotencyKey !== null) {
            $request = $request->withHeader('Idempotency-Key', $idempotencyKey);
        }

        if ($json !== null) {
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody($this->streams->createStream(json_encode($json, JSON_THROW_ON_ERROR)));
        }

        try {
            $response = $this->http->sendRequest($request);
        } catch (ClientExceptionInterface) {
            throw new TransportError('ŘídímTo neodpovědělo.');
        }

        if ($response->getStatusCode() >= 400) {
            $this->fail($response);
        }

        return $response;
    }

    private function fail(ResponseInterface $response): never
    {
        $payload = json_decode((string) $response->getBody(), true);
        $payload = is_array($payload) ? $payload : [];
        $message = (string) ($payload['title'] ?? 'ŘídímTo odmítlo požadavek.');
        $status = $response->getStatusCode();

        throw match ($status) {
            401 => new Unauthenticated($message),
            403 => new Forbidden($message),
            404 => new NotFound($message),
            409 => new Conflict($message),
            422 => new ValidationFailed($message, is_array($payload['errors'] ?? null) ? $payload['errors'] : []),
            429 => new RateLimited($message, $this->retryAfter($response)),
            default => $status >= 500 ? new ServerError($message) : new RidimToException($message),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function json(ResponseInterface $response): array
    {
        $payload = json_decode((string) $response->getBody(), true);

        return is_array($payload) ? $payload : [];
    }

    private function retryAfter(ResponseInterface $response): ?int
    {
        $header = $response->getHeaderLine('Retry-After');

        return $header === '' ? null : (int) $header;
    }
}
