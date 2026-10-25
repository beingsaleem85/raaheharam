<?php
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * Test Apache .htaccess Live Rules on port 8085
 */
$baseUrl = 'http://127.0.0.1:8085';

$tests = [
    // [URL, expected_code, check_headers]
    ['/', 200, true],
    ['/about', 200, false],
    ['/services/umrah-packages', 200, false],
    ['/guides/how-to-perform-umrah', 200, false],
    ['/contact', 200, false],
    ['/non-existent-test-404', 404, false],
    ['/storage/content/site-content.json', 403, false],
    ['/storage/data/admin_users.json', 403, false],
    ['/storage/data/lucky_draw_entries.json', 403, false],
    ['/storage/mail-outbox/', 403, false],
    ['/storage/versions/', 403, false],
    ['/storage/', 403, false],
    ['/includes/bootstrap.php', 403, false],
    ['/templates/pages/home.php', 403, false],
    ['/test.json', 403, false],
    ['/test.sql', 403, false],
    ['/.env', 403, false],
];

echo "Testing Apache .htaccess live against $baseUrl...\n";
echo str_repeat('=', 65) . "\n";

$passed = 0;
$failed = 0;

foreach ($tests as $t) {
    list($path, $expectedCode, $checkHeaders) = $t;
    $url = $baseUrl . $path;

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = substr($response, 0, $headerSize);
    curl_close($ch);

    if ($httpCode === $expectedCode) {
        echo "  [PASS] $path -> $httpCode\n";
        $passed++;
    } else {
        echo "  [FAIL] $path -> expected $expectedCode, got $httpCode\n";
        $failed++;
    }

    if ($checkHeaders && $httpCode === 200) {
        $secHeaders = [
            'x-frame-options' => 'SAMEORIGIN',
            'x-content-type-options' => 'nosniff',
            'referrer-policy' => 'strict-origin-when-cross-origin'
        ];
        foreach ($secHeaders as $header => $expectedVal) {
            if (stripos($headers, "$header: $expectedVal") !== false) {
                echo "    [PASS] Header $header: $expectedVal\n";
            } else {
                echo "    [FAIL] Missing or mismatch Header $header\n";
                $failed++;
            }
        }
    }
}

echo str_repeat('=', 65) . "\n";
echo "Apache .htaccess Test Results: $passed Passed, $failed Failed.\n";
exit($failed === 0 ? 0 : 1);
