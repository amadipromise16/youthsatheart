<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class AdminUser
{
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM admin_users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT id, name, email, role, is_active, last_login_at, created_at FROM admin_users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function recordFailedLogin(int $id, int $currentAttempts): void
    {
        $attempts = $currentAttempts + 1;
        $lockedUntil = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 900) : null;
        $stmt = Database::connection()->prepare(
            'UPDATE admin_users SET failed_login_attempts = :a, locked_until = :l WHERE id = :id'
        );
        $stmt->execute([':a' => $attempts, ':l' => $lockedUntil, ':id' => $id]);
    }

    public static function recordSuccessfulLogin(int $id): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE admin_users SET failed_login_attempts = 0, locked_until = NULL, last_login_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
    }

    public static function updatePassword(int $id, string $passwordHash): bool
    {
        $stmt = Database::connection()->prepare('UPDATE admin_users SET password_hash = :h WHERE id = :id');
        return $stmt->execute([':h' => $passwordHash, ':id' => $id]);
    }

    public static function audit(?int $adminId, string $action, ?string $entityType, ?int $entityId, string $ipHash, array $details = []): void
    {
        try {
            $stmt = Database::connection()->prepare(
                'INSERT INTO admin_audit_logs (admin_user_id, action, entity_type, entity_id, ip_hash, details_json)
                 VALUES (:aid, :act, :et, :eid, :ip, :det)'
            );
            $stmt->execute([
                ':aid' => $adminId,
                ':act' => $action,
                ':et'  => $entityType,
                ':eid' => $entityId,
                ':ip'  => $ipHash,
                ':det' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            ]);
        } catch (\Throwable $e) {
            // Never block main request on audit log error
        }
    }

    public static function recentAuditLogs(int $limit = 60): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT l.*, u.email AS admin_email
             FROM admin_audit_logs l
             LEFT JOIN admin_users u ON u.id = l.admin_user_id
             ORDER BY l.created_at DESC LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
