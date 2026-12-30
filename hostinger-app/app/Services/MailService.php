<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;

/**
 * Dependency-free Email Delivery Service for Hostinger PHP 8.x.
 * Supports:
 *  - smtp   (SSL 465 or STARTTLS 587 with AUTH LOGIN, e.g. smtp.hostinger.com or smtp.gmail.com)
 *  - resend (HTTPS JSON API via cURL)
 *  - log    (safe local/test delivery log in storage/logs/mail.log)
 *  - none   (explicitly unconfigured)
 */
final class MailService
{
    public static function send(
        string $toEmail,
        string $subject,
        string $textBody,
        ?string $htmlBody = null,
        ?string $replyTo = null,
        array $meta = []
    ): bool {
        $driver = strtolower((string)config('mail.driver', 'smtp'));
        $fromAddress = (string)config('mail.from_address', 'no-reply@youthsatheart.org');
        $fromName = (string)config('mail.from_name', 'Youths at Heart Corporation');

        // Sanitize header values to prevent header injection
        $toEmail = str_replace(["\r", "\n"], '', trim($toEmail));
        $subject = str_replace(["\r", "\n"], '', trim($subject));
        if ($replyTo !== null) {
            $replyTo = str_replace(["\r", "\n"], '', trim($replyTo));
        }

        if ($driver === 'none' || $driver === '') {
            self::recordNotification($meta, $toEmail, $subject, 'unconfigured', 'Mail driver not configured');
            return false;
        }

        $ok = false;
        if ($driver === 'log') {
            $ok = self::writeLogMail($toEmail, $subject, $textBody);
        } elseif ($driver === 'resend') {
            $ok = self::sendViaResend($fromAddress, $fromName, $toEmail, $subject, $textBody, $htmlBody, $replyTo);
        } else {
            $ok = self::sendViaSmtp($fromAddress, $fromName, $toEmail, $subject, $textBody, $htmlBody, $replyTo);
        }

        self::recordNotification($meta, $toEmail, $subject, $ok ? 'sent' : 'failed', $ok ? null : 'Delivery failed via ' . $driver);
        return $ok;
    }

    private static function recordNotification(array $meta, string $toEmail, string $subject, string $status, ?string $error): void
    {
        try {
            if (!Database::isConfigured()) {
                return;
            }
            $stmt = Database::connection()->prepare(
                'INSERT INTO notification_logs (event_type, recipient_email, subject, entity_type, entity_id, status, error_summary)
                 VALUES (:ev, :to, :sub, :et, :eid, :st, :err)'
            );
            $stmt->execute([
                ':ev'  => substr((string)($meta['event_type'] ?? 'general'), 0, 80),
                ':to'  => substr($toEmail, 0, 254),
                ':sub' => substr($subject, 0, 220),
                ':et'  => isset($meta['entity_type']) ? substr((string)$meta['entity_type'], 0, 80) : null,
                ':eid' => isset($meta['entity_id']) ? substr((string)$meta['entity_id'], 0, 64) : null,
                ':st'  => $status,
                ':err' => $error !== null ? substr($error, 0, 255) : null,
            ]);
        } catch (\Throwable $e) {
            // Never fail caller if migration 002 hasn't run yet
        }
    }

