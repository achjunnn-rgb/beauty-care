<?php

define('BASE_PATH', dirname(__DIR__));

require_once __DIR__ . '/env.php';

env_load(BASE_PATH . '/.env');

define('APP_NAME', env('APP_NAME', 'Glowé'));

$configuredBaseUrl = $_ENV['APP_URL'] ?? getenv('APP_URL');
if ($configuredBaseUrl !== false && $configuredBaseUrl !== null) {
    $detectedBaseUrl = rtrim($configuredBaseUrl, '/');
} elseif (PHP_SAPI === 'cli') {
    $detectedBaseUrl = '';
} else {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (str_starts_with($scriptName, '/api/')) {
        $detectedBaseUrl = '';
    } else {
        $dir = rtrim(dirname($scriptName), '/');
        $detectedBaseUrl = ($dir === '' || $dir === '.') ? '' : $dir;
    }
}

define('BASE_URL', $detectedBaseUrl);
define('UPLOAD_PRODUCT_DIR', BASE_PATH . '/public/uploads/products/');
define('UPLOAD_PAYMENT_DIR', BASE_PATH . '/public/uploads/payments/');
define('WHATSAPP_NUMBER', env('WHATSAPP_NUMBER', '6281234567890'));
define('SESSION_TIMEOUT', (int) env('SESSION_TIMEOUT', 7200));
