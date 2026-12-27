<?php
declare(strict_types=1);

$roots = [dirname(__DIR__, 2), dirname(__DIR__, 2) . '/youthsatheart-app'];
foreach ($roots as $r) {
    if (is_file($r . '/config/bootstrap.php')) {
        define('APP_ROOT', realpath($r) ?: $r);
        break;
    }
}
require APP_ROOT . '/config/bootstrap.php';

\App\Core\Security::sendSecurityHeaders();
\App\Core\Security::startSecureSession();
\App\Controllers\NewsletterController::subscribe();
