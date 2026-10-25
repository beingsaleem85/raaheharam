<?php
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * Marvelous Travel Services — Lucky Draw Automated Test Suite
 */
$baseUrl = getenv('APP_URL') ?: 'http://127.0.0.1:8000';

echo "Testing Lucky Draw API against {$baseUrl}...\n";

// Reset any local rate limiting files in tmp for test determinism
$rateFiles = glob(__DIR__ . '/../public_html/storage/tmp/rate_ld_*.json');
foreach ($rateFiles as $rf) @unlink($rf);

// 1. Fetch lucky draw page to obtain valid session cookie & CSRF token
$ch = curl_init("{$baseUrl}/umrah-package-lucky-draw");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => true,
    CURLOPT_COOKIEJAR => '', // In-memory session cookies
]);
$pageResp = curl_exec($ch);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$pageBody = substr($pageResp, $headerSize);

preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/', $pageBody, $m);
if (empty($m[1])) {
    echo "FAIL: Could not extract CSRF token from /umrah-package-lucky-draw\n";
    exit(1);
}
$csrfToken = $m[1];
echo "✓ Extracted CSRF token: " . substr($csrfToken, 0, 10) . "...\n";

// Create small valid test image in scratch/tmp
$testPng = __DIR__ . '/test_valid_slip.png';
file_put_contents($testPng, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

// Test A: Valid Submission with PNG screenshot
$cfile = new CURLFile($testPng, 'image/png', 'receipt.png');
$postFieldsA = [
    'csrf_token' => $csrfToken,
    'website_hp' => '',
    'full_name' => 'Usman Tariq',
    'phone' => '03009876543',
    'email' => 'usman.tariq@example.com',
    'cnic_or_passport' => '35202-9876543-1',
    'mailing_address' => 'House 45, Street 10, F-8/2, Islamabad, Pakistan',
    'payment_screenshot' => $cfile
];

curl_setopt_array($ch, [
    CURLOPT_URL => "{$baseUrl}/api/v1/lucky-draw/submit",
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $postFieldsA,
    CURLOPT_HTTPHEADER => ['X-Requested-With: XMLHttpRequest']
]);
$resA = curl_exec($ch);
$codeA = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$jsonA = json_decode(substr($resA, curl_getinfo($ch, CURLINFO_HEADER_SIZE)), true);

if ($codeA === 200 && !empty($jsonA['success']) && !empty($jsonA['entry_code'])) {
    echo "✓ Test A (Valid submission): PASS (HTTP 200, Entry: {$jsonA['entry_code']})\n";
} else {
    echo "❌ Test A failed: HTTP {$codeA}, response: " . substr($resA, curl_getinfo($ch, CURLINFO_HEADER_SIZE)) . "\n";
    @unlink($testPng);
    exit(1);
}

// Test B: Invalid File Format (.txt file)
$testTxt = __DIR__ . '/fake_slip.txt';
file_put_contents($testTxt, 'This is plain text not an image');
$cfileTxt = new CURLFile($testTxt, 'text/plain', 'fake_slip.txt');

$postFieldsB = [
    'csrf_token' => $jsonA['new_csrf_token'] ?? $csrfToken,
    'full_name' => 'Zubair Ahmed',
    'phone' => '03121234567',
    'email' => 'zubair@example.com',
    'cnic_or_passport' => '35201-1111111-1',
    'mailing_address' => 'Sample Address in Lahore Pakistan',
    'payment_screenshot' => $cfileTxt
];

curl_setopt_array($ch, [
    CURLOPT_URL => "{$baseUrl}/api/v1/lucky-draw/submit",
    CURLOPT_POSTFIELDS => $postFieldsB
]);
$resB = curl_exec($ch);
$codeB = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$jsonB = json_decode(substr($resB, curl_getinfo($ch, CURLINFO_HEADER_SIZE)), true);
@unlink($testTxt);

if ($codeB === 400 && !empty($jsonB['errors']['payment_screenshot'])) {
    echo "✓ Test B (Invalid file type rejection): PASS (HTTP 400, rejected text/plain)\n";
} else {
    echo "❌ Test B failed: Expected 400, got {$codeB}\n";
    @unlink($testPng);
    exit(1);
}

// Test C: Invalid CSRF Token
$chC = curl_init("{$baseUrl}/api/v1/lucky-draw/submit");
$cfileC = new CURLFile($testPng, 'image/png', 'receipt.png');
curl_setopt_array($chC, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => [
        'csrf_token' => 'tampered_invalid_csrf_token',
        'full_name' => 'Attacker',
        'phone' => '03001234567',
        'email' => 'attacker@example.com',
        'cnic_or_passport' => '35201-2222222-2',
        'mailing_address' => 'Some address here min 10 chars',
        'payment_screenshot' => $cfileC
    ]
]);
$resC = curl_exec($chC);
$codeC = curl_getinfo($chC, CURLINFO_HTTP_CODE);
curl_close($chC);

