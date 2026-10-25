<?php
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * Marvelous Travel Services — Brand Rename & Logo Replacement Verification Test
 */
require_once __DIR__ . '/../public_html/includes/bootstrap.php';

$baseUrl = getenv('APP_URL') ?: 'http://127.0.0.1:8000';
echo "Testing Brand Rename & Logo Replacement against {$baseUrl}...\n";

$liveFile = __DIR__ . '/../public_html/storage/content/site-content.json';
$origRaw = file_get_contents($liveFile);
$origJson = json_decode($origRaw, true);

$tempBrandName = 'Al-Muntaha Pilgrimage Services';
$tempShortName = 'MPS';
$tempLogo = '/assets/img/logo-test-custom.svg';
$tempVersion = '999888777';

try {
    // 1. Modify brand settings
    $testJson = $origJson;
    $testJson['settings']['site_name'] = $tempBrandName;
    $testJson['settings']['short_name'] = $tempShortName;
    $testJson['settings']['logo_header'] = $tempLogo;
    $testJson['settings']['assets_version'] = $tempVersion;
    file_put_contents($liveFile, json_encode($testJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

    // Clear ContentRepository cache
    $r = new ReflectionClass('ContentRepository');
    $prop = $r->getProperty('data');
    $prop->setAccessible(true);
    $prop->setValue(null, null);

    // 2. Fetch pages via HTTP and assert new brand name & logo
    $testPages = [
        '/' => 'Home',
        '/services' => 'Services Directory',
        '/guides' => 'Guides Directory',
        '/contact' => 'Contact Page'
    ];

    foreach ($testPages as $path => $label) {
        $ch = curl_init("{$baseUrl}{$path}");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true
        ]);
        $html = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200) {
            throw new Error("HTTP {$code} on {$path}");
        }

        if (!str_contains($html, $tempBrandName)) {
            throw new Error("Brand name '{$tempBrandName}' not rendered on {$path} ({$label})");
        }

        if (!str_contains($html, "src=\"{$tempLogo}?v={$tempVersion}\"")) {
            throw new Error("Logo with cache-busting version '{$tempLogo}?v={$tempVersion}' not found on {$path}");
        }

        echo "  [PASS] {$label} ({$path}): Brand name & cache-busted logo verified.\n";
    }

    echo "✓ Test Brand Rename & Logo Replacement: ALL PAGES VERIFIED SUCCESSFULLY!\n";
} finally {
    // 3. Guaranteed Reversion to Original Production State
    file_put_contents($liveFile, $origRaw);
    $prop->setValue(null, null);
    echo "✓ Cleanly reverted brand settings back to production baseline.\n";
}
