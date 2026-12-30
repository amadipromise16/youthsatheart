<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Subscriber
{
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM newsletter_subscribers WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByConfirmTokenHash(string $hash): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM newsletter_subscribers WHERE confirm_token_hash = :h LIMIT 1');
        $stmt->execute([':h' => $hash]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByUnsubscribeTokenHash(string $hash): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM newsletter_subscribers WHERE unsubscribe_token_hash = :h LIMIT 1');
        $stmt->execute([':h' => $hash]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function listAll(?string $status = null, int $limit = 200, string $search = '', string $sort = 'desc'): array
    {
        $pdo = Database::connection();
        $where = [];
        $params = [];
        if ($status !== null && in_array($status, ['pending', 'subscribed', 'unsubscribed'], true)) {
            $where[] = 'status = :s';
            $params[':s'] = $status;
        }
        $cleanSearch = trim($search);
        if ($cleanSearch !== '') {
            $where[] = 'email LIKE :q';
            $params[':q'] = '%' . $cleanSearch . '%';
        }
        $dir = strtolower($sort) === 'asc' ? 'ASC' : 'DESC';
        $sql = 'SELECT id, email, status, confirmed_at, unsubscribed_at, created_at FROM newsletter_subscribers';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= " ORDER BY created_at {$dir}, id {$dir} LIMIT " . max(1, min(500, $limit));
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countByStatus(): array
    {
        $rows = Database::connection()->query('SELECT status, COUNT(*) AS total FROM newsletter_subscribers GROUP BY status')->fetchAll();
        $counts = ['pending' => 0, 'subscribed' => 0, 'unsubscribed' => 0, 'total' => 0];
        foreach ($rows as $row) {
            $st = (string)$row['status'];
            $cnt = (int)$row['total'];
            if (isset($counts[$st])) {
                $counts[$st] = $cnt;
            }
            $counts['total'] += $cnt;
        }
        return $counts;
    }

    public static function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['subscribed', 'unsubscribed'], true)) {
            return false;
        }
        $sql = $status === 'unsubscribed'
            ? 'UPDATE newsletter_subscribers SET status = :s, unsubscribed_at = CURRENT_TIMESTAMP, confirm_token_hash = NULL WHERE id = :id'
            : 'UPDATE newsletter_subscribers SET status = :s, confirmed_at = COALESCE(confirmed_at, CURRENT_TIMESTAMP), unsubscribed_at = NULL WHERE id = :id';
        $stmt = Database::connection()->prepare($sql);
        return $stmt->execute([':s' => $status, ':id' => $id]);
    }

    public static function deleteById(int $id): bool
    {
        $stmt = Database::connection()->prepare('DELETE FROM newsletter_subscribers WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
