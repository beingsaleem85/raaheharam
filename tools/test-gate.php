<?php
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * Marvelous Travel Services — Pre-Launch Gate Test Harness
 * 
 * Verifies that tools/prelaunch-gate.php:
 *  (A) Triggers every single expected blocker against the current unconfigured repository state.
 *  (B) Fully passes (Exit code 0) against a complete, verified production fixture.
 */

$root = dirname(__DIR__);
$phpCli = PHP_BINARY;

echo "======================================================================\n";
echo "  MARVELOUS TRAVEL SERVICES — GATE HARNESS TEST SUITE\n";
echo "======================================================================\n\n";

// ---------------------------------------------------------------------
// TEST A: Current Placeholder State (Must Fail with Every Named Blocker)
// ---------------------------------------------------------------------
echo ">>> RUNNING TEST A: Current Repository Placeholder State...\n";
$cmdA = escapeshellcmd($phpCli) . ' ' . escapeshellarg($root . '/tools/prelaunch-gate.php');
exec($cmdA, $outputA, $codeA);
$textA = implode("\n", $outputA);

echo $textA . "\n\n";

if ($codeA !== 1) {
    echo "❌ TEST A FAILED: Expected exit code 1, got {$codeA}\n";
    exit(1);
}

$expectedBlockers = [
    'sentences to confirm' => '[VERIFY] markers blocker',
    'Rs. ___' => 'Pricing placeholders blocker',
    'address is still a placeholder' => 'Address placeholder blocker',
    'phone number is still a placeholder' => 'Phone placeholder blocker',
    'WhatsApp contact number is still a placeholder' => 'WhatsApp placeholder blocker',
    'email is still an example placeholder' => 'Email placeholder blocker',
    'working hours are still a placeholder' => 'Working hours placeholder blocker',
    'Lucky Draw bank name is still a placeholder' => 'Lucky Draw bank name blocker',
    'Lucky Draw account title is still a placeholder' => 'Lucky Draw account title blocker',
    'Lucky Draw account number is still a placeholder' => 'Lucky Draw account number blocker',
    'Lucky Draw IBAN is still a placeholder' => 'Lucky Draw IBAN blocker',
    'Lucky Draw payment QR code image is still a placeholder' => 'Lucky Draw QR image blocker',
    'Lucky Draw scheme details are still a placeholder' => 'Lucky Draw scheme details blocker',
    'Missing scholar review sign-off' => 'Scholar sign-off blocker',
    'Header logo is still an unverified placeholder' => 'Header logo placeholder blocker',
    'Footer logo is still an unverified placeholder' => 'Footer logo placeholder blocker',
    'Hero / Default OG social image is still a placeholder' => 'Hero/OG image placeholder blocker',
    'Site base URL is unconfigured' => 'Base URL localhost blocker'
];

$missingExpected = [];
foreach ($expectedBlockers as $needle => $label) {
    if (stripos($textA, $needle) === false) {
        $missingExpected[] = $label . " (Search term: '{$needle}')";
    }
}

if (!empty($missingExpected)) {
    echo "❌ TEST A FAILED: The following expected blockers were not triggered:\n";
    foreach ($missingExpected as $m) echo "  - {$m}\n";
    exit(1);
}

echo "✓ TEST A PASSED: All " . count($expectedBlockers) . " required blockers were triggered and confirmed!\n\n";

// ---------------------------------------------------------------------
// TEST B: Complete Production Fixture (Must Exit 0: ALL GATES PASSED)
// ---------------------------------------------------------------------
echo ">>> RUNNING TEST B: Complete Production Fixture State...\n";

$tempDir = sys_get_temp_dir() . '/mts_gate_test_' . uniqid();
mkdir($tempDir, 0777, true);
mkdir($tempDir . '/bodies/services', 0777, true);
mkdir($tempDir . '/bodies/guides', 0777, true);

// 1. Copy bodies and strip [VERIFY] tags & Rs. ___ placeholders
foreach (glob($root . '/public_html/storage/content/bodies/services/*.html') as $bf) {
    $c = file_get_contents($bf);
    $c = preg_replace('/<span class=["\']verify["\'][^>]*>\[VERIFY\]<\/span>/', '', $c);
    $c = str_replace('Rs. ___', 'Rs. 450,000', $c);
    file_put_contents($tempDir . '/bodies/services/' . basename($bf), $c);
}

