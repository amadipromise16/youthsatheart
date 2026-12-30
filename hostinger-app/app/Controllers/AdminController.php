<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Logger;
use App\Core\Security;
use App\Core\View;
use App\Models\AdminUser;
use App\Models\Event;
use App\Models\Inquiry;
use App\Models\Subscriber;
use App\Services\MailService;

final class AdminController
{
    public static function dispatch(string $subpath): void
    {
        Security::startSecureSession();
        header('X-Robots-Tag: noindex, nofollow, noarchive');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $subpath = trim($subpath, '/');

        if ($subpath === 'login') {
            self::login();
            return;
        }
        if ($subpath === 'forgot-password') {
            self::forgotPassword();
            return;
        }
        if ($subpath === 'reset-password') {
            self::resetPassword();
            return;
        }
        if ($subpath === 'logout') {
            self::logout();
            return;
        }

        $admin = self::requireAuth();
        if (!$admin) {
            header('Location: ' . app_url('admin/login'), true, 302);
            exit;
        }

        match ($subpath) {
            '', 'dashboard'          => self::dashboard($admin),
            'inquiries'              => self::inquiries($admin),
            'inquiries/export.csv'   => self::exportInquiries($admin),
            'subscribers'            => self::subscribers($admin),
            'subscribers/export.csv' => self::exportSubscribers($admin),
            'events'                 => self::events($admin),
            'audit'                  => self::audit($admin),
            'account'                => self::account($admin),
            default                  => self::dashboard($admin),
        };
    }

    private static function requireAuth(): ?array
    {
        $uid = (int)($_SESSION['_admin_id'] ?? 0);
        if ($uid <= 0) {
            return null;
        }
        // Session idle timeout: 2 hours; absolute timeout: 8 hours
        $now = time();
        $lastActive = (int)($_SESSION['_admin_last_active'] ?? 0);
        $startedAt = (int)($_SESSION['_admin_started_at'] ?? 0);
        if (($lastActive > 0 && ($now - $lastActive) > 7200) || ($startedAt > 0 && ($now - $startedAt) > 28800)) {
            self::clearSession();
            return null;
        }
        try {
            $admin = AdminUser::findById($uid);
            if (!$admin || empty($admin['is_active'])) {
                self::clearSession();
                return null;
            }
            $sessVer = (int)($_SESSION['_admin_session_version'] ?? 0);
            $dbVer = (int)($admin['session_version'] ?? 1);
            if ($sessVer > 0 && $sessVer !== $dbVer) {
                // Password was changed or reset on another session -> revoke this session
                self::clearSession();
                return null;
            }
            $_SESSION['_admin_last_active'] = $now;
            return $admin;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private static function clearSession(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            session_destroy();
        }
    }

    private static function login(): void
    {
        if (self::requireAuth()) {
            header('Location: ' . app_url('admin/dashboard'), true, 302);
            exit;
        }

        $error = null;
        $noticeCode = (string)($_GET['notice'] ?? '');
        $notice = match ($noticeCode) {
            'logged_out' => 'You have been signed out securely.',
            'pw_reset'   => 'Your password has been reset. Sign in with your new password.',
            default      => null,
        };

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $csrf = (string)($_POST['_csrf'] ?? '');
            if (!Security::verifyCsrf($csrf)) {
                $error = 'Session expired. Please reload and try again.';
            } elseif (!Security::checkRateLimit('admin_login', 8, 900)) {
                $error = 'Too many login attempts from this network. Please wait 15 minutes.';
            } else {
                $email = strtolower(trim((string)($_POST['email'] ?? '')));
                $password = (string)($_POST['password'] ?? '');
                try {
                    $user = AdminUser::findByEmail($email);
                    $locked = $user && !empty($user['locked_until']) && strtotime((string)$user['locked_until']) > time();

                    if ($locked) {
                        $error = 'This account is temporarily locked due to repeated failed attempts. Please try again in 15 minutes.';
                    } elseif ($user && !empty($user['is_active']) && Security::verifyPassword($password, (string)$user['password_hash'])) {
                        Security::regenerateSession();
                        $_SESSION['_admin_id'] = (int)$user['id'];
                        $_SESSION['_admin_role'] = (string)$user['role'];
                        $_SESSION['_admin_session_version'] = (int)($user['session_version'] ?? 1);
                        $_SESSION['_admin_started_at'] = time();
                        $_SESSION['_admin_last_active'] = time();
                        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
                        AdminUser::recordSuccessfulLogin((int)$user['id']);
                        AdminUser::audit((int)$user['id'], 'admin_login_success', 'admin_user', (int)$user['id'], Security::hashIp());
                        header('Location: ' . app_url('admin/dashboard'), true, 302);
                        exit;
                    } else {
                        if ($user) {
                            AdminUser::recordFailedLogin((int)$user['id'], (int)$user['failed_login_attempts']);
                            AdminUser::audit((int)$user['id'], 'admin_login_failed', 'admin_user', (int)$user['id'], Security::hashIp());
                        }
                        $error = 'Invalid email address or password.';
                    }
                } catch (\Throwable $e) {
                    Logger::error('Admin login error');
                    $error = 'Authentication service is unavailable. Verify database configuration.';
                }
            }
        }

        View::render('admin/login', [
            'title'     => 'Administrator Sign In | Youths at Heart Corporation',
            'error'     => $error,
            'notice'    => $notice,
            'csrfToken' => Security::csrfToken(),
        ], '');
    }

