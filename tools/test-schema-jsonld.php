<?php
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * Test JSON-LD Schema Validity and Compliance across all page types
 */
$baseUrl = getenv('APP_URL') ?: 'http://127.0.0.1:8000';

$urls = [
    '/' => 'home',
    '/about' => 'about',
    '/services' => 'services',
    '/services/umrah-packages' => 'service-detail',
    '/guides' => 'guides',
    '/guides/how-to-perform-umrah' => 'guide-detail',
    '/umrah-package-lucky-draw' => 'lucky-draw',
    '/contact' => 'contact',
];

echo "Testing JSON-LD Schemas against {$baseUrl}...\n";
echo str_repeat('=', 65) . "\n";

$passed = 0;
$failed = 0;

foreach ($urls as $path => $pageName) {
    $url = $baseUrl . $path;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    $html = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code !== 200) {
        echo "  [FAIL] {$path}: HTTP {$code}\n";
        $failed++;
        continue;
    }

    if (!preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches)) {
        echo "  [FAIL] {$path}: No JSON-LD script found\n";
        $failed++;
        continue;
    }

    $rawJson = trim($matches[1]);
    $data = json_decode($rawJson, true);

    if ($data === null && json_last_error() !== JSON_ERROR_NONE) {
        echo "  [FAIL] {$path}: Invalid JSON syntax: " . json_last_error_msg() . "\n";
        $failed++;
        continue;
    }

    // Schema audits
    $errors = [];
    $rawText = json_encode($data);

    // 1. Must use Organization, not TravelAgency
    if (strpos($rawText, '"@type":"TravelAgency"') !== false) {
        $errors[] = "Contains deprecated TravelAgency type instead of Organization";
    }

    // 2. Must not contain placeholder values
    if (strpos($rawText, '03XX') !== false) {
        $errors[] = "Contains placeholder phone (03XX)";
    }
    if (strpos($rawText, 'example.com') !== false) {
        $errors[] = "Contains placeholder email (example.com)";
    }
    if (strpos($rawText, '[Office Address') !== false) {
        $errors[] = "Contains placeholder address ([Office Address)";
    }

    // 3. Must not contain SearchAction
    if (strpos($rawText, 'SearchAction') !== false) {
        $errors[] = "Contains unverified SearchAction";
    }

    // 4. Service schema must not have price / offers / rating
    if (isset($data['@graph'])) {
        foreach ($data['@graph'] as $node) {
            if (($node['@type'] ?? '') === 'Service') {
                if (isset($node['offers']) || isset($node['price']) || isset($node['aggregateRating'])) {
                    $errors[] = "Service schema contains price/offers/rating";
                }
            }
        }
    }

    if (empty($errors)) {
        echo "  [PASS] {$path} ({$pageName}): Valid JSON-LD, 0 violations\n";
        $passed++;
    } else {
        echo "  [FAIL] {$path} ({$pageName}): " . implode(', ', $errors) . "\n";
        $failed++;
    }
}

echo str_repeat('=', 65) . "\n";
echo "JSON-LD Test Results: {$passed} Passed, {$failed} Failed.\n";
exit($failed === 0 ? 0 : 1);
