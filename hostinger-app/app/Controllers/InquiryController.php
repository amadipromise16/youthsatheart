<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Security;
use App\Core\View;
use App\Services\InquiryService;
use App\Services\PaymentService;

final class InquiryController
{
    public static function handle(): void
    {
        $corsAllowed = Security::applyPublicCors();
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method === 'OPTIONS') {
            http_response_code(204);
            return;
        }
        if ($method !== 'POST') {
            View::json(['ok' => false, 'message' => 'Method not allowed.'], 405);
            return;
        }

        $input = self::readInput();
        if (!$corsAllowed) {
            $csrf = (string)($input['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
            if (!Security::verifyCsrf($csrf)) {
                View::json(['ok' => false, 'message' => 'Security session expired. Please refresh the page and try again.'], 403);
                return;
            }
        }

        $rawType = strtolower(trim((string)($input['inquiry_type'] ?? 'contact')));
        $aliases = [
            'program-registration' => 'program',
            'event-inquiry'        => 'event',
            'donation-inquiry'     => 'donation',
        ];
        $type = $aliases[$rawType] ?? $rawType;
        $result = InquiryService::submit($type, $input);
        View::json($result, (int)($result['status'] ?? 200));
    }

    public static function initializeDonation(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            View::json(['ok' => false, 'message' => 'Method not allowed.'], 405);
            return;
        }

        $input = self::readInput();
        $csrf = (string)($input['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!Security::verifyCsrf($csrf)) {
            View::json(['ok' => false, 'message' => 'Security session expired. Please refresh the page.'], 403);
            return;
        }

        if (!Security::checkRateLimit('donation_init', 6, 900)) {
            View::json(['ok' => false, 'message' => 'Too many payment attempts. Please wait a few minutes.'], 429);
            return;
        }

        $name = trim((string)($input['name'] ?? ''));
        $email = strtolower(trim((string)($input['email'] ?? '')));
        $amountMajor = (float)($input['amount'] ?? 0);
        if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || $amountMajor < 1) {
            View::json(['ok' => false, 'message' => 'Please enter your name, valid email address, and contribution amount.'], 422);
            return;
        }

        $result = PaymentService::initializeDonation($name, $email, (int)round($amountMajor * 100));
        View::json($result, (int)($result['status'] ?? 200));
    }

    public static function verifyDonation(): void
    {
        $provider = strtolower(trim((string)($_GET['provider'] ?? '')));
        $reference = trim((string)($_GET['reference'] ?? $_GET['tx_ref'] ?? ''));
        $txId = isset($_GET['transaction_id']) ? trim((string)$_GET['transaction_id']) : null;
        $res = PaymentService::verifyTransaction($provider, $reference, $txId);

        View::render('pages/newsletter-status', [
            'title'       => ($res['ok'] ? 'Contribution Verified' : 'Payment Verification Status') . ' | Youths at Heart Corporation',
            'description' => $res['message'],
            'robots'      => 'noindex, nofollow',
            'nav'         => 'donate',
            'statusOk'    => (bool)$res['ok'],
            'heading'     => $res['ok'] ? 'Thank You for Supporting Our Youth' : 'Payment Not Confirmed',
            'body'        => $res['message'],
            'csrfToken'   => Security::csrfToken(),
        ]);
    }

    private static function readInput(): array
    {
        $contentType = (string)($_SERVER['CONTENT_TYPE'] ?? '');
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            return is_array($decoded) ? $decoded : [];
        }
        return $_POST;
    }
}
