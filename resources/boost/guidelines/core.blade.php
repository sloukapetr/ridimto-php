# sloukapetr/ridimto-php

Klient fakturačního API ŘídímTo. Aplikace nikdy nevolá `Http::` na ŘídímTo přímo.

- `RidimTo::for(new Credentials($url, $token))` vrací klienta pro jedno napojení.
- V testech `RidimTo::fake()` a aserce `assertInvoiceCreated`, `assertRefunded`, `assertNothingSent`.
- Podepsaný webhook pro test vyrobí `RidimTo::webhook($type, $invoice, $secret)`.
- Částky jsou celá čísla v haléřích. Token se nesmí objevit v logu ani ve zprávě výjimky.
