<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Inquiry
{
    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO inquiries (inquiry_type, full_name, email, phone, organization, subject, message, metadata_json, consent_given, ip_hash, status)
             VALUES (:type, :name, :email, :phone, :org, :subject, :message, :meta, :consent, :ip, :status)'
        );
        $stmt->execute([
            ':type'    => $data['inquiry_type'],
            ':name'    => $data['full_name'],
            ':email'   => $data['email'],
            ':phone'   => $data['phone'] ?? null,
            ':org'     => $data['organization'] ?? null,
            ':subject' => $data['subject'],
            ':message' => $data['message'],
            ':meta'    => isset($data['metadata']) ? json_encode($data['metadata'], JSON_UNESCAPED_UNICODE) : null,
            ':consent' => !empty($data['consent_given']) ? 1 : 0,
            ':ip'      => $data['ip_hash'] ?? null,
            ':status'  => 'new',
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function listAll(?string $type = null, ?string $status = null, int $limit = 150): array
    {
        $pdo = Database::connection();
        $where = [];
        $params = [];
        if ($type !== null && in_array($type, ['contact', 'program', 'volunteer', 'partnership', 'event', 'donation', 'book_club'], true)) {
            $where[] = 'inquiry_type = :type';
            $params[':type'] = $type;
        }
        if ($status !== null && in_array($status, ['new', 'reviewed', 'responded', 'archived'], true)) {
            $where[] = 'status = :status';
            $params[':status'] = $status;
        }
        $sql = 'SELECT * FROM inquiries';
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY created_at DESC LIMIT ' . max(1, min(500, $limit));
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countNew(): int
    {
        return (int)Database::connection()->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();
    }

    public static function countTotal(): int
    {
        return (int)Database::connection()->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();
    }

    public static function updateStatus(int $id, string $status, ?string $notes = null): bool
    {
        if (!in_array($status, ['new', 'reviewed', 'responded', 'archived'], true)) {
            return false;
        }
        $stmt = Database::connection()->prepare('UPDATE inquiries SET status = :s, admin_notes = :n WHERE id = :id');
        return $stmt->execute([':s' => $status, ':n' => $notes, ':id' => $id]);
    }
}
