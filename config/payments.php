<?php
/**
 * Payment Configuration for Wig Haven
 * Adapted for PHP project structure
 */

require_once __DIR__ . '/../includes/env_loader.php';

return [
    'noupia' => [
        'api_key' => EnvLoader::get('NOUPIA_DEVELOPER_KEY'),
        'product_key' => EnvLoader::get('NOUPIA_SUBSCRIPTION_KEY'),
        'webhook_secret' => EnvLoader::get('NOUPIA_WEBHOOK_SECRET'),
        'base_url' => EnvLoader::get('NOUPIA_BASE_URL', 'https://api.noupia.com'),
        'fee_percentage' => (float)EnvLoader::get('NOUPIA_FEE_PERCENTAGE', 2.0),
        'minimum_fee' => (int)EnvLoader::get('NOUPIA_MINIMUM_FEE', 10),
        'default_currency' => EnvLoader::get('NOUPIA_DEFAULT_CURRENCY', 'XAF'),
        'demo_mode' => EnvLoader::get('NOUPIA_DEMO_MODE') === 'true',
        'methods' => [
            'mobilemoney' => 'Mobile Money',
            'noupia' => 'Noupia Wallet',
            'invoice' => 'Invoice',
            'withdraw' => 'Withdraw'
        ],
        'countries' => [
            'CM' => 'Cameroon',
            'GA' => 'Gabon',
            'GQ' => 'Equatorial Guinea',
            'CG' => 'Republic of Congo',
            'TD' => 'Chad',
            'CF' => 'Central African Republic'
        ]
    ]
];
?>