if ($codeC === 403) {
    echo "✓ Test C (CSRF rejection): PASS (HTTP 403)\n";
} else {
    echo "❌ Test C failed: Expected 403, got {$codeC}\n";
    @unlink($testPng);
    exit(1);
}

// Test D: Oversized File (> 1MB)
$bigFile = __DIR__ . '/oversized_slip.jpg';
$fp = fopen($bigFile, 'w');
// Write 1.2MB of dummy data
for ($i = 0; $i < 1200; $i++) {
    fwrite($fp, str_repeat('A', 1024));
}
fclose($fp);

$cfileBig = new CURLFile($bigFile, 'image/jpeg', 'big_slip.jpg');
$postFieldsD = [
    'csrf_token' => $jsonA['new_csrf_token'] ?? $csrfToken,
    'full_name' => 'Oversized Tester',
    'phone' => '03001234567',
    'email' => 'over@example.com',
    'cnic_or_passport' => '35201-3333333-3',
    'mailing_address' => 'Address for oversized file test',
    'payment_screenshot' => $cfileBig
];

curl_setopt_array($ch, [
    CURLOPT_URL => "{$baseUrl}/api/v1/lucky-draw/submit",
    CURLOPT_POSTFIELDS => $postFieldsD
]);
$resD = curl_exec($ch);
$codeD = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$jsonD = json_decode(substr($resD, curl_getinfo($ch, CURLINFO_HEADER_SIZE)), true);
@unlink($bigFile);

if ($codeD === 400 && !empty($jsonD['errors']['payment_screenshot'])) {
    echo "✓ Test D (Oversized file rejection >1MB): PASS (HTTP 400)\n";
} else {
    echo "❌ Test D failed: Expected 400 for >1MB file, got {$codeD}\n";
    @unlink($testPng);
    exit(1);
}

// Test E: Verify Temporary File Storage Privacy (zero disk storage policy)
$tmpSlips = glob(__DIR__ . '/../public_html/storage/tmp/slip_*');
if (empty($tmpSlips)) {
    echo "✓ Test E (Privacy enforcement): PASS (0 temporary payment slips remaining on disk)\n";
} else {
    echo "❌ Test E failed: Found " . count($tmpSlips) . " leaked temporary slip files in storage/tmp/\n";
    @unlink($testPng);
    exit(1);
}

// Test F: Verify Mail Outbox Privacy (zero binary/base64 attachment storage in log driver)
$outboxFiles = glob(__DIR__ . '/../public_html/storage/mail-outbox/*.html');
$leakedBinary = 0;
foreach ($outboxFiles as $of) {
    $content = file_get_contents($of);
    if (strpos($content, 'data:image/') !== false || strpos($content, 'base64,') !== false) {
        $leakedBinary++;
    }
}
$outboxJsonFiles = glob(__DIR__ . '/../public_html/storage/mail-outbox/*.json');
foreach ($outboxJsonFiles as $oj) {
    $meta = json_decode(file_get_contents($oj), true);
    if (isset($meta['attachment_data']) || isset($meta['attachment_base64'])) {
        $leakedBinary++;
    }
}
if ($leakedBinary === 0) {
    echo "✓ Test F (Outbox Privacy): PASS (0 binary/base64 attachments stored in outbox logs)\n";
} else {
    echo "❌ Test F failed: Found {$leakedBinary} outbox entries containing leaked binary data\n";
    @unlink($testPng);
    exit(1);
}

@unlink($testPng);
curl_close($ch);

echo "All Lucky Draw API tests passed successfully!\n";
exit(0);
