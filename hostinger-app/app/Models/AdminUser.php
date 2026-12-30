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
        $stmt = Database::connection()->prepare('SELECT id, name, email, role, is_active, session_version, last_login_at, password_changed_at, created_at FROM admin_users WHERE id = :id LIMIT 1');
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

    public static function updatePassword(int $id, string $passwordHash): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE admin_users
             SET password_hash = :h, session_version = session_version + 1, password_changed_at = CURRENT_TIMESTAMP,
                 failed_login_attempts = 0, locked_until = NULL
             WHERE id = :id'
        );
        $stmt->execute([':h' => $passwordHash, ':id' => $id]);
        $verStmt = $pdo->prepare('SELECT session_version FROM admin_users WHERE id = :id LIMIT 1');
        $verStmt->execute([':id' => $id]);
        return (int)$verStmt->fetchColumn();
    }

    public static function createResetToken(int $adminId, string $tokenHash, string $expiresAt, string $ipHash): void
    {
        $pdo = Database::connection();
        // Invalidate any previously issued unused reset tokens for this admin
        $pdo->prepare('UPDATE password_reset_tokens SET used_at = CURRENT_TIMESTAMP WHERE admin_user_id = :id AND used_at IS NULL')
            ->execute([':id' => $adminId]);
        $stmt = $pdo->prepare(
            'INSERT INTO password_reset_tokens (admin_user_id, token_hash, expires_at, ip_hash)
             VALUES (:aid, :th, :exp, :ip)'
        );
        $stmt->execute([':aid' => $adminId, ':th' => $tokenHash, ':exp' => $expiresAt, ':ip' => $ipHash]);
    }

    public static function findValidResetToken(string $tokenHash): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT t.id AS token_id, t.admin_user_id, t.expires_at, t.used_at, u.name, u.email, u.is_active
             FROM password_reset_tokens t
             JOIN admin_users u ON u.id = t.admin_user_id
             WHERE t.token_hash = :th
             LIMIT 1'
        );
        $stmt->execute([':th' => $tokenHash]);
        $row = $stmt->fetch();
        if (!$row || empty($row['is_active']) || !empty($row['used_at'])) {
            return null;
        }
        $expTs = strtotime((string)$row['expires_at']);
        if ($expTs === false || $expTs <= time()) {
            return null;
        }
        return $row;
    }

    public static function markResetTokenUsed(int $tokenId): void
    {
        $stmt = Database::connection()->prepare('UPDATE password_reset_tokens SET used_at = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute([':id' => $tokenId]);
    }

    public static function recentNotifications(int $limit = 80): array
    {
        try {
            $stmt = Database::connection()->prepare('SELECT * FROM notification_logs ORDER BY created_at DESC LIMIT :lim');
            $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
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
