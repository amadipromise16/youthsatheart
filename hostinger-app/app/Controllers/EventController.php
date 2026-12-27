<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Logger;
use App\Core\Security;
use App\Core\Validator;
use App\Core\View;
use App\Models\Event;
use App\Services\MailService;

final class EventController
{
    public static function register(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            View::json(['ok' => false, 'message' => 'Method not allowed.'], 405);
            return;
        }

        $contentType = (string)($_SERVER['CONTENT_TYPE'] ?? '');
        $input = str_contains($contentType, 'application/json')
            ? (json_decode((string)file_get_contents('php://input'), true) ?: [])
            : $_POST;

        $csrf = (string)($input['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!Security::verifyCsrf($csrf)) {
            View::json(['ok' => false, 'message' => 'Security session expired. Please refresh and try again.'], 403);
            return;
        }

        if (Security::honeypotTripped($input)) {
            View::json(['ok' => true, 'message' => 'Registration request received.']);
            return;
        }

        if (!Security::checkRateLimit('event_register', 6, 900)) {
            View::json(['ok' => false, 'message' => 'Too many registration requests. Please wait a few minutes.'], 429);
            return;
        }

        $eventId = (int)($input['event_id'] ?? 0);
        $name = trim((string)($input['attendee_name'] ?? $input['name'] ?? ''));
        $email = strtolower(trim((string)($input['email'] ?? '')));
        $phone = trim((string)($input['phone'] ?? ''));
        $partySize = max(1, min(10, (int)($input['party_size'] ?? 1)));
        $accNeeds = trim((string)($input['accessibility_needs'] ?? ''));

        $v = (new Validator())
            ->required('attendee_name', $name, 'Full name')
            ->length('attendee_name', $name, 2, 150, 'Full name')
            ->email('email', $email, true)
            ->phone('phone', $phone)
            ->accepted('consent', $input['consent'] ?? false, 'Please confirm you are an adult or parent/legal guardian.');

        if ($v->fails() || $eventId <= 0) {
            View::json([
                'ok'      => false,
                'message' => 'Please review the highlighted registration fields.',
                'errors'  => $v->errors(),
            ], 422);
            return;
        }

        try {
            $outcome = Database::transaction(static function (\PDO $pdo) use ($eventId, $name, $email, $phone, $partySize, $accNeeds): array {
                $stmt = $pdo->prepare('SELECT * FROM events WHERE id = :id AND is_published = 1 LIMIT 1');
                $stmt->execute([':id' => $eventId]);
                $event = $stmt->fetch();

                if (!$event) {
                    return ['ok' => false, 'status' => 404, 'message' => 'Selected event was not found.'];
                }
                if ($event['registration_status'] !== 'open') {
                    return ['ok' => false, 'status' => 409, 'message' => 'Registration is not currently open for this event.'];
                }

                // Prevent duplicate registration for same email on same event
                $dup = $pdo->prepare('SELECT id FROM event_registrations WHERE event_id = :eid AND email = :email LIMIT 1');
                $dup->execute([':eid' => $eventId, ':email' => $email]);
                if ($dup->fetch()) {
                    return ['ok' => false, 'status' => 409, 'message' => 'This email address is already registered for ' . $event['title'] . '.'];
                }

                // Enforce capacity limit if configured
                $regStatus = 'confirmed';
                if ($event['capacity'] !== null && (int)$event['capacity'] > 0) {
                    $cntStmt = $pdo->prepare("SELECT COALESCE(SUM(party_size), 0) FROM event_registrations WHERE event_id = :eid AND status = 'confirmed'");
                    $cntStmt->execute([':eid' => $eventId]);
                    $used = (int)$cntStmt->fetchColumn();
                    if ($used + $partySize > (int)$event['capacity']) {
                        $regStatus = 'waitlisted';
                    }
                }

                $ins = $pdo->prepare(
                    'INSERT INTO event_registrations (event_id, attendee_name, email, phone, party_size, is_guardian_submission, accessibility_needs, status)
                     VALUES (:eid, :name, :email, :phone, :size, 1, :acc, :st)'
                );
                $ins->execute([
                    ':eid'   => $eventId,
                    ':name'  => $name,
                    ':email' => $email,
                    ':phone' => $phone !== '' ? $phone : null,
                    ':size'  => $partySize,
                    ':acc'   => $accNeeds !== '' ? mb_substr($accNeeds, 0, 300) : null,
                    ':st'    => $regStatus,
                ]);
                $regId = (int)$pdo->lastInsertId();

                return [
                    'ok'      => true,
                    'status'  => 200,
                    'reg_id'  => $regId,
                    'state'   => $regStatus,
                    'event'   => $event['title'],
                    'message' => $regStatus === 'confirmed'
                        ? 'Your registration for ' . $event['title'] . ' is confirmed (Reference #' . $regId . ').'
                        : 'Current seating capacity has been reached, so your request for ' . $event['title'] . ' has been placed on the waitlist (Reference #' . $regId . ').',
                ];
            });

            if (!empty($outcome['ok'])) {
                MailService::send(
                    (string)config('app.org_email', 'info@youthsatheart.org'),
                    'New Event Registration: ' . $outcome['event'],
                    "Reference #{$outcome['reg_id']} ({$outcome['state']})\nName: {$name}\nEmail: {$email}\nParty Size: {$partySize}"
                );
            }

            View::json($outcome, (int)($outcome['status'] ?? 200));
        } catch (\Throwable $e) {
            Logger::error('Event registration failed', ['event_id' => $eventId, 'email' => $email]);
            View::json(['ok' => false, 'message' => 'Could not complete registration right now. Please contact info@youthsatheart.org.'], 500);
        }
    }
}
