<?php
declare(strict_types=1);

// Application constants
define('APP_NAME', 'BagHub');
define('APP_TAGLINE', 'Crafted bags for every journey.');
define('CURRENCY_SYMBOL', '₹');
define('FREE_DELIVERY_THRESHOLD', 999.00);
define('STANDARD_DELIVERY_FEE', 99.00);
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5 MB

// Paths
define('PROJECT_ROOT', str_replace('\\', '/', realpath(__DIR__ . '/..')));
define('UPLOAD_DIR', PROJECT_ROOT . '/uploads/products');

// Compute BASE_URL dynamically so the app works at root or inside a subfolder (e.g. /baghub or /task 7)
$baseUrl = '';
if (!empty($_SERVER['DOCUMENT_ROOT']) && !empty($_SERVER['SCRIPT_FILENAME'])) {
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']);
    $docRoot = rtrim($docRoot, '/');
    if (stripos(PROJECT_ROOT, $docRoot) === 0) {
        $relative = substr(PROJECT_ROOT, strlen($docRoot));
        $baseUrl = rtrim($relative, '/');
    }
}
define('BASE_URL', $baseUrl);

// Start hardened session once
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/db.php';
require_once PROJECT_ROOT . '/includes/helpers.php';
