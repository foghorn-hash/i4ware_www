<?php
// donate-handler.php – handles PayPal, Stripe and Google Pay checkout requests
// Place this file in the root of the i4waresoftware plugin/theme.

// Composer autoloader – ensure you have stripe/stripe-php installed:
require_once __DIR__ . '/vendor/autoload.php';

header('Content-Type: application/json');

$method = $_GET['method'] ?? '';

switch ($method) {
    case 'paypal':
        // PayPal hosted button ID from environment variable or wp-config.php define
        $paypalId = getenv('PAYPAL_DONATE_BUTTON_ID') ?: (defined('PAYPAL_DONATE_BUTTON_ID') ? PAYPAL_DONATE_BUTTON_ID : '');
        if (!$paypalId) {
            http_response_code(500);
            echo json_encode(['error' => 'PayPal button ID not configured']);
            exit;
        }
        $url = "https://www.paypal.com/donate?hosted_button_id={$paypalId}";
        echo json_encode(['url' => $url]);
        break;

    case 'stripe':
    case 'googlepay':
        // Load Stripe keys from environment variables (or define them in wp-config.php)
        $secretKey      = getenv('STRIPE_SECRET_KEY') ?: (defined('STRIPE_SECRET_KEY') ? STRIPE_SECRET_KEY : '');
        $publishableKey = getenv('STRIPE_PUBLISHABLE_KEY') ?: (defined('STRIPE_PUBLISHABLE_KEY') ? STRIPE_PUBLISHABLE_KEY : '');
        if (!$secretKey || !$publishableKey) {
            http_response_code(500);
            echo json_encode(['error' => 'Stripe keys not configured']);
            exit;
        }
        \Stripe\Stripe::setApiKey($secretKey);

        // Create a Stripe Checkout Session (single‑donation product).
        $session = \Stripe\Checkout\Session::create([
            'payment_method_types' => ['card'],
            'line_items' => [
                [
                    'price_data' => [
                        'currency' => 'eur',
                        'unit_amount' => 2000, // 20.00 € (adjust as needed)
                        'product_data' => [
                            'name' => 'Donation',
                        ],
                    ],
                    'quantity' => 1,
                ]
            ],
            'mode' => 'payment',
            'success_url' => home_url('/donate-success'),
            'cancel_url' => home_url('/donate-cancel'),
        ]);

        echo json_encode([
            'publishableKey' => $publishableKey,
            'sessionId'      => $session->id,
            'amount'         => 2000,
        ]);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid payment method']);
        break;
}
?>