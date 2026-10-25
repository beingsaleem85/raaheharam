<?php
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * Marvelous Travel Services — Contact Form Automated Test Suite
 */
$baseUrl = getenv('APP_URL') ?: 'http://127.0.0.1:8000';

echo "Testing Contact Form API against {$baseUrl}...\n";

// 1. Fetch contact page to extract valid session cookie & CSRF token
$ch = curl_init("{$baseUrl}/contact");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => true,
    CURLOPT_COOKIEJAR => '', // Keep in memory
]);
$pageResp = curl_exec($ch);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$pageBody = substr($pageResp, $headerSize);

// Extract CSRF token
preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/', $pageBody, $m);
if (empty($m[1])) {
    echo "FAIL: Could not extract CSRF token from /contact\n";
    exit(1);
}
$csrfToken = $m[1];
echo "✓ Extracted CSRF token: " . substr($csrfToken, 0, 10) . "...\n";

// Test A: Valid POST
curl_setopt_array($ch, [
    CURLOPT_URL => "{$baseUrl}/api/v1/contact/submit",
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'csrf_token' => $csrfToken,
        'website_hp' => '',
        'full_name' => 'Automated Tester',
        'email' => 'tester@example.com',
        'phone' => '03001234567',
        'service' => 'economy-umrah-packages',
        'message' => 'Automated test inquiry verifying contact form flow.'
    ]),
    CURLOPT_HTTPHEADER => ['X-Requested-With: XMLHttpRequest']
]);
$resA = curl_exec($ch);
$codeA = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$jsonA = json_decode(substr($resA, curl_getinfo($ch, CURLINFO_HEADER_SIZE)), true);

if ($codeA === 200 && !empty($jsonA['success'])) {
    echo "✓ Test A (Valid submission): PASS (HTTP 200)\n";
} else {
    echo "❌ Test A failed: HTTP {$codeA}, response: " . substr($resA, curl_getinfo($ch, CURLINFO_HEADER_SIZE)) . "\n";
    exit(1);
}

// Test B: Invalid CSRF Token
$chB = curl_init("{$baseUrl}/api/v1/contact/submit");
curl_setopt_array($chB, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'csrf_token' => 'invalid_csrf_token_value_here',
        'full_name' => 'Hacker Name',
        'email' => 'hack@example.com',
        'message' => 'Should be rejected by CSRF guard.'
    ])
]);
$resB = curl_exec($chB);
$codeB = curl_getinfo($chB, CURLINFO_HTTP_CODE);
curl_close($chB);

if ($codeB === 403) {
    echo "✓ Test B (CSRF rejection): PASS (HTTP 403)\n";
} else {
    echo "❌ Test B failed: Expected 403, got {$codeB}\n";
    exit(1);
}

// Test C: Missing fields (Validation rejection)
curl_setopt_array($ch, [
    CURLOPT_URL => "{$baseUrl}/api/v1/contact/submit",
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'csrf_token' => $jsonA['new_csrf_token'] ?? $csrfToken,
        'full_name' => 'A', // Too short
        'email' => 'invalid-email',
        'message' => 'Short'
    ])
]);
$resC = curl_exec($ch);
$codeC = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$jsonC = json_decode(substr($resC, curl_getinfo($ch, CURLINFO_HEADER_SIZE)), true);

if ($codeC === 400 && !empty($jsonC['errors'])) {
    echo "✓ Test C (Validation rejection): PASS (HTTP 400, " . count($jsonC['errors']) . " errors flagged)\n";
} else {
    echo "❌ Test C failed: Expected 400 with errors, got {$codeC}\n";
    exit(1);
}

// Test D: Honeypot submission
curl_setopt_array($ch, [
    CURLOPT_URL => "{$baseUrl}/api/v1/contact/submit",
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'csrf_token' => $csrfToken,
        'website_hp' => 'http://spam-link.com',
        'full_name' => 'Bot Spammer',
        'email' => 'spammer@example.com',
        'message' => 'Spam content that must be trapped by honeypot.'
    ])
]);
$resD = curl_exec($ch);
$codeD = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$jsonD = json_decode(substr($resD, curl_getinfo($ch, CURLINFO_HEADER_SIZE)), true);
curl_close($ch);

if ($codeD === 200 && !empty($jsonD['success'])) {
    echo "✓ Test D (Honeypot silent trap): PASS (HTTP 200)\n";
} else {
    echo "❌ Test D failed: Expected 200 silent trap, got {$codeD}\n";
    exit(1);
}

echo "All Contact Form API tests passed successfully!\n";
exit(0);
