<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Logger;
use App\Core\Security;
use App\Core\View;
use App\Models\AdminUser;
use App\Models\Event;
use App\Models\Inquiry;
use App\Models\Subscriber;

final class AdminController
{
    public static function dispatch(string $subpath): void
    {
        Security::startSecureSession();
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $subpath = trim($subpath, '/');

        if ($subpath === 'login') {
            self::login();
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
            '', 'dashboard' => self::dashboard($admin),
            'inquiries'     => self::inquiries($admin),
            'subscribers'   => self::subscribers($admin),
            'events'        => self::events($admin),
            'audit'         => self::audit($admin),
            'account'       => self::account($admin),
            default         => self::dashboard($admin),
        };
    }

    private static function requireAuth(): ?array
    {
        $uid = (int)($_SESSION['_admin_id'] ?? 0);
        if ($uid <= 0) {
            return null;
        }
        // Session idle timeout: 2 hours
        $lastActive = (int)($_SESSION['_admin_last_active'] ?? 0);
        if ($lastActive > 0 && (time() - $lastActive) > 7200) {
            self::clearSession();
            return null;
        }
        try {
            $admin = AdminUser::findById($uid);
            if (!$admin || empty($admin['is_active'])) {
                self::clearSession();
                return null;
            }
            $_SESSION['_admin_last_active'] = time();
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
            'csrfToken' => Security::csrfToken(),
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
        header('Location: ' . app_url('admin/login'), true, 302);
        exit;
    }

    private static function dashboard(array $admin): void
    {
        $subCounts = Subscriber::countByStatus();
        View::render('admin/dashboard', [
            'title'            => 'Dashboard',
            'activeTab'        => 'dashboard',
            'admin'            => $admin,
            'csrfToken'        => Security::csrfToken(),
            'newInquiries'     => Inquiry::countNew(),
            'totalInquiries'   => Inquiry::countTotal(),
            'subCounts'        => $subCounts,
            'recentInquiries'  => Inquiry::listAll(null, null, 8),
            'eventsCount'      => count(Event::listAll()),
        ], 'layouts/admin');
    }

    private static function inquiries(array $admin): void
    {
        $flash = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (Security::verifyCsrf((string)($_POST['_csrf'] ?? ''))) {
                $id = (int)($_POST['id'] ?? 0);
                $status = (string)($_POST['status'] ?? '');
                $notes = trim((string)($_POST['admin_notes'] ?? ''));
                if ($id > 0 && Inquiry::updateStatus($id, $status, $notes !== '' ? $notes : null)) {
                    AdminUser::audit((int)$admin['id'], 'inquiry_updated', 'inquiry', $id, Security::hashIp(), ['status' => $status]);
                    $flash = ['type' => 'ok', 'text' => "Inquiry #{$id} updated."];
                }
            }
        }

        $filterType = isset($_GET['type']) && $_GET['type'] !== '' ? (string)$_GET['type'] : null;
        View::render('admin/inquiries', [
            'title'      => 'Inquiries',
            'activeTab'  => 'inquiries',
            'admin'      => $admin,
            'csrfToken'  => Security::csrfToken(),
            'inquiries'  => Inquiry::listAll($filterType, null, 150),
            'filterType' => $filterType,
            'flash'      => $flash,
        ], 'layouts/admin');
    }

    private static function subscribers(array $admin): void
    {
        $flash = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (Security::verifyCsrf((string)($_POST['_csrf'] ?? ''))) {
                $id = (int)($_POST['id'] ?? 0);
                $status = (string)($_POST['status'] ?? '');
                if ($id > 0 && Subscriber::updateStatus($id, $status)) {
                    AdminUser::audit((int)$admin['id'], 'subscriber_updated', 'subscriber', $id, Security::hashIp(), ['status' => $status]);
                    $flash = ['type' => 'ok', 'text' => 'Subscriber status updated.'];
                }
            }
        }

        View::render('admin/subscribers', [
            'title'       => 'Newsletter Subscribers',
            'activeTab'   => 'subscribers',
            'admin'       => $admin,
            'csrfToken'   => Security::csrfToken(),
            'subCounts'   => Subscriber::countByStatus(),
            'subscribers' => Subscriber::listAll(null, 200),
            'flash'       => $flash,
        ], 'layouts/admin');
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
            'title'     => 'Security Audit Log',
            'activeTab' => 'audit',
            'admin'     => $admin,
            'csrfToken' => Security::csrfToken(),
            'logs'      => AdminUser::recentAuditLogs(80),
        ], 'layouts/admin');
    }

    private static function account(array $admin): void
    {
        $flash = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (Security::verifyCsrf((string)($_POST['_csrf'] ?? ''))) {
                $current = (string)($_POST['current_password'] ?? '');
                $newPass = (string)($_POST['new_password'] ?? '');
                $confirm = (string)($_POST['confirm_password'] ?? '');
                $fullUser = AdminUser::findByEmail((string)$admin['email']);
                if (!$fullUser || !Security::verifyPassword($current, (string)$fullUser['password_hash'])) {
                    $flash = ['type' => 'err', 'text' => 'Current password is incorrect.'];
                } elseif (strlen($newPass) < 12) {
                    $flash = ['type' => 'err', 'text' => 'New password must be at least 12 characters long.'];
                } elseif (!hash_equals($newPass, $confirm)) {
                    $flash = ['type' => 'err', 'text' => 'New password confirmation does not match.'];
                } else {
                    AdminUser::updatePassword((int)$admin['id'], Security::hashPassword($newPass));
                    Security::regenerateSession();
                    AdminUser::audit((int)$admin['id'], 'admin_password_changed', 'admin_user', (int)$admin['id'], Security::hashIp());
                    $flash = ['type' => 'ok', 'text' => 'Your password has been updated securely.'];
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
