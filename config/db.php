<?php
declare(strict_types=1);

/**
 * Returns a shared PDO database connection.
 * Override defaults via environment variables if needed (BAGHUB_DB_HOST, etc.).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('BAGHUB_DB_HOST') ?: '127.0.0.1';
    $port = getenv('BAGHUB_DB_PORT') ?: '3306';
    $name = getenv('BAGHUB_DB_NAME') ?: 'baghub';
    $user = getenv('BAGHUB_DB_USER') ?: 'root';
    $pass = getenv('BAGHUB_DB_PASS') !== false ? getenv('BAGHUB_DB_PASS') : '';

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        exit(
            '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Error - BagHub</title>'
            . '<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700&display=swap" rel="stylesheet">'
            . '<script src="https://cdn.tailwindcss.com"></script></head>'
            . '<body class="bg-stone-50 text-stone-900 font-sans min-h-screen flex items-center justify-center p-6" style="font-family: Montserrat, sans-serif;">'
            . '<div class="max-w-md w-full bg-white border border-stone-200 rounded-2xl p-8 text-center shadow-sm">'
            . '<h1 class="text-2xl font-bold mb-2">Database Connection Failed</h1>'
            . '<p class="text-sm text-stone-600 mb-4">Please make sure MySQL is running and <code>database/baghub.sql</code> has been imported into the <code>baghub</code> database.</p>'
            . '<p class="text-xs text-stone-400 break-words">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>'
            . '</div></body></html>'
        );
    }

    return $pdo;
}
