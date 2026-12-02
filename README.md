# alad-php

Official PHP client for the [Alad](https://alad.et) payments API — hosted
checkout and payment verification for Ethiopian banks and wallets.

```bash
composer require alad/alad-php
```

Requires PHP 8.1+ with `ext-curl` and `ext-json`.

## Usage

```php
<?php
require 'vendor/autoload.php';

$alad = new \Alad\Client('lk_live_...'); // your API key

$checkout = $alad->createCheckout([
    'amount'       => 250, // ETB
    'success_url'  => 'https://shop.example/success',
    'callback_url' => 'https://shop.example/webhooks/alad',
    'name'         => 'Abebe',
    'phone'        => '0911000000',
]);

header('Location: ' . $checkout->payUrl);
```

Point at a sandbox: `new \Alad\Client($key, 'https://sandbox.api.alad.et')`.

## API

| Method | Description |
|---|---|
| `createCheckout($params)` | Create a hosted checkout; redirect to `$checkout->payUrl`. |
| `getCheckout($token)` | Fetch a session by token or order id. |
| `cancelCheckout($token)` | Cancel an open session. |
| `confirmCheckout($token, $params)` | Submit a payment reference. |
| `verify($params)` | Verify a payment at the source. |
| `listInstitutions()` | Supported banks and wallets. |
| `listPlans()` | Public pricing plans. |
| `getStatus()` | Platform status. |

Non-2xx responses throw `\Alad\AladException` (`$e->statusCode`, `$e->body`).

## Webhooks

```php
$event = \Alad\Webhook::parse(file_get_contents('php://input'));
if (\Alad\Webhook::isPaid($event)) {
    // fulfil order $event['order_id']
}
```

Webhooks are not yet signed — confirm with `getCheckout()` before fulfilling.

## Examples

- [`examples/quickstart.php`](examples/quickstart.php) — create, fetch and verify from a script.
- [`examples/shop/index.php`](examples/shop/index.php) — a single-file web shop with a pay button,
  success page, webhook handler and a `/verify` endpoint.

```bash
ALAD_API_KEY=lk_test_... PUBLIC_URL=https://your-tunnel.example php -S localhost:8000 examples/shop/index.php
```

## License

MIT
