<?php

$config = [
    'key_id' => getenv('RAZORPAY_KEY_ID') ?: 'rzp_test_SgTPI1AcYnmrZc',
    'key_secret' => getenv('RAZORPAY_KEY_SECRET') ?: 'bQcsQ5UsbzRErRt0iPXAyD6I',
    'webhook_secret' => getenv('RAZORPAY_WEBHOOK_SECRET') ?: 'your_webhook_secret',
    'currency' => 'INR',
    'company_name' => 'Trimurti Construction',
    'description' => 'Construction material order payment'
];

$localPath = __DIR__ . '/payment_config.local.php';
if (file_exists($localPath)) {
    $localConfig = require $localPath;
    if (is_array($localConfig)) {
        $config = array_merge($config, $localConfig);
    }
}

return $config;


