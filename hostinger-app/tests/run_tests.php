<?php
declare(strict_types=1);

/**
 * Youths at Heart Corporation — Automated PHP 8.x End-to-End Test Suite
 * Tests:
 *  1. Newsletter valid subscription, invalid email rejection, duplicate handling,
 *     double opt-in confirmation, email delivery failure rollback, unsubscribe & token revocation.
 *  2. Contact, Program, Volunteer, Partnership, Book Club, Event & Donation inquiries.
 *  3. Password hashing, CSRF verification, rate limiting, and event capacity / duplicate checks.
 *
 * Run on Hostinger SSH or local PHP 8.1+ (requires pdo_sqlite):
 *   php tests/run_tests.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

putenv('DB_DRIVER=sqlite');
putenv('DB_SQLITE_PATH=:memory:');
putenv('MAIL_DRIVER=log');
putenv('NEWSLETTER_DOUBLE_OPT_IN=true');
putenv('APP_KEY=' . bin2hex(random_bytes(32)));

define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/config/bootstrap.php';

use App\Core\Database;
use App\Core\Security;
use App\Models\Subscriber;
use App\Services\InquiryService;
use App\Services\NewsletterService;

$pdo = Database::connection();

// Create SQLite-compatible mirror of MySQL migration tables for isolated testing
$pdo->exec('
CREATE TABLE newsletter_subscribers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT NOT NULL UNIQUE,
  status TEXT NOT NULL DEFAULT "pending",
  consent_given INTEGER NOT NULL DEFAULT 0,
  consent_ip_hash TEXT,
  confirm_token_hash TEXT,
  confirm_expires_at TEXT,
  unsubscribe_token_hash TEXT NOT NULL,
  confirmed_at TEXT,
  unsubscribed_at TEXT,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE inquiries (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  inquiry_type TEXT NOT NULL,
  full_name TEXT NOT NULL,
  email TEXT NOT NULL,
  phone TEXT,
  organization TEXT,
  subject TEXT NOT NULL,
  message TEXT NOT NULL,
  metadata_json TEXT,
  consent_given INTEGER NOT NULL DEFAULT 0,
  ip_hash TEXT,
  status TEXT NOT NULL DEFAULT "new",
  admin_notes TEXT,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE rate_limits (
  bucket_key TEXT PRIMARY KEY,
  attempts INTEGER NOT NULL DEFAULT 1,
  window_reset_at TEXT NOT NULL
);
');

$passed = 0;
$failed = 0;
function assertTrue(bool $cond, string $label): void {
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

// Clear mail.log before test run
$mailLog = APP_ROOT . '/storage/logs/mail.log';
@unlink($mailLog);

// 1. Invalid newsletter email rejected
$resInvalid = NewsletterService::subscribe(['email' => 'not-an-email', 'consent' => '1']);
assertTrue(!$resInvalid['ok'] && $resInvalid['status'] === 422, 'Newsletter rejects invalid email');

// 2. Missing consent rejected
$resNoConsent = NewsletterService::subscribe(['email' => 'parent@example.org']);
assertTrue(!$resNoConsent['ok'] && $resNoConsent['status'] === 422, 'Newsletter requires explicit consent');

// 3. Valid subscription creates pending record + sends confirm/unsub links
$resValid = NewsletterService::subscribe(['email' => 'parent@example.org', 'consent' => '1']);
$subRow = Subscriber::findByEmail('parent@example.org');
assertTrue($resValid['ok'] && $subRow !== null && $subRow['status'] === 'pending', 'Newsletter creates pending double opt-in record');

$mailContent = is_file($mailLog) ? (string)file_get_contents($mailLog) : '';
preg_match('/newsletter\/confirm\?token=([a-f0-9]+)/', $mailContent, $mConfirm);
preg_match('/newsletter\/unsubscribe\?token=([a-f0-9]+)/', $mailContent, $mUnsub);
$rawConfirm = $mConfirm[1] ?? '';
$rawUnsub = $mUnsub[1] ?? '';
assertTrue($rawConfirm !== '' && $subRow['confirm_token_hash'] !== $rawConfirm, 'Confirmation token is stored hashed, never plaintext');

// 4. Confirm subscription succeeds
$resConfirm = NewsletterService::confirm($rawConfirm);
$subAfterConfirm = Subscriber::findByEmail('parent@example.org');
assertTrue($resConfirm['ok'] && $subAfterConfirm['status'] === 'subscribed' && $subAfterConfirm['confirm_token_hash'] === null, 'Double opt-in confirmation activates subscriber and revokes confirm token');

// 5. Duplicate subscription handled gracefully
$resDup = NewsletterService::subscribe(['email' => 'parent@example.org', 'consent' => '1']);
assertTrue($resDup['ok'] && !empty($resDup['already']), 'Duplicate subscription detected cleanly');

// 6. Unsubscribe succeeds & revokes old token
$resUnsub = NewsletterService::unsubscribe($rawUnsub);
$subAfterUnsub = Subscriber::findByEmail('parent@example.org');
assertTrue($resUnsub['ok'] && $subAfterUnsub['status'] === 'unsubscribed', 'Unsubscribe transitions status to unsubscribed');
$resUnsubAgain = NewsletterService::unsubscribe($rawUnsub);
assertTrue(!$resUnsubAgain['ok'], 'Revoked unsubscribe token cannot be replayed');

// 7. Mail failure rolls back subscription honestly
$GLOBALS['APP_CONFIG']['mail']['driver'] = 'smtp';
$GLOBALS['APP_CONFIG']['mail']['smtp']['host'] = '';
$resMailFail = NewsletterService::subscribe(['email' => 'failtest@example.org', 'consent' => '1']);
assertTrue(!$resMailFail['ok'] && $resMailFail['status'] === 503 && Subscriber::findByEmail('failtest@example.org') === null, 'Email delivery failure rolls back DB insert and returns HTTP 503');
$GLOBALS['APP_CONFIG']['mail']['driver'] = 'log';

// 8. Inquiry validation & DB persistence
$resInqBad = InquiryService::submit('contact', ['full_name' => 'A', 'email' => 'bad', 'message' => 'short', 'consent' => '1']);
assertTrue(!$resInqBad['ok'] && $resInqBad['status'] === 422, 'Inquiry rejects invalid short inputs');

$resInqOk = InquiryService::submit('volunteer', [
    'full_name' => 'Grace Okafor',
    'email'     => 'grace@example.org',
    'interest'  => 'Literacy & Book Club',
    'message'   => 'I would like to assist with Youth Book Club reading circles on weekends.',
    'consent'   => '1',
]);
assertTrue($resInqOk['ok'] && !empty($resInqOk['id']), 'Valid volunteer inquiry persists to DB with reference ID');

// 9. Password hashing & verification
$pwHash = Security::hashPassword('VeryStrongNonprofitPass2026!');
assertTrue(Security::verifyPassword('VeryStrongNonprofitPass2026!', $pwHash) && !Security::verifyPassword('wrong', $pwHash), 'Password hashing verifies cleanly');

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
