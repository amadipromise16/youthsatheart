<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Core\Security;
use App\Core\Validator;
use App\Models\Subscriber;

final class NewsletterService
{
    /**
     * Handle public subscription with double opt-in, hashed tokens,
     * duplicate protection, rate limiting, and honest email-failure handling.
     */
    public static function subscribe(array $input): array
    {
        if (Security::honeypotTripped($input)) {
            return ['ok' => true, 'status' => 200, 'message' => 'Thank you. Please check your inbox if eligible.'];
        }

        if (!Security::checkRateLimit('newsletter_subscribe', 5, 900)) {
            return [
                'ok'      => false,
                'status'  => 429,
                'message' => 'Too many subscription attempts. Please wait a few minutes before trying again.',
            ];
        }

        $email = strtolower(trim((string)($input['email'] ?? '')));
        $validator = (new Validator())
            ->email('email', $email, true)
            ->accepted('consent', $input['consent'] ?? false, 'Please confirm your consent before subscribing.');

        if ($validator->fails()) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Please review the highlighted fields.',
                'errors'  => $validator->errors(),
            ];
        }

        try {
            $existing = Subscriber::findByEmail($email);
            if ($existing && $existing['status'] === 'subscribed') {
                return [
                    'ok'      => true,
                    'status'  => 200,
                    'already' => true,
                    'message' => 'This email address is already subscribed to Youths at Heart Corporation updates.',
                ];
            }

            $doubleOptIn = (bool)config('app.newsletter_double_opt_in', true);
            $ttlHours = max(1, (int)config('app.newsletter_token_ttl_hours', 48));
            $rawConfirmToken = Security::generateToken(32);
            $rawUnsubToken = Security::generateToken(32);
            $confirmHash = $doubleOptIn ? Security::hashToken($rawConfirmToken) : null;
            $confirmExpires = $doubleOptIn ? gmdate('Y-m-d H:i:s', time() + ($ttlHours * 3600)) : null;
            $unsubHash = Security::hashToken($rawUnsubToken);
            $ipHash = Security::hashIp();

            $confirmUrl = app_url('newsletter/confirm?token=' . urlencode($rawConfirmToken));
            $unsubUrl = app_url('newsletter/unsubscribe?token=' . urlencode($rawUnsubToken));

            // Transaction rolls back cleanly if confirmation email delivery fails under double opt-in
            $mailSent = Database::transaction(static function (\PDO $pdo) use (
                $existing,
                $email,
                $doubleOptIn,
                $confirmHash,
                $confirmExpires,
                $unsubHash,
                $ipHash,
                $confirmUrl,
                $unsubUrl
            ): bool {
                $status = $doubleOptIn ? 'pending' : 'subscribed';
                $confirmedAt = $doubleOptIn ? null : gmdate('Y-m-d H:i:s');

                if ($existing) {
                    $stmt = $pdo->prepare(
                        'UPDATE newsletter_subscribers
                         SET status = :status, consent_given = 1, consent_ip_hash = :ip,
                             confirm_token_hash = :ch, confirm_expires_at = :ce,
                             unsubscribe_token_hash = :uh, confirmed_at = :ca, unsubscribed_at = NULL
                         WHERE id = :id'
                    );
                    $stmt->execute([
                        ':status' => $status,
                        ':ip'     => $ipHash,
                        ':ch'     => $confirmHash,
                        ':ce'     => $confirmExpires,
                        ':uh'     => $unsubHash,
                        ':ca'     => $confirmedAt,
                        ':id'     => $existing['id'],
                    ]);
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO newsletter_subscribers
                         (email, status, consent_given, consent_ip_hash, confirm_token_hash, confirm_expires_at, unsubscribe_token_hash, confirmed_at)
                         VALUES (:email, :status, 1, :ip, :ch, :ce, :uh, :ca)'
                    );
                    $stmt->execute([
                        ':email'  => $email,
                        ':status' => $status,
                        ':ip'     => $ipHash,
                        ':ch'     => $confirmHash,
                        ':ce'     => $confirmExpires,
                        ':uh'     => $unsubHash,
                        ':ca'     => $confirmedAt,
                    ]);
                }

                if ($doubleOptIn) {
                    $text = "Hello,\n\n"
                        . "Thank you for requesting updates from Youths at Heart Corporation.\n\n"
                        . "Please confirm your email address by opening the link below within 48 hours:\n"
                        . "{$confirmUrl}\n\n"
                        . "If you did not request this subscription, you can ignore this email or unsubscribe anytime:\n"
                        . "{$unsubUrl}\n\n"
                        . "Youths at Heart Corporation\nDallas–Fort Worth, Texas\ninfo@youthsatheart.org";
                    $html = '<p>Hello,</p>'
                        . '<p>Thank you for requesting updates from <strong>Youths at Heart Corporation</strong>.</p>'
                        . '<p><a href="' . e($confirmUrl) . '" style="display:inline-block;padding:12px 22px;background:#0f2442;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:700;">Confirm Your Subscription</a></p>'
                        . '<p style="font-size:13px;color:#555;">This link expires in 48 hours. If you did not request this, you can safely ignore this message or <a href="' . e($unsubUrl) . '">unsubscribe here</a>.</p>';

                    $sent = MailService::send(
                        $email,
                        'Please confirm your subscription — Youths at Heart Corporation',
                        $text,
                        $html
                    );
                    if (!$sent) {
                        throw new \RuntimeException('MAIL_DELIVERY_FAILED');
                    }
                    return true;
                }

                // Single opt-in welcome email with unsubscribe link
                MailService::send(
                    $email,
                    'Welcome to Youths at Heart Corporation updates',
                    "Thank you for subscribing to Youths at Heart Corporation updates.\n\nUnsubscribe anytime: {$unsubUrl}"
                );
                return true;
            });

            if (!$mailSent) {
                return [
                    'ok'      => false,
                    'status'  => 503,
                    'message' => 'We could not send your confirmation email right now. Please try again shortly or email info@youthsatheart.org.',
                ];
            }

            Logger::info('Newsletter subscription processed', ['email' => $email, 'double_opt_in' => $doubleOptIn]);

            // Notify administrator inbox (best-effort; never rolls back saved subscriber)
            $notifyEmail = (string)config('app.admin_notification_email', (string)config('app.org_email', 'youthatheart@gmail.com'));
            $adminNotified = MailService::send(
                $notifyEmail,
                '[Newsletter] New subscriber — Youths at Heart',
                "A new newsletter subscription was recorded (" . ($doubleOptIn ? 'pending confirmation' : 'subscribed') . ").\n\nEmail: {$email}\nDashboard: " . app_url('admin/subscribers'),
                null,
                null,
                ['event_type' => 'new_subscriber_admin', 'entity_type' => 'subscribers']
            );

            return [
                'ok'                  => true,
                'status'              => 200,
                'notification_status' => $adminNotified ? 'sent' : 'failed',
                'message'             => $doubleOptIn
                    ? 'Please check your inbox and click the confirmation link we just sent to complete your subscription.'
                    : 'Thank you. Your email address has been subscribed to Youths at Heart Corporation updates.',
            ];
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'MAIL_DELIVERY_FAILED') {
                return [
                    'ok'      => false,
                    'status'  => 503,
                    'message' => 'We could not deliver the confirmation email right now because the mail server is unavailable. Your subscription was not finalized—please try again later or email info@youthsatheart.org.',
                ];
            }
            Logger::error('Newsletter runtime error', ['email' => $email]);
            return [
                'ok'      => false,
                'status'  => 500,
                'message' => 'We were unable to process your subscription right now. Please try again later.',
            ];
        } catch (\Throwable $e) {
            Logger::error('Newsletter unexpected error', ['email' => $email]);
            return [
                'ok'      => false,
                'status'  => 500,
                'message' => 'We were unable to process your subscription right now. Please try again later.',
            ];
        }
    }

    public static function confirm(string $rawToken): array
    {
        $rawToken = trim($rawToken);
        if ($rawToken === '' || strlen($rawToken) < 20) {
            return ['ok' => false, 'title' => 'Invalid confirmation link', 'message' => 'This confirmation link is incomplete or invalid.'];
        }

        $hash = Security::hashToken($rawToken);
        $sub = Subscriber::findByConfirmTokenHash($hash);
        if (!$sub) {
            return ['ok' => false, 'title' => 'Confirmation link not found', 'message' => 'This confirmation link has already been used or is no longer valid.'];
        }

        if (!empty($sub['confirm_expires_at']) && strtotime((string)$sub['confirm_expires_at']) < time()) {
            return ['ok' => false, 'title' => 'Confirmation link expired', 'message' => 'This confirmation link has expired. Please submit your email again on our homepage to receive a fresh confirmation link.'];
        }

        $stmt = Database::connection()->prepare(
            "UPDATE newsletter_subscribers
             SET status = 'subscribed', confirm_token_hash = NULL, confirm_expires_at = NULL,
                 confirmed_at = CURRENT_TIMESTAMP, unsubscribed_at = NULL
             WHERE id = :id"
        );
        $stmt->execute([':id' => $sub['id']]);
        Logger::info('Newsletter subscriber confirmed', ['email' => (string)$sub['email']]);

        return [
            'ok'      => true,
            'title'   => 'Subscription confirmed',
            'message' => 'Thank you! Your email address is now confirmed for Youths at Heart Corporation program and event announcements.',
        ];
    }

    public static function unsubscribe(string $rawToken): array
    {
        $rawToken = trim($rawToken);
        if ($rawToken === '' || strlen($rawToken) < 20) {
            return ['ok' => false, 'title' => 'Invalid unsubscribe link', 'message' => 'This unsubscribe link is incomplete or invalid.'];
        }

        $hash = Security::hashToken($rawToken);
        $sub = Subscriber::findByUnsubscribeTokenHash($hash);
        if (!$sub) {
            return ['ok' => false, 'title' => 'Unsubscribe link unavailable', 'message' => 'This unsubscribe link has already been used or is no longer valid.'];
        }

        // Revoke old tokens cleanly by rotating unsubscribe token hash
        $newTokenHash = Security::hashToken(Security::generateToken(32));
        $stmt = Database::connection()->prepare(
            "UPDATE newsletter_subscribers
             SET status = 'unsubscribed', confirm_token_hash = NULL, confirm_expires_at = NULL,
                 unsubscribe_token_hash = :nh, unsubscribed_at = CURRENT_TIMESTAMP
             WHERE id = :id"
        );
        $stmt->execute([':nh' => $newTokenHash, ':id' => $sub['id']]);
        Logger::info('Newsletter subscriber unsubscribed', ['email' => (string)$sub['email']]);

        return [
            'ok'      => true,
            'title'   => 'You have been unsubscribed',
            'message' => 'Your email address has been removed from Youths at Heart Corporation newsletter announcements. You may re-subscribe anytime if you change your mind.',
        ];
    }
}
