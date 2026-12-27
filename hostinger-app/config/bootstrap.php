<?php
declare(strict_types=1);

/**
 * Youths at Heart Corporation — Application Bootstrap
 * Supports both Hostinger split layout (private files above public_html)
 * and unified root deployment with .htaccess protection.
 */

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

/**
 * Read environment variable with typed fallback.
 */
function env(string $key, mixed $default = null): mixed
{
    $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($val === false || $val === null || $val === '') {
        return $default;
    }
    $lower = strtolower((string)$val);
    return match ($lower) {
        'true', '(true)' => true,
        'false', '(false)' => false,
        'null', '(null)' => null,
        default => $val,
    };
}

/**
 * Load .env file safely without external dependencies.
 */
(static function (): void {
    $envFile = APP_ROOT . '/.env';
    if (!is_file($envFile) || !is_readable($envFile)) {
        return;
    }
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $pos = strpos($trimmed, '=');
        if ($pos === false) {
            continue;
        }
        $name = trim(substr($trimmed, 0, $pos));
        $value = trim(substr($trimmed, $pos + 1));
        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }
        if ($name !== '' && !array_key_exists($name, $_ENV)) {
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
            putenv("$name=$value");
        }
    }
})();

date_default_timezone_set((string)env('APP_TIMEZONE', 'America/Chicago'));

$isDebug = (bool)env('APP_DEBUG', false);
error_reporting(E_ALL);
ini_set('display_errors', $isDebug ? '1' : '0');
ini_set('log_errors', '1');
$logDir = APP_ROOT . '/storage/logs';
if (is_dir($logDir) && is_writable($logDir)) {
    ini_set('error_log', $logDir . '/php-errors.log');
}

/**
 * Lightweight PSR-4 Autoloader for App\ namespace.
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = APP_ROOT . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

/**
 * Load application configuration.
 */
$GLOBALS['APP_CONFIG'] = [
    'app'      => require APP_ROOT . '/config/app.php',
    'database' => require APP_ROOT . '/config/database.php',
    'mail'     => require APP_ROOT . '/config/mail.php',
    'payments' => require APP_ROOT . '/config/payments.php',
];

function config(string $path, mixed $default = null): mixed
{
    $segments = explode('.', $path);
    $value = $GLOBALS['APP_CONFIG'] ?? [];
    foreach ($segments as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

function app_url(string $path = ''): string
{
    $base = rtrim((string)config('app.url', ''), '/');
    if ($path === '' || $path === '/') {
        return $base . '/';
    }
    return $base . '/' . ltrim($path, '/');
}

function base_path(string $path = ''): string
{
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $dir = rtrim(dirname($script), '/');
    if (str_ends_with($dir, '/api')) {
        $dir = substr($dir, 0, -4);
    }
    if ($dir === '.' || $dir === '/') {
        $dir = '';
    }
    if ($path === '' || $path === '/') {
        return $dir . '/';
    }
    return $dir . '/' . ltrim($path, '/');
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
