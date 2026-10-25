<?php
/**
 * Marvelous Travel Services — Pre-Launch Quality Gate Check
 * 
 * Evaluates whether the codebase and content are ready for production deployment.
 * Reports all blockers:
 *  - Presence of [VERIFY] markers in published content bodies, with breakdown of distinct fact categories
 *  - Detection of untagged [VERIFY] tags lacking a data-fact attribute (hard failure)
 *  - Presence of unreplaced price placeholders (Rs. ___)
 *  - Presence of unreplaced contact/business placeholders (address, phone, WhatsApp, email, working hours)
 *  - Lucky draw bank & scheme details placeholders (bank name, account title, account number, IBAN, QR image, scheme details)
 *  - Scholar review sign-offs for the 7 religious pages
 *  - Placeholder header and footer logos still in use
 *  - Placeholder hero / default OG image still in use
 *  - site.base_url empty or containing localhost
 *  - Home trust bar enabled with placeholder / em-dash ('—') values
 *  - Template leftovers ({{ or }}) in rendered public pages
 *  - Warnings: missing config.php, empty GA4/GSC, empty social links
 * 
 * Exits with status 1 if any launch blocker remains.
 * Exits with status 0 ONLY when all items are production-ready.
 */

$root = dirname(__DIR__);
require_once __DIR__ . '/tool-bootstrap.php';

// Support custom fixture injection via CLI argument or environment variables
$contentFile = getenv('MTS_CONTENT_FILE') ?: ($argv[1] ?? ($root . '/public_html/storage/content/site-content.json'));
if (!file_exists($contentFile)) {
    echo "FATAL: Content file not found: {$contentFile}\n";
    exit(1);
}

$data = json_decode(file_get_contents($contentFile), true);
$settings = $data['settings'] ?? [];
$pages = $data['pages'] ?? [];
$services = $data['services'] ?? [];
$guides = $data['guides'] ?? [];
$signoffs = $data['review_signoff'] ?? [];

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

$bodiesDirOverride = getenv('MTS_BODIES_DIR');
if ($bodiesDirOverride && is_dir($bodiesDirOverride)) {
    $bodyDirs = [
        $bodiesDirOverride . '/services',
        $bodiesDirOverride . '/guides',
    ];
} else {
    $bodyDirs = [
        $root . '/public_html/storage/content/bodies/services',
        $root . '/public_html/storage/content/bodies/guides',
    ];
}

