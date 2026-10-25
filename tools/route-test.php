<?php
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * Marvelous Travel Services — Automated Route & Security Test Runner
 */
$baseUrl = getenv('APP_URL') ?: ($argv[1] ?? 'http://127.0.0.1:8000');
$contentFile = __DIR__ . '/../public_html/storage/content/site-content.json';
if (!file_exists($contentFile)) {
    echo "ERROR: site-content.json not found at {$contentFile}\n";
    exit(1);
}

$siteData = json_decode(file_get_contents($contentFile), true);
$services = array_keys($siteData['services'] ?? []);
$guides = array_keys($siteData['guides'] ?? []);

$routesToTest = [
    '/' => 200,
    '/about' => 200,
    '/services' => 200,
    '/guides' => 200,
    '/faqs' => 200,
    '/contact' => 200,
    '/umrah-package-lucky-draw' => 200,
    '/privacy-policy' => 200,
    '/terms' => 200,
    '/non-existent-page-test-404' => 404,
    '/storage/content/site-content.json' => 403,
    '/includes/bootstrap.php' => 403,
    '/templates/pages/home.php' => 403,
];

foreach ($services as $slug) {
    $routesToTest['/services/' . $slug] = 200;
}

foreach ($guides as $slug) {
    $routesToTest['/guides/' . $slug] = 200;
}

echo "Starting route tests against {$baseUrl} (" . count($routesToTest) . " total endpoints)...\n";
echo str_repeat('-', 70) . "\n";

$passed = 0;
$failed = 0;

foreach ($routesToTest as $path => $expectedCode) {
    $url = $baseUrl . $path;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_NOBODY => false,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_USERAGENT => 'MTS-RouteTester/1.0',
    ]);
    $response = curl_exec($ch);
    $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $body = substr($response, $headerSize);
    $err = curl_error($ch);
    curl_close($ch);

    $isOk = ($statusCode === $expectedCode);
    
    // Check for raw fatal errors/exceptions in body if status was 200
    $hasFatal = false;
    if ($statusCode === 200) {
        if (stripos($body, 'Fatal error') !== false || stripos($body, 'Parse error') !== false || stripos($body, 'Uncaught Exception') !== false) {
            $isOk = false;
            $hasFatal = true;
        }
    }

    if ($isOk) {
        $passed++;
        printf("  [PASS] %-48s -> %d\n", $path, $statusCode);
    } else {
        $failed++;
        $reason = $err ?: ($hasFatal ? "PHP Fatal Error in body" : "Got {$statusCode}, expected {$expectedCode}");
        printf("  [FAIL] %-48s -> %s\n", $path, $reason);
    }
}

echo str_repeat('-', 70) . "\n";
echo "Results: {$passed} passed, {$failed} failed.\n";

exit($failed > 0 ? 1 : 0);
