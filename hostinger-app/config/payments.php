<?php
declare(strict_types=1);

return [
    'enabled'  => (bool)env('PAYMENTS_ENABLED', false),
    'provider' => (string)env('PAYMENT_PROVIDER', 'paystack'),
    'currency' => (string)env('PAYMENT_CURRENCY', 'USD'),
    'paystack' => [
        'public_key' => (string)env('PAYSTACK_PUBLIC_KEY', ''),
        'secret_key' => (string)env('PAYSTACK_SECRET_KEY', ''),
    ],
    'flutterwave' => [
        'public_key' => (string)env('FLUTTERWAVE_PUBLIC_KEY', ''),
        'secret_key' => (string)env('FLUTTERWAVE_SECRET_KEY', ''),
    ],
];