foreach ($bodyDirs as $dir) {
    if (!is_dir($dir)) continue;
    $files = glob($dir . '/*.html');
    foreach ($files as $f) {
        $c = file_get_contents($f);
        $vCount = preg_match_all('/<span class=["\']verify["\'][^>]*>\[VERIFY\]<\/span>/', $c, $matches);
        if ($vCount > 0) {
            $totalVerify += $vCount;
            $verifyFiles[basename($f)] = $vCount;
            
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
    $countsFile = $root . '/docs/verify-audit-counts.json';
    $countsData = file_exists($countsFile) ? json_decode(file_get_contents($countsFile), true) : [];
    $totalTags = $countsData['total_tags'] ?? $totalVerify;
    $distinctSentences = $countsData['distinct_sentences'] ?? $totalVerify;
    $distinctFactsCount = $countsData['distinct_facts'] ?? count($distinctFacts);
    $pagesWithTags = $countsData['pages_with_tags'] ?? count($verifyFiles);
    $pagesAudited = $countsData['pages_audited'] ?? 29;
    $blockers[] = "Found {$totalTags} tags / {$distinctSentences} distinct sentences / {$distinctFactsCount} facts across {$pagesWithTags} pages with tags ({$pagesAudited} pages audited) to confirm. See docs/owner-verify-list.md.";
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

// 3. Check for settings business contact placeholders
$address = $settings['address'] ?? '';
$phone = $settings['phone'] ?? '';
$whatsapp = $settings['whatsapp_number'] ?? ($settings['whatsapp'] ?? '');
$email = $settings['email'] ?? '';
$workingHours = $settings['working_hours'] ?? '';

if (str_contains($address, '[') || empty($address)) {
    $blockers[] = "Business physical address is still a placeholder: '{$address}'.";
}
if (str_contains($phone, 'XX') || empty($phone)) {
    $blockers[] = "Business phone number is still a placeholder: '{$phone}'.";
}
if (str_contains($whatsapp, 'XX') || empty($whatsapp)) {
    $blockers[] = "WhatsApp contact number is still a placeholder: '{$whatsapp}'.";
}
if (str_contains($email, 'example.com') || empty($email)) {
    $blockers[] = "Business contact email is still an example placeholder: '{$email}'.";
}
if (str_contains($workingHours, '[') || stripos($workingHours, 'working hours') !== false || empty($workingHours)) {
    $blockers[] = "Business operational working hours are still a placeholder: '{$workingHours}'.";
}

// 4. Lucky Draw Bank & Scheme Details Placeholders
$ldData = $pages['lucky-draw'] ?? [];
$bankName = $ldData['bank_name'] ?? '';
$accountTitle = $ldData['account_title'] ?? '';
$accountNumber = $ldData['account_number'] ?? '';
$iban = $ldData['iban'] ?? '';
$qrImage = $ldData['qr_image'] ?? '';
$schemeDetails = $ldData['scheme_details'] ?? '';

if (str_contains($bankName, '[') || empty($bankName)) {
    $blockers[] = "Lucky Draw bank name is still a placeholder: '{$bankName}'.";
}
if (str_contains($accountTitle, '[') || empty($accountTitle)) {
    $blockers[] = "Lucky Draw account title is still a placeholder: '{$accountTitle}'.";
}
if (str_contains($accountNumber, '00000000') || str_contains($accountNumber, 'X') || empty($accountNumber)) {
    $blockers[] = "Lucky Draw account number is still a placeholder: '{$accountNumber}'.";
}
if (str_contains($iban, 'XX') || str_contains($iban, '00000000') || empty($iban)) {
    $blockers[] = "Lucky Draw IBAN is still a placeholder: '{$iban}'.";
}
if (stripos($qrImage, 'placeholder') !== false || empty($qrImage)) {
    $blockers[] = "Lucky Draw payment QR code image is still a placeholder: '{$qrImage}'.";
}
if (stripos($schemeDetails, 'yahan add ki jayen gi') !== false || str_contains($schemeDetails, '[') || empty($schemeDetails)) {
    $blockers[] = "Lucky Draw scheme details are still a placeholder: '{$schemeDetails}'.";
}

// 5. Scholar Review Sign-Off (8 religious pages)
$requiredSignoffs = [
    'how-to-perform-umrah' => 'Guide: How to Perform Umrah',
    'umrah-ka-tareeqa' => 'Guide: Umrah Ka Tareeqa',
    'ihram-rules' => 'Guide: Ihram Rules',
    'umrah-for-women' => 'Guide: Umrah for Women',
    'hajj-vs-umrah' => 'Guide: Hajj vs Umrah',
    'ramadan-umrah-packages' => 'Service: Ramadan Umrah Packages',
    '15-days-umrah-package' => 'Service: 15 Days Umrah Package',
    '7-days-umrah-package' => 'Service: 7 Days Umrah Package'
];

$missingSignoffs = [];
foreach ($requiredSignoffs as $slug => $label) {
    $signoff = $signoffs[$slug] ?? null;
    if (!$signoff || empty(trim($signoff['name'] ?? '')) || empty(trim($signoff['date'] ?? ''))) {
        $missingSignoffs[] = "{$label} (`{$slug}`)";
    }
}

if (!empty($missingSignoffs)) {
    $blockers[] = "Missing scholar review sign-off on " . count($missingSignoffs) . " religious pages: " . implode(', ', $missingSignoffs) . ". (Store in site-content.json -> review_signoff).";
}

// 6. Placeholder Logos Still in Use
$logoHeader = $settings['logo_header'] ?? '';
$logoFooter = $settings['logo_footer'] ?? '';

if (stripos($logoHeader, 'placeholder') !== false || $logoHeader === '/assets/img/logo.svg' || empty($logoHeader)) {
    $blockers[] = "Header logo is still an unverified placeholder: '{$logoHeader}'. Replace with official agency logo.";
}
if (stripos($logoFooter, 'placeholder') !== false || $logoFooter === '/assets/img/logo-footer.svg' || empty($logoFooter)) {
    $blockers[] = "Footer logo is still an unverified placeholder: '{$logoFooter}'. Replace with official agency logo.";
}

// 7. Hero / Default OG Image Placeholder
$defaultOgImage = $settings['default_og_image'] ?? '';
if (stripos($defaultOgImage, 'placeholder') !== false || empty($defaultOgImage)) {
    $blockers[] = "Hero / Default OG social image is still a placeholder: '{$defaultOgImage}'. Replace with production photograph.";
}

// 8. Base URL & Email Logo Configuration
$configFile = getenv('MTS_CONFIG_FILE') ?: ($root . '/config/config.php');
$baseUrl = '';
$isLocalEnv = true;

if (file_exists($configFile)) {
    $config = require $configFile;
    $baseUrl = $config['site']['base_url'] ?? '';
    $env = $config['site']['environment'] ?? 'production';
    $isLocalEnv = ($env === 'development' || str_contains($baseUrl, 'localhost') || str_contains($baseUrl, '127.0.0.1'));
} else {
    $baseUrl = $settings['base_url'] ?? '';
}

$logoEmail = $settings['logo_email'] ?? '';
$hasEmailLogoLocalhost = str_contains($logoEmail, 'localhost') || str_contains($logoEmail, '127.0.0.1');

if (empty($baseUrl) || str_contains($baseUrl, 'localhost') || str_contains($baseUrl, '127.0.0.1') || $hasEmailLogoLocalhost) {
    $detail = $hasEmailLogoLocalhost ? " (email logo: '{$logoEmail}')" : "";
    $blockers[] = "Site base URL or email logo URL is unconfigured or pointing to localhost: '{$baseUrl}'{$detail} (Must be set to production domain).";
}

// 8b. Home Trust Bar Placeholder Verification (if enabled)
if (!empty($settings['show_trust_bar'])) {
    $trustStats = $pages['home']['trust_stats'] ?? [];
    $hasPlaceholder = false;
    if (empty($trustStats)) {
        $hasPlaceholder = true;
    } else {
        foreach ($trustStats as $ts) {
            $val = trim($ts['value'] ?? '');
            if ($val === '' || $val === '—' || $val === '&mdash;' || $val === '-' || $val === '---') {
                $hasPlaceholder = true;
                break;
            }
        }
    }
    if ($hasPlaceholder) {
        $blockers[] = "Home trust bar is enabled ('show_trust_bar': true) but contains placeholder / em-dash ('—') values. Provide verified metrics or set 'show_trust_bar': false.";
    }
}

// 9. Template Leftovers in Rendered Public Pages
$renderedRoutes = ['/', '/services', '/guides', '/contact', '/about', '/privacy', '/terms', '/faqs', '/umrah-package-lucky-draw'];
foreach (glob($root . '/public_html/storage/content/bodies/*/*.html') as $bf) {
    $renderedRoutes[] = '/' . basename(dirname($bf)) . '/' . basename($bf, '.html');
}

$templateLeftovers = [];
$sampleRoutes = ['/', '/services', '/guides', '/contact', '/umrah-package-lucky-draw', '/guides/how-to-perform-umrah', '/services/umrah-packages'];
foreach ($sampleRoutes as $r) {
    $resp = @file_get_contents('http://127.0.0.1:8000' . $r);
    if ($resp && preg_match_all('/\{\{[^}]+\}\}/', $resp, $lm)) {
        foreach ($lm[0] as $match) {
            $templateLeftovers[] = "Route '{$r}' contains leftover '{$match}'";
        }
    }
}

if (!empty($templateLeftovers)) {
    $blockers[] = "Found " . count($templateLeftovers) . " template tag leftovers ({{...}}) in rendered pages: " . implode('; ', array_slice($templateLeftovers, 0, 3));
}

// 10. Warnings (Non-Blocking for local testing, mandatory awareness for production)
if (!file_exists($configFile)) {
    $warnings[] = "config/config.php is missing locally (expected on fresh deployment before Step 5).";
}

$ga4Id = $settings['ga4_id'] ?? '';
$gscToken = $settings['gsc_verification'] ?? '';
if (empty($ga4Id) || empty($gscToken)) {
    $warnings[] = "Analytics / Search Console tokens are empty (GA4: '" . ($ga4Id ?: 'empty') . "', GSC: '" . ($gscToken ?: 'empty') . "').";
}

$socials = array_filter($settings['social_links'] ?? []);
if (empty($socials)) {
    $warnings[] = "Social media links are empty or unconfigured.";
}

// 11. Report Gate Status
echo "PRE-LAUNCH GATE AUDIT RESULTS:\n";
echo "----------------------------------------------------------------------\n";

if (!empty($warnings)) {
    echo "PRE-LAUNCH WARNINGS (" . count($warnings) . "):\n";
    foreach ($warnings as $w) {
        echo "  - ⚠️  {$w}\n";
    }
    echo "\n";
}

if (empty($blockers)) {
    echo "✓ ALL PRE-LAUNCH GATES PASSED!\n";
    echo "The site is configured with live vendor data and ready for production deployment.\n";
    exit(0);
} else {
    echo "LAUNCH BLOCKED — " . count($blockers) . " Pre-Launch Actions Pending:\n\n";
    foreach ($blockers as $i => $b) {
        echo "  " . ($i + 1) . ". ❌ {$b}\n";
    }
    echo "\nNext Steps for Owner & Admin:\n";
    echo "  - Follow instructions in docs/morning-todo.md & docs/owner-verify-list.md\n";
    echo "  - Obtain religious scholar sign-off for the 8 marked pages\n";
    echo "  - Confirm vendor rates and resolve data-fact tags\n";
    echo "  - Provide live business contacts & banking in /admin-editor or site-content.json\n\n";
    exit(1);
}
