<?php

namespace SloukaPetr\RidimTo\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use SloukaPetr\RidimTo\Events\RidimToWebhookReceived;
use SloukaPetr\RidimTo\Exceptions\InvalidWebhook;
use SloukaPetr\RidimTo\WebhookSecretResolver;
use SloukaPetr\RidimTo\WebhookVerifier;
use Symfony\Component\HttpFoundation\Response;

final class VerifyRidimToWebhook
{
    public function __construct(private WebhookSecretResolver $secrets) {}

    public function handle(Request $request, Closure $next): Response
    {
        $connectionId = (string) $request->route('connection');
        $secret = $this->secrets->secret($connectionId);

        if ($secret === null || $secret === '') {
            abort(410);
        }

        try {
            $event = WebhookVerifier::verify($request->getContent(), $this->headers($request), $secret);
        } catch (InvalidWebhook) {
            abort(401);
        }

        event(new RidimToWebhookReceived($event, $connectionId));
        $request->attributes->set('ridimto_event', $event);

        return $next($request);
    }

    /**
     * @return array<string, string>
     */
    private function headers(Request $request): array
    {
        $headers = [];

        foreach (['X-RidimTo-Signature', 'X-RidimTo-Event', 'X-RidimTo-Delivery'] as $name) {
            $headers[$name] = (string) $request->headers->get($name, '');
        }

        return $headers;
    }
}