foreach (glob($root . '/public_html/storage/content/bodies/guides/*.html') as $bf) {
    $c = file_get_contents($bf);
    $c = preg_replace('/<span class=["\']verify["\'][^>]*>\[VERIFY\]<\/span>/', '', $c);
    $c = str_replace('Rs. ___', 'Rs. 450,000', $c);
    file_put_contents($tempDir . '/bodies/guides/' . basename($bf), $c);
}

// 2. Build complete fixture site-content.json
$baseContent = json_decode(file_get_contents($root . '/public_html/storage/content/site-content.json'), true);
$prodContent = $baseContent;

$prodContent['settings']['address'] = "Suite 402, Al-Hafeez Executive, Firdous Market, Gulberg III";
$prodContent['settings']['phone'] = "+92 300 8472910";
$prodContent['settings']['whatsapp'] = "+92 300 8472910";
$prodContent['settings']['whatsapp_number'] = "+92 300 8472910";
$prodContent['settings']['email'] = "contact@marveloustravelservices.com";
$prodContent['settings']['working_hours'] = "Monday to Saturday: 9:00 AM – 6:00 PM PKT";
$prodContent['settings']['logo_header'] = "/assets/img/marvelous-travel-logo.png";
$prodContent['settings']['logo_footer'] = "/assets/img/marvelous-travel-footer-logo.png";
$prodContent['settings']['default_og_image'] = "/assets/img/makkah-haram-banner.jpg";

$prodContent['pages']['lucky-draw']['bank_name'] = "Bank Alfalah Islamic";
$prodContent['pages']['lucky-draw']['account_title'] = "Marvelous Travel Services (Pvt) Ltd";
$prodContent['pages']['lucky-draw']['account_number'] = "55120192837465";
$prodContent['pages']['lucky-draw']['iban'] = "PK62ALFH55120192837465";
$prodContent['pages']['lucky-draw']['qr_image'] = "/assets/img/live-alfalah-payment-qr.png";
$prodContent['pages']['lucky-draw']['scheme_details'] = "Official promotional balloting scheme conducted under registered corporate directives.";

// 3. Religious scholar sign-offs
$religiousPages = [
    'how-to-perform-umrah',
    'umrah-ka-tareeqa',
    'ihram-rules',
    'umrah-for-women',
    'hajj-vs-umrah',
    'ramadan-umrah-packages',
    '15-days-umrah-package',
    '7-days-umrah-package'
];

$prodContent['review_signoff'] = [];
foreach ($religiousPages as $rp) {
    $prodContent['review_signoff'][$rp] = [
        'name' => 'Mufti Muhammad Tariq (Darul Ifta)',
        'date' => '2026-10-24',
        'status' => 'approved'
    ];
}

