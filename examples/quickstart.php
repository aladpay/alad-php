<?php

// Minimal end-to-end example for the Alad PHP SDK.
// Run:  composer install && ALAD_API_KEY=lk_live_... php examples/quickstart.php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$alad = new \Alad\Client(getenv('ALAD_API_KEY') ?: 'lk_live_...');

// 1. Create a hosted checkout and send the payer to payUrl.
$checkout = $alad->createCheckout([
    'amount'       => 250, // ETB
    'success_url'  => 'https://shop.example/success',
    'callback_url' => 'https://shop.example/webhooks/alad',
    'name'         => 'Abebe',
    'phone'        => '0911000000',
]);
echo "Pay URL: {$checkout->payUrl}\n";
echo "Order: {$checkout->orderId} status: {$checkout->status}\n";

// 2. Later, confirm status (poll or from your webhook).
$latest = $alad->getCheckout($checkout->token);
echo "Latest status: {$latest->status} paid: " . ($latest->isPaid() ? 'yes' : 'no') . "\n";

// 3. Verify a bank reference directly.
$result = $alad->verify(['bank' => 'cbe', 'reference' => 'FT25ABC123']);
echo "Verify: {$result->status} valid: " . ($result->valid ? 'yes' : 'no') . "\n";
