<?php
declare(strict_types=1);

/**
 * CLI-Only Administrator Account Setup & Recovery Tool
 * Usage on Hostinger SSH:
 *   Create: php database/setup_admin.php "Full Name" "youthatheart@gmail.com" [super_admin|editor]
 *   Reset:  php database/setup_admin.php --reset-password "youthatheart@gmail.com"
 * Note: Prompts interactively for the password without echoing to shell history when omitted.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI execution only.');
}

require dirname(__DIR__) . '/config/bootstrap.php';

use App\Core\Database;
use App\Core\Security;
use App\Models\AdminUser;

function promptHiddenPassword(string $prompt): string
{
    fwrite(STDOUT, $prompt);
    if (stripos(PHP_OS_FAMILY, 'Windows') === false && function_exists('shell_exec')) {
        @shell_exec('stty -echo');
        $line = fgets(STDIN);
        @shell_exec('stty echo');
        fwrite(STDOUT, "\n");
        return rtrim((string)$line, "\r\n");
    }
    $line = fgets(STDIN);
    return rtrim((string)$line, "\r\n");
}

if (($argv[1] ?? '') === '--reset-password') {
    $email = strtolower(trim((string)($argv[2] ?? '')));
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        fwrite(STDERR, "Usage: php database/setup_admin.php --reset-password \"youthatheart@gmail.com\"\n");
        exit(1);
    }
    $user = AdminUser::findByEmail($email);
    if (!$user) {
        fwrite(STDERR, "No administrator account found for {$email}.\n");
        exit(1);
    }
    $password = promptHiddenPassword("Enter new strong password for {$email}: ");
    $confirm = promptHiddenPassword("Confirm new password: ");
    if (!hash_equals($password, $confirm)) {
        fwrite(STDERR, "Password confirmation does not match.\n");
        exit(1);
    }
    $strength = Security::validatePasswordStrength($password);
    if (!$strength['ok']) {
        fwrite(STDERR, "Password rejected: " . implode(' ', $strength['errors']) . "\n");
        exit(1);
    }
    AdminUser::updatePassword((int)$user['id'], Security::hashPassword($password));
    AdminUser::audit((int)$user['id'], 'admin_cli_password_reset', 'admin_user', (int)$user['id'], Security::hashIp('127.0.0.1'));
    fwrite(STDOUT, "Password updated and all prior sessions revoked for {$email}.\n");
    exit(0);
}

$name = trim((string)($argv[1] ?? ''));
$email = strtolower(trim((string)($argv[2] ?? '')));
$arg3 = (string)($argv[3] ?? '');
$arg4 = (string)($argv[4] ?? '');

if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "Usage: php database/setup_admin.php \"Full Name\" \"youthatheart@gmail.com\" [super_admin|editor]\n");
    exit(1);
}

if (in_array($arg3, ['super_admin', 'editor', ''], true)) {
    $role = $arg3 !== '' ? $arg3 : 'super_admin';
    $password = promptHiddenPassword("Enter strong password for {$email}: ");
    $confirm = promptHiddenPassword("Confirm password: ");
    if (!hash_equals($password, $confirm)) {
        fwrite(STDERR, "Password confirmation does not match.\n");
        exit(1);
    }
} else {
    $password = $arg3;
    $role = in_array($arg4, ['super_admin', 'editor'], true) ? $arg4 : 'super_admin';
}

$strength = Security::validatePasswordStrength($password);
if (!$strength['ok']) {
    fwrite(STDERR, "Password rejected: " . implode(' ', $strength['errors']) . "\n");
    exit(1);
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
