<?php
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * Marvelous Travel Services — Comprehensive Security Sweep Tool
 */
require_once __DIR__ . '/../public_html/includes/bootstrap.php';

$baseUrl = getenv('APP_URL') ?: 'http://127.0.0.1:8000';
echo "Running MTS Security Sweep against {$baseUrl}...\n";
echo str_repeat('=', 65) . "\n";

$tests = [
    // [Path, Expected HTTP status or condition, Description]
    ['/.env', [403, 404], 'Environment file blocked'],
    ['/test.json', [403, 404], 'JSON source file blocked'],
    ['/test.sql', [403, 404], 'SQL dump file blocked'],
    ['/storage/data/admin_users.json', [403, 404], 'Admin credentials file blocked'],
    ['/storage/data/lucky_draw_entries.json', [403, 404], 'Lucky draw entries file blocked'],
    ['/storage/mail-outbox/', [403, 404], 'Mail outbox directory blocked'],
    ['/storage/versions/', [403, 404], 'Version snapshots directory blocked'],
    ['/includes/bootstrap.php', [403, 404], 'Direct include file blocked'],
    ['/templates/pages/home.php', [403, 404], 'Direct template file blocked'],
    ['/admin-editor/dashboard', [302], 'Admin dashboard requires active session'],
    ['/robots.txt', [200], 'Robots.txt available'],
    ['/sitemap.xml', [200], 'Sitemap.xml available']
];

$passed = 0;
$failed = 0;

foreach ($tests as $t) {
    list($path, $expectedCodes, $desc) = $t;
    $ch = curl_init("{$baseUrl}{$path}");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 5
    ]);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if (in_array($code, $expectedCodes, true)) {
        echo "  [PASS] {$path} -> HTTP {$code} ({$desc})\n";
        $passed++;
    } else {
        echo "  [FAIL] {$path} -> Expected " . implode('/', $expectedCodes) . ", got {$code} ({$desc})\n";
        $failed++;
    }
}

// Check Security Headers on Home Page
$ch = curl_init("{$baseUrl}/");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => true,
    CURLOPT_TIMEOUT => 5
]);
$resp = curl_exec($ch);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$headers = substr($resp, 0, $headerSize);
curl_close($ch);

$secHeaders = [
    'x-frame-options' => 'SAMEORIGIN',
    'x-content-type-options' => 'nosniff',
    'referrer-policy' => 'strict-origin-when-cross-origin'
];

foreach ($secHeaders as $h => $val) {
    if (stripos($headers, "{$h}: {$val}") !== false) {
        echo "  [PASS] Security Header '{$h}: {$val}' present\n";
        $passed++;
    } else {
        echo "  [FAIL] Security Header '{$h}' missing or mismatched\n";
        $failed++;
    }
}

echo str_repeat('=', 65) . "\n";
echo "Security Sweep Results: {$passed} Passed, {$failed} Failed.\n";
exit($failed === 0 ? 0 : 1);