    private static function writeLogMail(string $toEmail, string $subject, string $textBody): bool
    {
        $dir = APP_ROOT . '/storage/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $record = sprintf(
            "[%s] TO: %s | SUBJECT: %s\n%s\n---\n",
            gmdate('Y-m-d H:i:s'),
            $toEmail,
            $subject,
            $textBody
        );
        return @file_put_contents($dir . '/mail.log', $record, FILE_APPEND | LOCK_EX) !== false;
    }

    private static function sendViaResend(
        string $fromAddress,
        string $fromName,
        string $toEmail,
        string $subject,
        string $textBody,
        ?string $htmlBody,
        ?string $replyTo
    ): bool {
        $apiKey = (string)config('mail.resend_api_key', '');
        if ($apiKey === '' || !function_exists('curl_init')) {
            Logger::error('Resend API key missing or cURL unavailable');
            return false;
        }
        $payload = [
            'from'    => sprintf('%s <%s>', $fromName, $fromAddress),
            'to'      => [$toEmail],
            'subject' => $subject,
            'text'    => $textBody,
        ];
        if ($htmlBody !== null) {
            $payload['html'] = $htmlBody;
        }
        if ($replyTo !== null && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $payload['reply_to'] = $replyTo;
        }

        $ch = curl_init('https://api.resend.com/emails');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload),
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp === false || $code < 200 || $code >= 300) {
            Logger::error('Resend delivery failed', ['status' => $code, 'email' => $toEmail]);
            return false;
        }
        return true;
    }

    private static function sendViaSmtp(
        string $fromAddress,
        string $fromName,
        string $toEmail,
        string $subject,
        string $textBody,
        ?string $htmlBody,
        ?string $replyTo
    ): bool {
        $cfg = (array)config('mail.smtp', []);
        $host = (string)($cfg['host'] ?? '');
        $port = (int)($cfg['port'] ?? 465);
        $encryption = strtolower((string)($cfg['encryption'] ?? 'ssl'));
        $username = (string)($cfg['username'] ?? '');
        $password = (string)($cfg['password'] ?? '');
        $timeout = (int)($cfg['timeout'] ?? 15);

        if ($host === '' || $username === '' || $password === '') {
            Logger::error('SMTP credentials are not configured');
            return false;
        }

        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
                'allow_self_signed'=> false,
            ],
        ]);
        $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            Logger::error('SMTP connection failed', ['errno' => $errno]);
            return false;
        }

        stream_set_timeout($socket, $timeout);

        $read = static function () use ($socket): string {
            $resp = '';
            while (($line = fgets($socket, 515)) !== false) {
                $resp .= $line;
                if (strlen($line) >= 4 && $line[3] === ' ') {
                    break;
                }
            }
            return $resp;
        };

        $cmd = static function (string $command, int $expectCode) use ($socket, $read): bool {
            fwrite($socket, $command . "\r\n");
            $resp = $read();
            return str_starts_with(trim($resp), (string)$expectCode);
        };

        try {
            if (!str_starts_with(trim($read()), '220')) {
                fclose($socket);
                return false;
            }
            $ehloHost = parse_url((string)config('app.url', 'https://youthsatheart.org'), PHP_URL_HOST) ?: 'localhost';
            if (!$cmd("EHLO {$ehloHost}", 250)) {
                fclose($socket);
                return false;
            }
            if ($encryption === 'tls') {
                if (!$cmd('STARTTLS', 220)) {
                    fclose($socket);
                    return false;
                }
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    fclose($socket);
                    return false;
                }
                if (!$cmd("EHLO {$ehloHost}", 250)) {
                    fclose($socket);
                    return false;
                }
            }

            if (
                !$cmd('AUTH LOGIN', 334) ||
                !$cmd(base64_encode($username), 334) ||
                !$cmd(base64_encode($password), 235)
            ) {
                Logger::error('SMTP authentication failed');
                fclose($socket);
                return false;
            }

            if (
                !$cmd("MAIL FROM:<{$fromAddress}>", 250) ||
                !$cmd("RCPT TO:<{$toEmail}>", 250) ||
                !$cmd('DATA', 354)
            ) {
                fclose($socket);
                return false;
            }

            $boundary = '=_yah_' . bin2hex(random_bytes(12));
            $headers = [
                'Date: ' . date('r'),
                'From: ' . sprintf('=?UTF-8?B?%s?= <%s>', base64_encode($fromName), $fromAddress),
                'To: <' . $toEmail . '>',
                'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
                'MIME-Version: 1.0',
            ];
            if ($replyTo !== null && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $headers[] = 'Reply-To: <' . $replyTo . '>';
            }

            if ($htmlBody !== null) {
                $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
                $body = "--{$boundary}\r\n"
                    . "Content-Type: text/plain; charset=UTF-8\r\n"
                    . "Content-Transfer-Encoding: base64\r\n\r\n"
                    . chunk_split(base64_encode($textBody)) . "\r\n"
                    . "--{$boundary}\r\n"
                    . "Content-Type: text/html; charset=UTF-8\r\n"
                    . "Content-Transfer-Encoding: base64\r\n\r\n"
                    . chunk_split(base64_encode($htmlBody)) . "\r\n"
                    . "--{$boundary}--";
            } else {
                $headers[] = 'Content-Type: text/plain; charset=UTF-8';
                $headers[] = 'Content-Transfer-Encoding: base64';
                $body = chunk_split(base64_encode($textBody));
            }

            $message = implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.";
            $ok = $cmd($message, 250);
            fwrite($socket, "QUIT\r\n");
            fclose($socket);
            return $ok;
        } catch (\Throwable $e) {
            Logger::error('SMTP send exception', ['email' => $toEmail]);
            if (is_resource($socket)) {
                fclose($socket);
            }
            return false;
        }
    }
}