$fixtureContentFile = $tempDir . '/site-content-prod.json';
file_put_contents($fixtureContentFile, json_encode($prodContent, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

// 4. Create mock production config.php
$mockConfig = "<?php
return [
    'site' => [
        'base_url' => 'https://marveloustravelservices.com',
        'environment' => 'production',
        'name' => 'Marvelous Travel Services'
    ],
    'mail' => [
        'smtp_host' => 'smtp.sendgrid.net',
        'smtp_port' => 587,
        'smtp_user' => 'apikey',
        'smtp_pass' => 'dummy_secret',
        'smtp_from' => 'noreply@marveloustravelservices.com'
    ]
];
";
$fixtureConfigFile = $tempDir . '/config.php';
file_put_contents($fixtureConfigFile, $mockConfig);

// Execute prelaunch-gate.php with fixture environments
$cmdB = escapeshellcmd($phpCli) . ' ' . escapeshellarg($root . '/tools/prelaunch-gate.php');

$descriptors = [
    0 => ["pipe", "r"],
    1 => ["pipe", "w"],
    2 => ["pipe", "w"]
];

$envB = array_merge($_ENV, [
    'MTS_CONTENT_FILE' => $fixtureContentFile,
    'MTS_BODIES_DIR' => $tempDir . '/bodies',
    'MTS_CONFIG_FILE' => $fixtureConfigFile
]);

$proc = proc_open($cmdB, $descriptors, $pipes, $root, $envB);
$outputB = stream_get_contents($pipes[1]);
$errorB = stream_get_contents($pipes[2]);
fclose($pipes[0]);
fclose($pipes[1]);
fclose($pipes[2]);
$codeB = proc_close($proc);

echo $outputB . "\n";
if (!empty($errorB)) {
    echo "STDERR:\n" . $errorB . "\n";
}

// Recursive cleanup helper
function rmrf($dir) {
    if (!is_dir($dir)) return;
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $f) {
        $p = "$dir/$f";
        is_dir($p) ? rmrf($p) : unlink($p);
    }
    rmdir($dir);
}
rmrf($tempDir);

if ($codeB !== 0) {
    echo "❌ TEST B FAILED: Expected exit code 0, got {$codeB}\n";
    exit(1);
}

echo "✓ TEST B PASSED: The pre-launch gate exited with code 0 on a fully verified production fixture!\n\n";

// ---------------------------------------------------------------------
// TEST C: Trust Bar Blocker Verification (Must Block when enabled with '—')
// ---------------------------------------------------------------------
echo ">>> RUNNING TEST C: Trust Bar Blocker Verification...\n";

$tempDirC = sys_get_temp_dir() . '/mts_gate_test_c_' . uniqid();
mkdir($tempDirC, 0777, true);
mkdir($tempDirC . '/bodies/services', 0777, true);
mkdir($tempDirC . '/bodies/guides', 0777, true);

// Copy stripped bodies
foreach (glob($root . '/public_html/storage/content/bodies/services/*.html') as $bf) {
    $bc = file_get_contents($bf);
    $bc = preg_replace('/<span class=["\']verify["\'][^>]*>\[VERIFY\]<\/span>/', '', $bc);
    $bc = str_replace('Rs. ___', 'Rs. 450,000', $bc);
    file_put_contents($tempDirC . '/bodies/services/' . basename($bf), $bc);
}
foreach (glob($root . '/public_html/storage/content/bodies/guides/*.html') as $bf) {
    $bc = file_get_contents($bf);
    $bc = preg_replace('/<span class=["\']verify["\'][^>]*>\[VERIFY\]<\/span>/', '', $bc);
    $bc = str_replace('Rs. ___', 'Rs. 450,000', $bc);
    file_put_contents($tempDirC . '/bodies/guides/' . basename($bf), $bc);
}

// Enable show_trust_bar with placeholder '—'
$contentC = $prodContent;
$contentC['settings']['show_trust_bar'] = true;
// Pages home trust_stats already has '—' in baseContent

$fixtureContentFileC = $tempDirC . '/site-content-trustbar-placeholder.json';
file_put_contents($fixtureContentFileC, json_encode($contentC, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

$fixtureConfigFileC = $tempDirC . '/config.php';
file_put_contents($fixtureConfigFileC, $mockConfig);

$cmdC = escapeshellcmd($phpCli) . ' ' . escapeshellarg($root . '/tools/prelaunch-gate.php');
$envC = array_merge($_ENV, [
    'MTS_CONTENT_FILE' => $fixtureContentFileC,
    'MTS_BODIES_DIR' => $tempDirC . '/bodies',
    'MTS_CONFIG_FILE' => $fixtureConfigFileC
]);

$procC = proc_open($cmdC, $descriptors, $pipesC, $root, $envC);
$outputC = stream_get_contents($pipesC[1]);
fclose($pipesC[0]);
fclose($pipesC[1]);
fclose($pipesC[2]);
$codeC = proc_close($procC);

rmrf($tempDirC);

if ($codeC !== 1 || stripos($outputC, 'Home trust bar is enabled') === false) {
    echo "❌ TEST C FAILED: Expected exit code 1 with trust bar blocker, got code {$codeC}\n";
    echo $outputC . "\n";
    exit(1);
}

echo "✓ TEST C PASSED: Trust bar blocker correctly blocked deployment when show_trust_bar was enabled with placeholder values!\n\n";
echo "======================================================================\n";
echo "  SUMMARY: Pre-Launch Gate Test Harness Verified\n";
echo "======================================================================\n";
exit(0);
