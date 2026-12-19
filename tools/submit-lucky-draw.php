<?php
// Security: these utilities are command-line only. Refuse any web request.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * CLI Helper to submit lucky draw entry for testing rate limits
 */
$baseUrl = getenv('APP_URL') ?: 'http://127.0.0.1:8000';

$name = $argv[1] ?? 'Haji Tariq Mehmood';
$phone = $argv[2] ?? '03001234567';
$email = $argv[3] ?? 'tariq@example.com';
$cnic = $argv[4] ?? '35202-1234567-1';

$imgPath = __DIR__ . '/test_valid_slip.png';
if (!file_exists($imgPath)) {
    file_put_contents($imgPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
}

// Fetch fresh CSRF token
$ch = curl_init("{$baseUrl}/umrah-package-lucky-draw");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => '',
    CURLOPT_COOKIEFILE => '',
]);
$html = curl_exec($ch);
preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/', $html, $m);
$csrf = $m[1] ?? '';

// Submit
curl_setopt_array($ch, [
    CURLOPT_URL => "{$baseUrl}/api/lucky-draw-submit.php",
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => [
        'csrf_token' => $csrf,
        'website_hp' => '',
        'full_name' => $name,
        'phone' => $phone,
        'email' => $email,
        'cnic_or_passport' => $cnic,
        'mailing_address' => 'House 14, Street 8, Sector F-8/2, Islamabad, Pakistan',
        'payment_screenshot' => new CURLFile($imgPath, 'image/png', 'receipt.png')
    ]
]);
$resp = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo json_encode(['code' => $code, 'body' => $resp]);
