<?php
/**
 * Marvelous Travel Services — Pre-Launch Quality Gate Check
 * 
 * Evaluates whether the codebase and content are ready for production deployment.
 * Reports all blockers:
 *  - Presence of [VERIFY] markers in published content bodies, with breakdown of distinct fact categories
 *  - Detection of untagged [VERIFY] tags lacking a data-fact attribute (hard failure)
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

// 1. Check for [VERIFY] markers and data-fact attributes
$totalVerify = 0;
$untaggedVerify = 0;
$verifyFiles = [];
$distinctFacts = [];

$bodyDirs = [
    $root . '/public_html/storage/content/bodies/services',
    $root . '/public_html/storage/content/bodies/guides',
];

foreach ($bodyDirs as $dir) {
    if (!is_dir($dir)) continue;
    $files = glob($dir . '/*.html');
    foreach ($files as $f) {
        $c = file_get_contents($f);
        $vCount = preg_match_all('/<span class=["\']verify["\'][^>]*>\[VERIFY\]<\/span>/', $c, $matches);
        if ($vCount > 0) {
            $totalVerify += $vCount;
            $verifyFiles[basename($f)] = $vCount;
            
            // Check for data-fact attribute
            foreach ($matches[0] as $tag) {
                if (preg_match('/data-fact=["\']([^"\']+)["\']/', $tag, $factMatch)) {
                    $distinctFacts[$factMatch[1]] = ($distinctFacts[$factMatch[1]] ?? 0) + 1;
                } else {
                    $untaggedVerify++;
                }
            }
        }
    }
}

if ($untaggedVerify > 0) {
    $blockers[] = "Found {$untaggedVerify} untagged [VERIFY] markers lacking a 'data-fact' attribute (Hard Failure).";
}

if ($totalVerify > 0) {
    $factCount = count($distinctFacts);
    $pageCount = count($verifyFiles);
    
    // Extract sentence count from docs/owner-verify-list.md if present
    $sentenceCount = $totalVerify;
    $verifyDoc = $root . '/docs/owner-verify-list.md';
    if (file_exists($verifyDoc)) {
        if (preg_match('/(\d+)\s+distinct sentences/i', file_get_contents($verifyDoc), $sMatch)) {
            $sentenceCount = (int)$sMatch[1];
        }
    }
    
    $blockers[] = "Found {$factCount} distinct facts / {$totalVerify} tags / {$sentenceCount} sentences to confirm (across {$pageCount} pages). See docs/owner-verify-list.md.";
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
    echo "ALL PRE-LAUNCH GATES PASSED!\n";
    echo "The site is configured with live vendor data and ready for production deployment.\n";
    exit(0);
} else {
    echo "LAUNCH BLOCKED — " . count($blockers) . " Pre-Launch Actions Pending:\n\n";
    foreach ($blockers as $i => $b) {
        echo "  " . ($i + 1) . ". ❌ {$b}\n";
    }
    echo "\nNext Steps for Owner & Admin:\n";
    echo "  - Follow instructions in docs/morning-todo.md & docs/owner-verify-list.md\n";
    echo "  - Confirm vendor rates and resolve data-fact tags\n";
    echo "  - Provide live business contacts in /admin-editor or site-content.json\n\n";
    exit(1);
}
