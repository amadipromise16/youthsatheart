<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Core\Security;
use App\Core\Validator;
use App\Models\Inquiry;

final class InquiryService
{
    private const ALLOWED_TYPES = [
        'contact', 'program', 'volunteer', 'partnership', 'event', 'donation', 'book_club',
    ];

    public static function submit(string $type, array $input): array
    {
        if (!in_array($type, self::ALLOWED_TYPES, true)) {
            return ['ok' => false, 'status' => 400, 'message' => 'Unsupported inquiry category.'];
        }

        if (Security::honeypotTripped($input)) {
            return ['ok' => true, 'status' => 200, 'message' => 'Thank you for your inquiry.'];
        }

        if (!Security::checkRateLimit('inquiry_' . $type, 8, 900)) {
            return [
                'ok'      => false,
                'status'  => 429,
                'message' => 'You have submitted several messages recently. Please wait a few minutes or call 469-364-0694.',
            ];
        }

        $name = trim((string)($input['full_name'] ?? $input['name'] ?? $input['contact_name'] ?? $input['parent_or_adult_name'] ?? ''));
        $email = strtolower(trim((string)($input['email'] ?? '')));
        $phone = trim((string)($input['phone'] ?? ''));
        $org = trim((string)($input['organization'] ?? ''));
        $subject = trim((string)($input['topic'] ?? $input['subject'] ?? $input['interest'] ?? ucfirst($type) . ' inquiry'));
        $message = trim((string)($input['message'] ?? ''));
        $consent = $input['consent'] ?? $input['safeguarding_consent'] ?? false;

        $v = (new Validator())
            ->required('name', $name, 'Name')
            ->length('name', $name, 2, 150, 'Name')
            ->email('email', $email, true)
            ->phone('phone', $phone)
            ->length('organization', $org, 0, 180, 'Organization name')
            ->required('subject', $subject, 'Subject')
            ->length('subject', $subject, 2, 200, 'Subject')
            ->required('message', $message, 'Message')
            ->length('message', $message, 10, 4000, 'Message')
            ->accepted('consent', $consent, 'Please check the confirmation box before submitting.');

        if ($type === 'partnership') {
            $v->required('organization', $org, 'Organization name');
        }

        if ($v->fails()) {
            return [
                'ok'      => false,
                'status'  => 422,
                'message' => 'Please review the highlighted fields before submitting.',
                'errors'  => $v->errors(),
            ];
        }

        // Collect clean structured metadata without storing unnecessary sensitive info
        $metadata = [];
        foreach (['age_group', 'interest', 'relevant_experience', 'availability', 'organization_type'] as $extra) {
            if (!empty($input[$extra])) {
                $metadata[$extra] = mb_substr(trim((string)$input[$extra]), 0, 250);
            }
        }

        try {
            $inquiryId = Inquiry::create([
                'inquiry_type'  => $type,
                'full_name'     => $name,
                'email'         => $email,
                'phone'         => $phone !== '' ? $phone : null,
                'organization'  => $org !== '' ? $org : null,
                'subject'       => $subject,
                'message'       => $message,
                'metadata'      => $metadata ?: null,
                'consent_given' => true,
                'ip_hash'       => Security::hashIp(),
            ]);

            // Notify organization admin inbox (best-effort; record is already securely persisted in DB)
            $notifyEmail = (string)config('app.admin_notification_email', (string)config('app.org_email', 'youthatheart@gmail.com'));
            $dashboardUrl = app_url('admin/inquiries?type=' . urlencode($type));
            $mailLines = [
                'A new ' . str_replace('_', ' ', $type) . ' submission was saved on the Youths at Heart Corporation website.',
                '',
                'Reference: #' . $inquiryId,
                'Category: ' . strtoupper($type),
                'Submitted by: ' . $name,
                'Reply email: ' . $email,
            ];
            if ($org !== '') $mailLines[] = 'Organization: ' . $org;
            $mailLines[] = 'Topic: ' . $subject;
            $mailLines[] = '';
            $mailLines[] = 'Review full details securely in the Admin Dashboard:';
            $mailLines[] = $dashboardUrl;

            $notified = MailService::send(
                $notifyEmail,
                '[' . ucfirst($type) . ' #' . $inquiryId . '] ' . $subject . ' — Youths at Heart',
                implode("\n", $mailLines),
                null,
                $email,
                ['event_type' => 'new_' . $type, 'entity_type' => 'inquiries', 'entity_id' => (string)$inquiryId]
            );

            Logger::info('Inquiry recorded', ['id' => $inquiryId, 'type' => $type, 'email' => $email, 'notified' => $notified]);

            return [
                'ok'                  => true,
                'status'              => 200,
                'id'                  => $inquiryId,
                'reference'           => '#' . $inquiryId,
                'notification_status' => $notified ? 'sent' : 'failed',
                'message'             => 'Thank you. Your inquiry has been securely saved by Youths at Heart Corporation (Reference #' . $inquiryId . '). Our team will respond as soon as possible.',
            ];
        } catch (\Throwable $e) {
            Logger::error('Failed to persist inquiry', ['type' => $type, 'email' => $email]);
            return [
                'ok'      => false,
                'status'  => 500,
                'message' => 'We could not save your inquiry right now. Please email info@youthsatheart.org or call 469-364-0694 directly.',
            ];
        }
    }
}
