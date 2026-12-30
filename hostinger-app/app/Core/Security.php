<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class Security
{
    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443) {
            return true;
        }
        if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
            return true;
        }
        return false;
    }

    public static function enforceHttpsIfConfigured(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        if (config('app.force_https', false) && !self::isHttps()) {
            $host = $_SERVER['HTTP_HOST'] ?? '';
            $uri = $_SERVER['REQUEST_URI'] ?? '/';
            if ($host !== '' && !in_array($host, ['localhost', '127.0.0.1'], true) && !str_starts_with($host, 'localhost:') && !str_starts_with($host, '127.0.0.1:')) {
                header('Location: https://' . $host . $uri, true, 301);
                exit;
            }
        }
    }

    public static function sendSecurityHeaders(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header(
            "Content-Security-Policy: default-src 'self'; " .
            "img-src 'self' data: https:; " .
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; " .
            "font-src 'self' https://fonts.gstatic.com; " .
            "script-src 'self'; " .
            "form-action 'self'; " .
            "base-uri 'self'; " .
            "frame-ancestors 'self';"
        );
        if (self::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    public static function startSecureSession(): void
    {
        if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $secure = self::isHttps();
        session_name('yah_session');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function regenerateSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function csrfToken(): string
    {
        self::startSecureSession();
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string)$_SESSION['_csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        self::startSecureSession();
        $expected = (string)($_SESSION['_csrf_token'] ?? '');
        if ($expected === '' || $token === null || $token === '') {
            return false;
        }
        return hash_equals($expected, $token);
    }

    public static function generateToken(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    public static function hashToken(string $rawToken): string
    {
        $pepper = (string)config('app.key', '');
        return hash_hmac('sha256', $rawToken, $pepper !== '' ? $pepper : 'yah-token-salt');
    }

    public static function hashIp(?string $ip = null): string
    {
        $addr = $ip ?? self::clientIp();
        $pepper = (string)config('app.key', '');
        return hash_hmac('sha256', $addr, $pepper !== '' ? $pepper : 'yah-ip-salt');
    }

    public static function clientIp(): string
    {
        $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
    }

    public static function hashPassword(string $plain): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($plain, $algo);
    }

    public static function verifyPassword(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    /**
     * Persistent database-backed sliding-window rate limiter.
     * Falls back cleanly to file storage if DB is unavailable.
     */
    public static function checkRateLimit(string $action, int $maxAttempts, int $windowSeconds, ?string $identifier = null): bool
    {
        $idHash = self::hashIp($identifier);
        $bucketKey = hash('sha256', $action . '|' . $idHash);
        $now = time();

        try {
            if (Database::isConfigured()) {
                $pdo = Database::connection();
                $stmt = $pdo->prepare('SELECT attempts, window_reset_at FROM rate_limits WHERE bucket_key = :k');
                $stmt->execute([':k' => $bucketKey]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$row) {
                    $ins = $pdo->prepare('INSERT INTO rate_limits (bucket_key, attempts, window_reset_at) VALUES (:k, 1, :r)');
                    $ins->execute([':k' => $bucketKey, ':r' => date('Y-m-d H:i:s', $now + $windowSeconds)]);
                    return true;
                }

                $resetTs = strtotime((string)$row['window_reset_at']);
                if ($resetTs === false || $resetTs <= $now) {
                    $upd = $pdo->prepare('UPDATE rate_limits SET attempts = 1, window_reset_at = :r WHERE bucket_key = :k');
                    $upd->execute([':k' => $bucketKey, ':r' => date('Y-m-d H:i:s', $now + $windowSeconds)]);
                    return true;
                }

                if ((int)$row['attempts'] >= $maxAttempts) {
                    return false;
                }

                $inc = $pdo->prepare('UPDATE rate_limits SET attempts = attempts + 1 WHERE bucket_key = :k');
                $inc->execute([':k' => $bucketKey]);
                return true;
            }
        } catch (\Throwable $e) {
            Logger::warning('Rate limit DB fallback triggered', ['action' => $action]);
        }

        // File fallback in protected storage/cache
        $cacheDir = APP_ROOT . '/storage/cache';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0750, true);
        }
        $file = $cacheDir . '/rl_' . $bucketKey . '.json';
        $data = ['attempts' => 0, 'reset' => $now + $windowSeconds];
        if (is_file($file)) {
            $raw = @file_get_contents($file);
            $decoded = $raw !== false ? json_decode($raw, true) : null;
            if (is_array($decoded) && (int)($decoded['reset'] ?? 0) > $now) {
                $data = $decoded;
            }
        }
        if ((int)$data['attempts'] >= $maxAttempts) {
            return false;
        }
        $data['attempts'] = (int)$data['attempts'] + 1;
        @file_put_contents($file, json_encode($data), LOCK_EX);
        return true;
    }

    public static function honeypotTripped(array $input, string $field = 'website_url'): bool
    {
        return trim((string)($input[$field] ?? '')) !== '';
    }

    /**
     * Validate administrator password strength against security requirements.
     * @return array{ok:bool, errors:string[]}
     */
    public static function validatePasswordStrength(string $password): array
    {
        $errors = [];
        if (strlen($password) < 10) {
            $errors[] = 'Use at least 10 characters.';
        }
        if (strlen($password) > 128) {
            $errors[] = 'Password must be 128 characters or fewer.';
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Include at least one uppercase letter.';
        }
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Include at least one lowercase letter.';
        }
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Include at least one number.';
        }
        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = 'Include at least one special character (e.g. @, #, !, $, %).';
        }
        $normalized = strtolower(preg_replace('/\s+/', '', $password) ?? '');
        $banned = ['youthatheart', 'youthsatheart', 'youthsatheartcorporation', 'password123', 'admin12345', 'qwerty12345'];
        if (in_array($normalized, $banned, true)) {
            $errors[] = 'Avoid predictable organization names or common phrases.';
        }
        return ['ok' => count($errors) === 0, 'errors' => $errors];
    }

    /**
     * Apply strict CORS allowlist headers for public form APIs (e.g. GitHub Pages frontend).
     * Returns true when the request Origin matches an explicitly configured allowlisted origin.
     */
    public static function applyPublicCors(): bool
    {
        $origin = rtrim((string)($_SERVER['HTTP_ORIGIN'] ?? ''), '/');
        if ($origin === '') {
            return false;
        }
        $allowed = (array)config('app.allowed_origins', []);
        $appOrigin = rtrim((string)config('app.url', ''), '/');
        if ($appOrigin !== '' && !in_array($appOrigin, $allowed, true)) {
            $allowed[] = $appOrigin;
        }
        if (!in_array($origin, $allowed, true)) {
            return false;
        }
        if (!headers_sent()) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
            header('Access-Control-Allow-Methods: POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Accept, X-Idempotency-Key, X-CSRF-Token');
            header('Access-Control-Max-Age: 600');
        }
        return true;
    }

    public static function csvCell(mixed $val): string
    {
        $s = (string)($val ?? '');
        if ($s !== '' && preg_match('/^[=+\-@\t\r]/', $s)) {
            $s = "'" . $s;
        }
        return '"' . str_replace('"', '""', $s) . '"';
    }
}
