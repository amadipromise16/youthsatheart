<?php
declare(strict_types=1);

/**
 * CLI-Only Initial Administrator Account Setup
 * Usage on Hostinger SSH:
 *   php database/setup_admin.php "Full Name" "admin@youthsatheart.org" "StrongPassphrase123!"
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI execution only.');
}

require dirname(__DIR__) . '/config/bootstrap.php';

use App\Core\Database;
use App\Core\Security;

$name = trim((string)($argv[1] ?? ''));
$email = strtolower(trim((string)($argv[2] ?? '')));
$password = (string)($argv[3] ?? '');
$role = (string)($argv[4] ?? 'super_admin');

if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($password) < 12) {
    fwrite(STDERR, "Usage: php database/setup_admin.php \"Full Name\" \"admin@youthsatheart.org\" \"StrongPassword12+Chars\" [super_admin|editor]\n");
    exit(1);
}

if (!in_array($role, ['super_admin', 'editor'], true)) {
    $role = 'editor';
}

try {
    $pdo = Database::connection();
    $hash = Security::hashPassword($password);
    $stmt = $pdo->prepare(
        'INSERT INTO admin_users (name, email, password_hash, role, is_active) VALUES (:n, :e, :h, :r, 1)'
    );
    $stmt->execute([
        ':n' => $name,
        ':e' => $email,
        ':h' => $hash,
        ':r' => $role,
    ]);
    fwrite(STDOUT, "Administrator account created for {$email} ({$role}).\n");
} catch (\Throwable $e) {
    fwrite(STDERR, "Failed to create admin user: " . $e->getMessage() . "\n");
    exit(1);
}
