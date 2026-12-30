<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Security;
use App\Core\View;
use App\Services\NewsletterService;

final class NewsletterController
{
    public static function subscribe(): void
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

        $result = NewsletterService::subscribe($input);
        View::json($result, (int)($result['status'] ?? 200));
    }

    public static function confirm(): void
    {
        $token = (string)($_GET['token'] ?? '');
        $res = NewsletterService::confirm($token);
        View::render('pages/newsletter-status', [
            'title'       => $res['title'] . ' | Youths at Heart Corporation',
            'description' => $res['message'],
            'robots'      => 'noindex, nofollow',
            'nav'         => '',
            'statusOk'    => (bool)$res['ok'],
            'heading'     => $res['title'],
            'body'        => $res['message'],
            'csrfToken'   => Security::csrfToken(),
        ]);
    }

    public static function unsubscribe(): void
    {
        $token = (string)($_GET['token'] ?? '');
        $res = NewsletterService::unsubscribe($token);
        View::render('pages/newsletter-status', [
            'title'       => $res['title'] . ' | Youths at Heart Corporation',
            'description' => $res['message'],
            'robots'      => 'noindex, nofollow',
            'nav'         => '',
            'statusOk'    => (bool)$res['ok'],
            'heading'     => $res['title'],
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
