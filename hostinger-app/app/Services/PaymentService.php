<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Logger;
use App\Core\Security;

/**
 * Payment Service Scaffold (Paystack / Flutterwave).
 * Disabled by default until authorized credentials are supplied in .env.
 * Never collects raw card numbers or CVVs; verifies transactions strictly server-side.
 */
final class PaymentService
{
    public static function isEnabled(): bool
    {
        if (!(bool)config('payments.enabled', false)) {
            return false;
        }
        $provider = self::provider();
        $secret = (string)config("payments.{$provider}.secret_key", '');
        $public = (string)config("payments.{$provider}.public_key", '');
        return $secret !== '' && $public !== '';
    }

    public static function provider(): string
    {
        $p = strtolower((string)config('payments.provider', 'paystack'));
        return in_array($p, ['paystack', 'flutterwave'], true) ? $p : 'paystack';
    }

    public static function initializeDonation(string $donorName, string $donorEmail, int $amountMinor): array
    {
        if (!self::isEnabled()) {
            return [
                'ok'      => false,
                'status'  => 503,
                'message' => 'Online payment processing is not yet enabled. Please submit a donation inquiry so our team can share verified giving instructions.',
            ];
        }

        if ($amountMinor < 100 || $amountMinor > 100000000) {
            return ['ok' => false, 'status' => 422, 'message' => 'Please enter a valid donation amount.'];
        }

        $provider = self::provider();
        $currency = strtoupper((string)config('payments.currency', 'USD'));
        $reference = 'YAH-' . gmdate('YmdHis') . '-' . strtoupper(substr(Security::generateToken(6), 0, 8));
        $callbackUrl = app_url('donate/verify?provider=' . urlencode($provider) . '&reference=' . urlencode($reference));

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO donations (provider, reference, donor_name, donor_email, amount_minor, currency, status)
             VALUES (:p, :ref, :name, :email, :amt, :cur, \'initialized\')'
        );
        $stmt->execute([
            ':p'     => $provider,
            ':ref'   => $reference,
            ':name'  => $donorName,
            ':email' => $donorEmail,
            ':amt'   => $amountMinor,
            ':cur'   => $currency,
        ]);

        if ($provider === 'paystack') {
            $secret = (string)config('payments.paystack.secret_key');
            $resp = self::postJson('https://api.paystack.co/transaction/initialize', [
                'email'        => $donorEmail,
                'amount'       => $amountMinor,
                'currency'     => $currency,
                'reference'    => $reference,
                'callback_url' => $callbackUrl,
                'metadata'     => ['donor_name' => $donorName],
            ], $secret);

            if (!empty($resp['status']) && !empty($resp['data']['authorization_url'])) {
                return [
                    'ok'                => true,
                    'status'            => 200,
                    'reference'         => $reference,
                    'authorization_url' => (string)$resp['data']['authorization_url'],
                ];
            }
        } elseif ($provider === 'flutterwave') {
            $secret = (string)config('payments.flutterwave.secret_key');
            $resp = self::postJson('https://api.flutterwave.com/v3/payments', [
                'tx_ref'       => $reference,
                'amount'       => round($amountMinor / 100, 2),
                'currency'     => $currency,
                'redirect_url' => $callbackUrl,
                'customer'     => ['email' => $donorEmail, 'name' => $donorName],
                'customizations' => ['title' => 'Youths at Heart Corporation'],
            ], $secret);

            if (($resp['status'] ?? '') === 'success' && !empty($resp['data']['link'])) {
                return [
                    'ok'                => true,
                    'status'            => 200,
                    'reference'         => $reference,
                    'authorization_url' => (string)$resp['data']['link'],
                ];
            }
        }

        Logger::error('Payment initialization failed', ['provider' => $provider, 'reference' => $reference]);
        return [
            'ok'      => false,
            'status'  => 502,
            'message' => 'Could not initiate payment with the payment provider right now. No charge was processed.',
        ];
    }

    /**
     * Strictly server-side verification with idempotency protection.
     */
    public static function verifyTransaction(string $provider, string $reference, ?string $transactionId = null): array
    {
        if (!self::isEnabled()) {
            return ['ok' => false, 'message' => 'Online payment processing is not configured.'];
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM donations WHERE reference = :ref LIMIT 1');
        $stmt->execute([':ref' => $reference]);
        $record = $stmt->fetch();
        if (!$record) {
            return ['ok' => false, 'message' => 'Transaction reference not found.'];
        }

        // Idempotency: already verified cleanly
        if ($record['status'] === 'verified') {
            return ['ok' => true, 'message' => 'This donation was already verified. Thank you for your support.', 'reference' => $reference];
        }

        $verified = false;
        $payload = [];

        if ($provider === 'paystack') {
            $secret = (string)config('payments.paystack.secret_key');
            $payload = self::getJson('https://api.paystack.co/transaction/verify/' . rawurlencode($reference), $secret);
            $data = $payload['data'] ?? [];
            $verified = !empty($payload['status'])
                && ($data['status'] ?? '') === 'success'
                && (int)($data['amount'] ?? 0) === (int)$record['amount_minor']
                && strtoupper((string)($data['currency'] ?? '')) === strtoupper((string)$record['currency']);
        } elseif ($provider === 'flutterwave' && $transactionId !== null && ctype_digit($transactionId)) {
            $secret = (string)config('payments.flutterwave.secret_key');
            $payload = self::getJson('https://api.flutterwave.com/v3/transactions/' . $transactionId . '/verify', $secret);
            $data = $payload['data'] ?? [];
            $expectedMajor = round(((int)$record['amount_minor']) / 100, 2);
            $verified = ($payload['status'] ?? '') === 'success'
                && ($data['status'] ?? '') === 'successful'
                && ($data['tx_ref'] ?? '') === $reference
                && abs((float)($data['amount'] ?? 0) - $expectedMajor) < 0.01
                && strtoupper((string)($data['currency'] ?? '')) === strtoupper((string)$record['currency']);
        }

        $newStatus = $verified ? 'verified' : 'failed';
        $upd = $pdo->prepare(
            'UPDATE donations SET status = :s, verified_at = :va, provider_payload_json = :pj WHERE id = :id AND status = \'initialized\''
        );
        $upd->execute([
            ':s'  => $newStatus,
            ':va' => $verified ? gmdate('Y-m-d H:i:s') : null,
            ':pj' => json_encode(['status' => $payload['status'] ?? null, 'reference' => $reference]),
            ':id' => $record['id'],
        ]);

        if (!$verified) {
            Logger::warning('Donation verification failed', ['reference' => $reference, 'provider' => $provider]);
            return ['ok' => false, 'message' => 'We could not confirm this payment with the provider. Please check your payment confirmation or contact info@youthsatheart.org.'];
        }

        return ['ok' => true, 'message' => 'Thank you! Your contribution has been verified (Reference: ' . $reference . ').', 'reference' => $reference];
    }

    private static function postJson(string $url, array $data, string $secretKey): array
    {
        if (!function_exists('curl_init')) {
            return [];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $secretKey,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS     => json_encode($data),
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($decoded) ? $decoded : [];
    }

    private static function getJson(string $url, string $secretKey): array
    {
        if (!function_exists('curl_init')) {
            return [];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $secretKey],
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($decoded) ? $decoded : [];
    }
}
