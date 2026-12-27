<?php
declare(strict_types=1);

namespace App\Core;

final class Logger
{
    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('WARNING', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    private static function write(string $level, string $message, array $context): void
    {
        $logDir = APP_ROOT . '/storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0750, true);
        }
        $safeContext = self::redact($context);
        $entry = [
            'ts'      => gmdate('Y-m-d\TH:i:s\Z'),
            'level'   => $level,
            'message' => $message,
            'context' => $safeContext,
        ];
        @file_put_contents(
            $logDir . '/app.log',
            json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }

    private static function redact(array $context): array
    {
        $sensitiveKeys = ['password', 'token', 'secret', 'api_key', 'csrf', 'authorization', 'card', 'cvv'];
        $clean = [];
        foreach ($context as $k => $v) {
            $lk = strtolower((string)$k);
            $isSecret = false;
            foreach ($sensitiveKeys as $needle) {
                if (str_contains($lk, $needle)) {
                    $isSecret = true;
                    break;
                }
            }
            if ($isSecret) {
                $clean[$k] = '[REDACTED]';
            } elseif ($lk === 'email' && is_string($v) && str_contains($v, '@')) {
                [$user, $domain] = explode('@', $v, 2);
                $clean[$k] = substr($user, 0, 2) . '***@' . $domain;
            } elseif (is_array($v)) {
                $clean[$k] = self::redact($v);
            } else {
                $clean[$k] = $v;
            }
        }
        return $clean;
    }
}
