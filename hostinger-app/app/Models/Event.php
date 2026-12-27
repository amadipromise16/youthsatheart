<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Event
{
    public static function published(): array
    {
        try {
            if (!Database::isConfigured()) {
                return [self::fallbackSignatureEvent()];
            }
            $stmt = Database::connection()->query(
                'SELECT e.*, (SELECT COALESCE(SUM(party_size), 0) FROM event_registrations r WHERE r.event_id = e.id AND r.status = \'confirmed\') AS registered_count
                 FROM events e
                 WHERE e.is_published = 1
                 ORDER BY (e.event_date IS NULL) ASC, e.event_date ASC, e.id DESC'
            );
            $rows = $stmt->fetchAll();
            return $rows ?: [self::fallbackSignatureEvent()];
        } catch (\Throwable $e) {
            return [self::fallbackSignatureEvent()];
        }
    }

    public static function listAll(): array
    {
        return Database::connection()->query(
            'SELECT e.*, (SELECT COALESCE(SUM(party_size), 0) FROM event_registrations r WHERE r.event_id = e.id AND r.status = \'confirmed\') AS registered_count
             FROM events e ORDER BY e.created_at DESC'
        )->fetchAll();
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM events WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function save(array $data, ?int $id = null): int
    {
        $pdo = Database::connection();
        if ($id !== null && $id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE events
                 SET title = :title, summary = :summary, description = :description,
                     event_date = :event_date, event_time = :event_time, venue = :venue,
                     accessibility_notes = :acc, capacity = :cap, registration_status = :rstat, is_published = :pub
                 WHERE id = :id'
            );
            $stmt->execute([
                ':title'       => $data['title'],
                ':summary'     => $data['summary'],
                ':description' => $data['description'],
                ':event_date'  => $data['event_date'] ?: null,
                ':event_time'  => $data['event_time'] ?: 'To be announced',
                ':venue'       => $data['venue'],
                ':acc'         => $data['accessibility_notes'] ?: null,
                ':cap'         => $data['capacity'] !== '' && $data['capacity'] !== null ? (int)$data['capacity'] : null,
                ':rstat'       => $data['registration_status'],
                ':pub'         => !empty($data['is_published']) ? 1 : 0,
                ':id'          => $id,
            ]);
            return $id;
        }

        $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $data['title']), '-')) . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $stmt = $pdo->prepare(
            'INSERT INTO events (slug, title, summary, description, event_date, event_time, venue, accessibility_notes, image_path, capacity, registration_status, is_published)
             VALUES (:slug, :title, :summary, :description, :event_date, :event_time, :venue, :acc, :img, :cap, :rstat, :pub)'
        );
        $stmt->execute([
            ':slug'        => $slug,
            ':title'       => $data['title'],
            ':summary'     => $data['summary'],
            ':description' => $data['description'],
            ':event_date'  => $data['event_date'] ?: null,
            ':event_time'  => $data['event_time'] ?: 'To be announced',
            ':venue'       => $data['venue'],
            ':acc'         => $data['accessibility_notes'] ?: null,
            ':img'         => 'assets/images/event.webp',
            ':cap'         => $data['capacity'] !== '' && $data['capacity'] !== null ? (int)$data['capacity'] : null,
            ':rstat'       => $data['registration_status'],
            ':pub'         => !empty($data['is_published']) ? 1 : 0,
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function registrations(int $limit = 150): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT r.*, e.title AS event_title
             FROM event_registrations r
             JOIN events e ON e.id = r.event_id
             ORDER BY r.created_at DESC LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function fallbackSignatureEvent(): array
    {
        return [
            'id'                  => 0,
            'slug'                => 'annual-youth-award-dinner-forum',
            'title'               => 'Annual Youth Award Dinner & Forum',
            'summary'             => 'A community gathering honoring contributions to human health in Dallas–Fort Worth and encouraging young people interested in medical careers.',
            'description'         => 'Youths at Heart Corporation hosts the Annual Youth Award Dinner & Forum to honor contributions to human health in Dallas–Fort Worth and encourage young people pursuing medical and civic leadership pathways. Confirmed dates and venue details will be published once announced.',
            'event_date'          => null,
            'event_time'          => 'To be announced',
            'venue'               => 'Dallas–Fort Worth, Texas (Venue confirmed upon announcement)',
            'accessibility_notes' => 'Contact us in advance for accessibility or accommodation requests.',
            'image_path'          => 'assets/images/event.webp',
            'capacity'            => null,
            'registered_count'    => 0,
            'registration_status' => 'tba',
            'is_published'        => 1,
        ];
    }
}
