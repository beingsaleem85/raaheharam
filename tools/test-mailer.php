<?php
require_once __DIR__ . '/tool-bootstrap.php';
require_once __DIR__ . '/../public_html/includes/bootstrap.php';

echo "Testing Mailer Service...\n";

// Test 1: Contact Notification (Outbox)
$res1 = Mailer::sendContactNotification([
    'full_name' => 'Muhammad Ali',
    'email' => 'ali@example.com',
    'phone' => '03001234567',
    'subject' => 'Ramadan Umrah Query',
    'message' => 'Please share Ramadan package options for family of 4.'
]);

echo "Test 1 Contact Notification:\n";
var_dump($res1);

// Test 2: Lucky Draw Notification with temp file attachment
$tmpFile = __DIR__ . '/../public_html/storage/tmp/test_slip.png';
file_put_contents($tmpFile, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

$res2 = Mailer::sendLuckyDrawNotification([
    'entry_code' => 'UPLD-2026-000001',
    'full_name' => 'Fatima Zahra',
    'email' => 'fatima@example.com',
    'phone' => '03211234567',
    'cnic_or_passport' => '35201-1234567-8',
    'mailing_address' => 'House 123, Sector G-9/1, Islamabad'
], $tmpFile);

echo "\nTest 2 Lucky Draw Notification:\n";
var_dump($res2);

@unlink($tmpFile);

// Check files in mail-outbox
$outbox = glob(__DIR__ . '/../public_html/storage/mail-outbox/*.html');
echo "\nTotal outbox emails created: " . count($outbox) . "\n";
foreach ($outbox as $f) {
    echo "  - " . basename($f) . " (" . filesize($f) . " bytes)\n";
}

exit(count($outbox) >= 2 ? 0 : 1);
