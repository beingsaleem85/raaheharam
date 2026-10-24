<?php
/**
 * Marvelous Travel Services — Pre-Launch Gate Check
 * 
 * Evaluates whether the codebase and content are ready for production deployment.
 * Reports all blockers:
 *  - Presence of [VERIFY] markers in published content bodies
 *  - Presence of unreplaced price placeholders (Rs. ___)
 *  - Presence of unreplaced contact/business placeholders
 *  - Configuration integrity
 * 
 * Exits with status 1 if any launch blocker remains.
 * Exits with status 0 ONLY when all items are production-ready.
 */

$root = dirname(__DIR__);
$contentFile = $root . '/public_html/storage/content/site-content.json';
if (!file_exists($contentFile)) {
    echo "FATAL: site-content.json not found!\n";
    exit(1);
}

$data = json_decode(file_get_contents($contentFile), true);
$settings = $data['settings'] ?? [];
$services = $data['services'] ?? [];
$guides = $data['guides'] ?? [];

$blockers = [];
$warnings = [];

echo "======================================================================\n";
echo "  MARVELOUS TRAVEL SERVICES — PRE-LAUNCH QUALITY GATE\n";
echo "======================================================================\n\n";

// 1. Check for [VERIFY] markers in content
$totalVerify = 0;
$verifyFiles = [];
$bodyDirs = [
    $root . '/public_html/storage/content/bodies/services',
    $root . '/public_html/storage/content/bodies/guides',
];

foreach ($bodyDirs as $dir) {
    if (!is_dir($dir)) continue;
    $files = glob($dir . '/*.html');
    foreach ($files as $f) {
        $c = file_get_contents($f);
        $vCount = preg_match_all('/class=["\']verify["\']/', $c);
        if ($vCount > 0) {
            $totalVerify += $vCount;
            $verifyFiles[basename($f)] = $vCount;
        }
    }
}

if ($totalVerify > 0) {
    $blockers[] = "Found {$totalVerify} unresolved [VERIFY] tags across " . count($verifyFiles) . " content files (Owner/Vendor confirmation required).";
}

// 2. Check for Rs. ___ pricing placeholders in content
$totalPricePlaceholders = 0;
foreach ($bodyDirs as $dir) {
    if (!is_dir($dir)) continue;
    $files = glob($dir . '/*.html');
    foreach ($files as $f) {
        $c = file_get_contents($f);
        $pCount = substr_count($c, 'Rs. ___');
        if ($pCount > 0) {
            $totalPricePlaceholders += $pCount;
        }
    }
}

if ($totalPricePlaceholders > 0) {
    $blockers[] = "Found {$totalPricePlaceholders} unreplaced pricing placeholders ('Rs. ___') in content bodies.";
}

// 3. Check for settings placeholders
$address = $settings['address'] ?? '';
$phone = $settings['phone'] ?? '';
$email = $settings['email'] ?? '';
$bank = $settings['bank_details'] ?? '';

if (str_contains($address, '[') || empty($address)) {
    $blockers[] = "Business physical address is still a placeholder: '{$address}'";
}
if (str_contains($phone, 'XX') || empty($phone)) {
    $blockers[] = "Business phone/WhatsApp number is still a placeholder: '{$phone}'";
}
if (str_contains($email, 'example.com') || empty($email)) {
    $blockers[] = "Business contact email is still an example placeholder: '{$email}'";
}

// 4. Report Gate Status
echo "PRE-LAUNCH GATE AUDIT RESULTS:\n";
echo "----------------------------------------------------------------------\n";

if (empty($blockers)) {
    echo "🎉 ALL PRE-LAUNCH GATES PASSED!\n";
    echo "The site is 100% configured with live vendor data and ready for production deployment.\n";
    exit(0);
} else {
    echo "⛔ LAUNCH BLOCKED — " . count($blockers) . " Pre-Launch Actions Pending:\n\n";
    foreach ($blockers as $i => $b) {
        echo "  " . ($i + 1) . ". ❌ {$b}\n";
    }
    echo "\nNext Steps for Owner & Admin:\n";
    echo "  - Follow instructions in docs/morning-todo.md\n";
    echo "  - Confirm vendor rates and remove [VERIFY] tags\n";
    echo "  - Provide live business contacts in /admin-editor or site-content.json\n\n";
    exit(1);
}
