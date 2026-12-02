<?php

// Example shop: a single-file PHP app that takes payments through Alad.
//
//   GET  /                 product page with a "Pay" button
//   POST /checkout         creates a hosted checkout and redirects to Alad
//   GET  /success          where Alad sends the payer back
//   POST /webhooks/alad    Alad's callback; re-checks the session before fulfilling
//   GET  /verify?bank=cbe&reference=FT...   verify a transfer reference
//
// Run with PHP's built-in server:
//   composer install
//   ALAD_API_KEY=lk_test_... PUBLIC_URL=https://your-tunnel.example php -S localhost:8000 examples/shop/index.php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use Alad\AladException;
use Alad\Client;
use Alad\Webhook;

const PRODUCT_NAME = 'Habesha coffee, 500g';
const PRODUCT_PRICE = 250.0;

$publicUrl = rtrim(getenv('PUBLIC_URL') ?: 'http://localhost:8000', '/');
$alad = new Client(
    getenv('ALAD_API_KEY') ?: 'lk_test_replace_me',
    getenv('ALAD_BASE_URL') ?: Client::DEFAULT_BASE_URL,
);

function json_response(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($body);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

try {
    switch ("$method $path") {
        case 'GET /':
            $name = htmlspecialchars(PRODUCT_NAME);
            $price = number_format(PRODUCT_PRICE, 2);
            echo <<<HTML
                <!doctype html><meta charset="utf-8"><title>Alad example shop</title>
                <body style="font-family:system-ui;max-width:32rem;margin:4rem auto">
                <h1>{$name}</h1><p>{$price} ETB</p>
                <form method="post" action="/checkout"><button>Pay with Alad</button></form></body>
                HTML;
            break;

        case 'POST /checkout':
            $checkout = $alad->createCheckout([
                'amount'       => PRODUCT_PRICE,
                'items'        => [['name' => PRODUCT_NAME, 'quantity' => 1, 'price' => PRODUCT_PRICE]],
                'success_url'  => "$publicUrl/success",
                'cancel_url'   => "$publicUrl/",
                'callback_url' => "$publicUrl/webhooks/alad",
                'nonce'        => bin2hex(random_bytes(16)), // idempotency key
            ]);
            header('Location: ' . ($checkout->payUrl ?? '/'), true, 303);
            break;

        case 'GET /success':
            $order = htmlspecialchars((string) ($_GET['order_id'] ?? ''));
            echo "<p>Thanks! Order {$order} is being confirmed.</p>";
            break;

        case 'POST /webhooks/alad':
            $event = Webhook::parse((string) file_get_contents('php://input'));
            // Webhooks are unsigned: always re-check with the API before fulfilling.
            $checkout = $alad->getCheckout((string) ($event['order_id'] ?? $event['sessionId'] ?? ''));
            if ($checkout->isPaid()) {
                // Mark the order paid in your database (idempotently: Alad may retry).
                error_log("fulfil order {$checkout->orderId}: {$checkout->amount} {$checkout->currency}");
            }
            json_response(200, ['received' => true]);
            break;

        case 'GET /verify':
            $r = $alad->verify([
                'url'       => $_GET['url'] ?? null,
                'bank'      => $_GET['bank'] ?? null,
                'reference' => $_GET['reference'] ?? null,
            ]);
            json_response(200, ['valid' => $r->valid, 'status' => $r->status, 'bank' => $r->bank, 'data' => $r->data]);
            break;

        default:
            http_response_code(404);
            echo 'not found';
    }
} catch (AladException $e) {
    json_response($e->statusCode ?: 502, ['error' => $e->getMessage()]);
}
