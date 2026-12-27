<?php
declare(strict_types=1);

/**
 * Youths at Heart Corporation — Public Front Controller
 * Works seamlessly whether private folders sit inside the same directory
 * OR one level above Hostinger's public_html/.
 */

$candidateRoots = [
    dirname(__DIR__),
    dirname(__DIR__) . '/youthsatheart-app',
    __DIR__ . '/..',
];

$resolvedRoot = null;
foreach ($candidateRoots as $candidate) {
    if (is_file($candidate . '/config/bootstrap.php')) {
        $resolvedRoot = realpath($candidate) ?: $candidate;
        break;
    }
}

if ($resolvedRoot === null) {
    http_response_code(500);
    exit('Application configuration directory not found.');
}

define('APP_ROOT', $resolvedRoot);
require APP_ROOT . '/config/bootstrap.php';

use App\Controllers\AdminController;
use App\Controllers\EventController;
use App\Controllers\InquiryController;
use App\Controllers\NewsletterController;
use App\Controllers\PageController;
use App\Core\Security;

Security::enforceHttpsIfConfigured();
Security::sendSecurityHeaders();
Security::startSecureSession();

$requestPath = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$scriptDir = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($requestPath, $scriptDir)) {
    $requestPath = substr($requestPath, strlen($scriptDir)) ?: '/';
}
$route = trim($requestPath, '/');

// Preserve legacy .html URLs via clean 301 redirect or seamless routing
if (str_ends_with($route, '.html')) {
    $clean = substr($route, 0, -5);
    $route = $clean === 'index' ? '' : $clean;
}

// API routes
if ($route === 'api/newsletter') {
    NewsletterController::subscribe();
    exit;
}
if ($route === 'api/inquiries') {
    InquiryController::handle();
    exit;
}
if ($route === 'api/event-register') {
    EventController::register();
    exit;
}
if ($route === 'api/donate-init') {
    InquiryController::initializeDonation();
    exit;
}

// Newsletter confirmation & unsubscribe
if ($route === 'newsletter/confirm') {
    NewsletterController::confirm();
    exit;
}
if ($route === 'newsletter/unsubscribe') {
    NewsletterController::unsubscribe();
    exit;
}

// Payment verification callback
if ($route === 'donate/verify') {
    InquiryController::verifyDonation();
    exit;
}

// Protected Administration Console
if ($route === 'admin' || str_starts_with($route, 'admin/')) {
    $sub = $route === 'admin' ? '' : substr($route, 6);
    AdminController::dispatch($sub);
    exit;
}

// Public Pages
$slug = $route === '' ? 'home' : $route;
PageController::show($slug);