    private static function forgotPassword(): void
    {
        $error = null;
        $sentMessage = null;
        $genericReply = 'If an account matches the supplied email address, password-reset instructions will be sent.';

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $csrf = (string)($_POST['_csrf'] ?? '');
            if (!Security::verifyCsrf($csrf)) {
                $error = 'Session expired. Please reload and try again.';
            } elseif (!Security::checkRateLimit('admin_forgot_password', 5, 900)) {
                $error = 'Too many password-reset requests from this network. Please wait 15 minutes before trying again.';
            } else {
                $email = strtolower(trim((string)($_POST['email'] ?? '')));
                if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                    $error = 'Please enter a valid administrator email address.';
                } else {
                    try {
                        $user = AdminUser::findByEmail($email);
                        if ($user && !empty($user['is_active'])) {
                            $ttlMinutes = (int)config('app.password_reset_ttl_minutes', 30);
                            $rawToken = Security::generateToken(32);
                            $tokenHash = Security::hashToken($rawToken);
                            $expiresAt = gmdate('Y-m-d H:i:s', time() + ($ttlMinutes * 60));

                            AdminUser::createResetToken((int)$user['id'], $tokenHash, $expiresAt, Security::hashIp());
                            AdminUser::audit((int)$user['id'], 'admin_password_reset_requested', 'admin_user', (int)$user['id'], Security::hashIp());

                            $resetUrl = app_url('admin/reset-password?token=' . urlencode($rawToken));
                            $text = "Hello {$user['name']},\n\n"
                                . "A password reset was requested for your Youths at Heart Corporation administrator account.\n\n"
                                . "Open the single-use link below within {$ttlMinutes} minutes to choose a new password:\n"
                                . "{$resetUrl}\n\n"
                                . "If you did not request this reset, you can safely ignore this message—your current password has not been changed.";
                            $html = '<p>Hello ' . e((string)$user['name']) . ',</p>'
                                . '<p>A password reset was requested for your <strong>Youths at Heart Corporation</strong> administrator account.</p>'
                                . '<p><a href="' . e($resetUrl) . '" style="display:inline-block;padding:12px 22px;background:#0f2442;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:700;">Reset Administrator Password</a></p>'
                                . '<p style="font-size:13px;color:#526377;">This single-use link expires in ' . $ttlMinutes . ' minutes. If you did not request a reset, you can safely ignore this email.</p>';

                            MailService::send(
                                (string)$user['email'],
                                'Password Reset Request — Youths at Heart Admin',
                                $text,
                                $html,
                                null,
                                ['event_type' => 'admin_password_reset_link', 'entity_type' => 'admin_user', 'entity_id' => (string)$user['id']]
                            );
                        }
                        // Never reveal whether an arbitrary email belongs to an administrator
                        $sentMessage = $genericReply;
                    } catch (\Throwable $e) {
                        Logger::error('Forgot password error');
                        $error = 'Unable to process recovery request right now. Please try again later.';
                    }
                }
            }
        }

        View::render('admin/forgot-password', [
            'title'       => 'Forgot Password | Youths at Heart Admin',
            'error'       => $error,
            'sentMessage' => $sentMessage,
            'csrfToken'   => Security::csrfToken(),
        ], '');
    }

    private static function resetPassword(): void
    {
        $error = null;
        $done = false;
        $rawToken = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
        $tokenRow = ($rawToken !== '' && strlen($rawToken) >= 32)
            ? AdminUser::findValidResetToken(Security::hashToken($rawToken))
            : null;
        $tokenValid = $tokenRow !== null;

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $csrf = (string)($_POST['_csrf'] ?? '');
            if (!Security::verifyCsrf($csrf)) {
                $error = 'Session expired. Please reload the link from your email and try again.';
            } elseif (!Security::checkRateLimit('admin_reset_password', 8, 900)) {
                $error = 'Too many password-reset attempts. Please wait 15 minutes.';
            } elseif (!$tokenValid || !$tokenRow) {
                $error = 'This password-reset link is invalid, expired, or has already been used. Please request a new link.';
            } else {
                $newPass = (string)($_POST['new_password'] ?? '');
                $confirm = (string)($_POST['confirm_password'] ?? '');
                $strength = Security::validatePasswordStrength($newPass);
                if (!$strength['ok']) {
                    $error = implode(' ', $strength['errors']);
                } elseif (!hash_equals($newPass, $confirm)) {
                    $error = 'New password and confirmation do not match.';
                } else {
                    try {
                        $adminId = (int)$tokenRow['admin_user_id'];
                        AdminUser::updatePassword($adminId, Security::hashPassword($newPass));
                        AdminUser::markResetTokenUsed((int)$tokenRow['token_id']);
                        AdminUser::audit($adminId, 'admin_password_reset_completed', 'admin_user', $adminId, Security::hashIp());

                        // Destroy any existing session and do NOT auto-login
                        self::clearSession();

                        // Send security notification email (NEVER includes any password or reset token!)
                        $nowUtc = gmdate('Y-m-d H:i:s') . ' UTC';
                        MailService::send(
                            (string)$tokenRow['email'],
                            'Security Notice: Your Youths at Heart admin password was reset',
                            "Hello {$tokenRow['name']},\n\n"
                            . "Your Youths at Heart Corporation administrator password was successfully reset on {$nowUtc}.\n"
                            . "All active administrator sessions have been signed out automatically.\n\n"
                            . "If you performed this reset, you may now sign in with your new password at:\n"
                            . app_url('admin/login') . "\n\n"
                            . "If you did NOT authorize this reset, request a new reset immediately or contact your system administrator.",
                            null,
                            null,
                            ['event_type' => 'admin_password_reset_alert', 'entity_type' => 'admin_user', 'entity_id' => (string)$adminId]
                        );

                        $done = true;
                        $tokenValid = false;
                    } catch (\Throwable $e) {
                        Logger::error('Password reset execution failed');
                        $error = 'Could not update your password right now. Please try again.';
                    }
                }
            }
        } elseif (!$tokenValid) {
            $error = 'This password-reset link is invalid, expired, or has already been used.';
        }

        View::render('admin/reset-password', [
            'title'      => 'Reset Password | Youths at Heart Admin',
            'token'      => $rawToken,
            'tokenValid' => $tokenValid,
            'done'       => $done,
            'error'      => $error,
            'csrfToken'  => Security::csrfToken(),
        ], '');
    }

    private static function logout(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && Security::verifyCsrf((string)($_POST['_csrf'] ?? ''))) {
            $uid = (int)($_SESSION['_admin_id'] ?? 0);
            if ($uid > 0) {
                AdminUser::audit($uid, 'admin_logout', 'admin_user', $uid, Security::hashIp());
            }
            self::clearSession();
        }
        header('Location: ' . app_url('admin/login?notice=logged_out'), true, 302);
        exit;
    }

    private static function dashboard(array $admin): void
    {
        $subCounts = Subscriber::countByStatus();
        $typeCounts = Inquiry::countsByType();
        View::render('admin/dashboard', [
            'title'           => 'Dashboard',
            'activeTab'       => 'dashboard',
            'admin'           => $admin,
            'csrfToken'       => Security::csrfToken(),
            'newInquiries'    => Inquiry::countNew(),
            'totalInquiries'  => Inquiry::countTotal(),
            'typeCounts'      => $typeCounts,
            'subCounts'       => $subCounts,
            'recentInquiries' => Inquiry::listAll(null, null, 10),
            'eventsCount'     => count(Event::listAll()),
        ], 'layouts/admin');
    }

    private static function inquiries(array $admin): void
    {
        $flash = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (Security::verifyCsrf((string)($_POST['_csrf'] ?? ''))) {
                $action = (string)($_POST['action'] ?? 'update');
                $id = (int)($_POST['id'] ?? 0);
                if ($action === 'delete' && $id > 0) {
                    if (Inquiry::deleteById($id)) {
                        AdminUser::audit((int)$admin['id'], 'inquiry_deleted', 'inquiry', $id, Security::hashIp());
                        $flash = ['type' => 'ok', 'text' => "Record #{$id} permanently deleted."];
                    } else {
                        $flash = ['type' => 'err', 'text' => 'Record could not be found.'];
                    }
                } else {
                    $status = (string)($_POST['status'] ?? '');
                    $notes = trim((string)($_POST['admin_notes'] ?? ''));
                    if ($id > 0 && Inquiry::updateStatus($id, $status, $notes !== '' ? $notes : null)) {
                        AdminUser::audit((int)$admin['id'], 'inquiry_updated', 'inquiry', $id, Security::hashIp(), ['status' => $status]);
                        $flash = ['type' => 'ok', 'text' => "Record #{$id} updated."];
                    }
                }
            }
        }

        $filterType = isset($_GET['type']) && $_GET['type'] !== '' ? (string)$_GET['type'] : null;
        $filterStatus = isset($_GET['status']) && $_GET['status'] !== '' ? (string)$_GET['status'] : null;
        $search = trim((string)($_GET['search'] ?? ''));
        $sort = strtolower((string)($_GET['sort'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        View::render('admin/inquiries', [
            'title'        => 'Inquiries & Applications',
            'activeTab'    => 'inquiries',
            'admin'        => $admin,
            'csrfToken'    => Security::csrfToken(),
            'inquiries'    => Inquiry::listAll($filterType, $filterStatus, 200, $search, $sort),
            'filterType'   => $filterType,
            'filterStatus' => $filterStatus,
            'search'       => $search,
            'sort'         => $sort,
            'flash'        => $flash,
        ], 'layouts/admin');
    }

    private static function exportInquiries(array $admin): void
    {
        $filterType = isset($_GET['type']) && $_GET['type'] !== '' ? (string)$_GET['type'] : null;
        $rows = Inquiry::listAll($filterType, null, 500);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="youthsatheart-inquiries' . ($filterType ? '-' . preg_replace('/[^a-z0-9_-]/i', '', $filterType) : '') . '.csv"');
        $cols = ['id', 'inquiry_type', 'full_name', 'email', 'phone', 'organization', 'subject', 'message', 'status', 'admin_notes', 'created_at'];
        echo implode(',', array_map([Security::class, 'csvCell'], $cols)) . "\r\n";
        foreach ($rows as $row) {
            $line = [];
            foreach ($cols as $c) {
                $line[] = Security::csvCell($row[$c] ?? '');
            }
            echo implode(',', $line) . "\r\n";
        }
        AdminUser::audit((int)$admin['id'], 'inquiries_exported', 'inquiry', null, Security::hashIp(), ['type' => $filterType]);
    }

    private static function subscribers(array $admin): void
    {
        $flash = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (Security::verifyCsrf((string)($_POST['_csrf'] ?? ''))) {
                $action = (string)($_POST['action'] ?? 'update');
                $id = (int)($_POST['id'] ?? 0);
                if ($action === 'delete' && $id > 0) {
                    if (Subscriber::deleteById($id)) {
                        AdminUser::audit((int)$admin['id'], 'subscriber_deleted', 'subscriber', $id, Security::hashIp());
                        $flash = ['type' => 'ok', 'text' => 'Subscriber deleted permanently.'];
                    }
                } else {
                    $status = (string)($_POST['status'] ?? '');
                    if ($id > 0 && Subscriber::updateStatus($id, $status)) {
                        AdminUser::audit((int)$admin['id'], 'subscriber_updated', 'subscriber', $id, Security::hashIp(), ['status' => $status]);
                        $flash = ['type' => 'ok', 'text' => 'Subscriber status updated.'];
                    }
                }
            }
        }

        $filterStatus = isset($_GET['status']) && $_GET['status'] !== '' ? (string)$_GET['status'] : null;
        $search = trim((string)($_GET['search'] ?? ''));
        $sort = strtolower((string)($_GET['sort'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        View::render('admin/subscribers', [
            'title'        => 'Newsletter Subscribers',
            'activeTab'    => 'subscribers',
            'admin'        => $admin,
            'csrfToken'    => Security::csrfToken(),
            'subCounts'    => Subscriber::countByStatus(),
            'subscribers'  => Subscriber::listAll($filterStatus, 300, $search, $sort),
            'filterStatus' => $filterStatus,
            'search'       => $search,
            'sort'         => $sort,
            'flash'        => $flash,
        ], 'layouts/admin');
    }

    private static function exportSubscribers(array $admin): void
    {
        $rows = Subscriber::listAll(null, 500);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="youthsatheart-subscribers.csv"');
        $cols = ['id', 'email', 'status', 'confirmed_at', 'unsubscribed_at', 'created_at'];
        echo implode(',', array_map([Security::class, 'csvCell'], $cols)) . "\r\n";
        foreach ($rows as $row) {
            $line = [];
            foreach ($cols as $c) {
                $line[] = Security::csvCell($row[$c] ?? '');
            }
            echo implode(',', $line) . "\r\n";
        }
        AdminUser::audit((int)$admin['id'], 'subscribers_exported', 'subscriber', null, Security::hashIp());
    }

    private static function events(array $admin): void
    {
        $flash = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (Security::verifyCsrf((string)($_POST['_csrf'] ?? ''))) {
                $title = trim((string)($_POST['title'] ?? ''));
                $summary = trim((string)($_POST['summary'] ?? ''));
                $description = trim((string)($_POST['description'] ?? ''));
                $venue = trim((string)($_POST['venue'] ?? 'Dallas–Fort Worth, Texas'));
                $status = (string)($_POST['registration_status'] ?? 'tba');
                if ($title !== '' && $summary !== '' && in_array($status, ['tba', 'open', 'closed', 'completed'], true)) {
                    $eventId = isset($_POST['id']) && (int)$_POST['id'] > 0 ? (int)$_POST['id'] : null;
                    $savedId = Event::save([
                        'title'               => $title,
                        'summary'             => $summary,
                        'description'         => $description !== '' ? $description : $summary,
                        'event_date'          => trim((string)($_POST['event_date'] ?? '')),
                        'event_time'          => trim((string)($_POST['event_time'] ?? 'To be announced')),
                        'venue'               => $venue,
                        'accessibility_notes' => trim((string)($_POST['accessibility_notes'] ?? '')),
                        'capacity'            => trim((string)($_POST['capacity'] ?? '')),
                        'registration_status' => $status,
                        'is_published'        => !empty($_POST['is_published']),
                    ], $eventId);
                    AdminUser::audit((int)$admin['id'], $eventId ? 'event_updated' : 'event_created', 'event', $savedId, Security::hashIp(), ['title' => $title]);
                    $flash = ['type' => 'ok', 'text' => 'Event saved successfully.'];
                } else {
                    $flash = ['type' => 'err', 'text' => 'Title, summary, and valid registration status are required.'];
                }
            }
        }

        View::render('admin/events', [
            'title'         => 'Events & Registrations',
            'activeTab'     => 'events',
            'admin'         => $admin,
            'csrfToken'     => Security::csrfToken(),
            'events'        => Event::listAll(),
            'registrations' => Event::registrations(100),
            'flash'         => $flash,
        ], 'layouts/admin');
    }

    private static function audit(array $admin): void
    {
        if (($admin['role'] ?? '') !== 'super_admin') {
            http_response_code(403);
            View::render('admin/forbidden', ['title' => 'Access Restricted', 'activeTab' => '', 'admin' => $admin, 'csrfToken' => Security::csrfToken()], 'layouts/admin');
            return;
        }
        View::render('admin/audit', [
            'title'         => 'Email & Security Logs',
            'activeTab'     => 'audit',
            'admin'         => $admin,
            'csrfToken'     => Security::csrfToken(),
            'logs'          => AdminUser::recentAuditLogs(80),
            'notifications' => AdminUser::recentNotifications(80),
        ], 'layouts/admin');
    }

    private static function account(array $admin): void
    {
        $flash = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!Security::verifyCsrf((string)($_POST['_csrf'] ?? ''))) {
                $flash = ['type' => 'err', 'text' => 'Security session expired. Please try again.'];
            } else {
                $current = (string)($_POST['current_password'] ?? '');
                $newPass = (string)($_POST['new_password'] ?? '');
                $confirm = (string)($_POST['confirm_password'] ?? '');
                $fullUser = AdminUser::findByEmail((string)$admin['email']);
                $strength = Security::validatePasswordStrength($newPass);

                if (!$fullUser || !Security::verifyPassword($current, (string)$fullUser['password_hash'])) {
                    AdminUser::audit((int)$admin['id'], 'admin_password_change_denied', 'admin_user', (int)$admin['id'], Security::hashIp());
                    $flash = ['type' => 'err', 'text' => 'Current password is incorrect.'];
                } elseif (!$strength['ok']) {
                    $flash = ['type' => 'err', 'text' => implode(' ', $strength['errors'])];
                } elseif (!hash_equals($newPass, $confirm)) {
                    $flash = ['type' => 'err', 'text' => 'New password and confirmation do not match.'];
                } elseif (Security::verifyPassword($newPass, (string)$fullUser['password_hash'])) {
                    $flash = ['type' => 'err', 'text' => 'New password must be different from your current password.'];
                } else {
                    $newVersion = AdminUser::updatePassword((int)$admin['id'], Security::hashPassword($newPass));
                    Security::regenerateSession();
                    $_SESSION['_admin_session_version'] = $newVersion;
                    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
                    AdminUser::audit((int)$admin['id'], 'admin_password_changed', 'admin_user', (int)$admin['id'], Security::hashIp());

                    $nowUtc = gmdate('Y-m-d H:i:s') . ' UTC';
                    $notified = MailService::send(
                        (string)$admin['email'],
                        'Security Notice: Your Youths at Heart admin password was changed',
                        "Hello {$admin['name']},\n\n"
                        . "The password for your Youths at Heart Corporation administrator account ({$admin['email']}) was changed on {$nowUtc}.\n"
                        . "All other active administrator sessions have been signed out automatically.\n\n"
                        . "If you authorized this change, no further action is needed.\n"
                        . "If you did NOT authorize this change, immediately recover your account at:\n"
                        . app_url('admin/forgot-password'),
                        null,
                        null,
                        ['event_type' => 'admin_password_changed', 'entity_type' => 'admin_user', 'entity_id' => (string)$admin['id']]
                    );

                    $flash = [
                        'type' => 'ok',
                        'text' => $notified
                            ? 'Your password has been updated securely, other sessions were signed out, and a security notice was emailed to your address.'
                            : 'Your password has been updated securely and other sessions were signed out. (Note: security alert email could not be delivered because mail delivery is unconfigured or unavailable.)',
                    ];
                }
            }
        }

        View::render('admin/account', [
            'title'     => 'Account Security',
            'activeTab' => 'account',
            'admin'     => $admin,
            'csrfToken' => Security::csrfToken(),
            'flash'     => $flash,
        ], 'layouts/admin');
    }
}
