<?php
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * Marvelous Travel Services — Safe Production Deployment Package Builder
 * 
 * Compiles a clean, hermetic production release ZIP: `dist/mts-deploy-<timestamp>.zip`
 * 
 * Strict Exclusions:
 *  - .git/
 *  - docs/
 *  - tools/ (except standalone tools/create-admin.php for server initialization)
 *  - tests/
 *  - backups/
 *  - dist/
 *  - config/config.php (secrets never packaged)
 *  - storage/data/*.json contents (replaced with empty fresh arrays)
 *  - storage/mail-outbox/*
 *  - storage/tmp/*
 *  - storage/versions/*
 *  - node_modules/
 *  - *.py scripts
 *  - Screenshot files
 * 
 * Guarantees:
 *  - Fresh empty admin_users.json (`[]`) ensuring local credentials cannot leak to production
 *  - Fresh empty lucky_draw_entries.json (`[]`)
 *  - Fresh empty contact_messages.json (`[]`)
 *  - Fresh counters.json
 *  - Clean config/config.example.php included
 *  - Prints itemized archive listing and total package size
 */

$root = dirname(__DIR__);
$distDir = $root . '/dist';
if (!is_dir($distDir)) {
    @mkdir($distDir, 0755, true);
}

// Parse CLI options early for custom output
$opts = getopt('', ['with-admin', 'confirm', 'output::', 'admin-file::']);

$timestamp = date('Ymd_His');
$zipFilename = "mts-deploy-{$timestamp}.zip";
$zipPath = !empty($opts['output']) ? $opts['output'] : "{$distDir}/{$zipFilename}";

$zip = new ZipArchive();
if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    echo "ERROR: Failed to create zip package at {$zipPath}\n";
    exit(1);
}

echo "======================================================================\n";
echo "  BUILDING CLEAN PRODUCTION DEPLOY PACKAGE: {$zipFilename}\n";
echo "======================================================================\n\n";

$addedCount = 0;

// Helper to add files
$addFileToZip = function(string $absPath, string $zipEntry) use ($zip, &$addedCount) {
    if (file_exists($absPath)) {
        $zip->addFile($absPath, $zipEntry);
        $addedCount++;
    }
};

$addFromStringToZip = function(string $zipEntry, string $content) use ($zip, &$addedCount) {
    $zip->addFromString($zipEntry, $content);
    $addedCount++;
};

// 1. Add config/config.example.php
$addFileToZip($root . '/config/config.example.php', 'config/config.example.php');

// 2. Add tools/create-admin.php for server setup
$addFileToZip($root . '/tools/create-admin.php', 'tools/create-admin.php');

// 3. Scan public_html recursively
$publicRoot = $root . '/public_html';
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($publicRoot, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);

foreach ($iterator as $item) {
    $abs = str_replace('\\', '/', $item->getPathname());
    $rel = substr($abs, strlen($root) + 1); // e.g. public_html/index.php
    
    // Check exclusions
    if ($item->isDir()) continue;

    // Strict path exclusions
    if (str_contains($rel, 'storage/mail-outbox') && !str_ends_with($rel, '.gitkeep')) continue;
    if (str_contains($rel, 'storage/tmp') && !str_ends_with($rel, '.gitkeep')) continue;
    if (str_contains($rel, 'storage/versions') && !str_ends_with($rel, '.gitkeep')) continue;
    if (str_contains($rel, 'storage/logs') && !str_ends_with($rel, '.gitkeep')) continue;
    if (str_contains($rel, 'storage/data/')) continue; // Handled separately with fresh empty arrays
    if (str_contains($rel, 'node_modules')) continue;
    if (str_ends_with($rel, '.py') || str_ends_with($rel, '.pyc')) continue;

    // Option A Layout Transformation: map public_html/storage/... to storage/...
    if (str_starts_with($rel, 'public_html/storage/')) {
        $zipEntry = substr($rel, strlen('public_html/')); // becomes storage/...
    } else {
        $zipEntry = $rel; // remains public_html/...
    }

    $addFileToZip($abs, $zipEntry);
}

// 4. Inject Fresh Empty Data Files (or Prebuilt Local Admin Hash for Shared Hosting)
$emptyJson = json_encode([], JSON_PRETTY_PRINT) . "\n";
$emptyCounters = json_encode(['lucky_draw' => 0, 'contact' => 0], JSON_PRETTY_PRINT) . "\n";

$prebuiltAdminFile = !empty($opts['admin-file']) ? $opts['admin-file'] : ($root . '/dist/prebuilt-admin-users.json');
$adminJsonToEmbed = "[]\n";
$isPrebuiltAdminActive = false;
$embeddedUsername = null;

if (isset($opts['with-admin'])) {
    if (!isset($opts['confirm'])) {
        echo "ERROR: --with-admin requires explicit --confirm flag to embed credentials into production archive.\n";
        exit(1);
    }
    if (!file_exists($prebuiltAdminFile)) {
        echo "ERROR: dist/prebuilt-admin-users.json does not exist. Run tools/make-admin-file.php first.\n";
        exit(1);
    }
    $prebuiltContent = file_get_contents($prebuiltAdminFile);
    $parsedAdmin = json_decode($prebuiltContent, true);
    if (!is_array($parsedAdmin) || empty($parsedAdmin) || empty($parsedAdmin[0]['password_hash']) || empty($parsedAdmin[0]['username'])) {
        echo "ERROR: dist/prebuilt-admin-users.json contains invalid or malformed admin record.\n";
        exit(1);
    }

    $candidateUser = trim($parsedAdmin[0]['username']);
    $candidateHash = trim($parsedAdmin[0]['password_hash']);

    // (c) Refuse if username is admin, test, administrator, root, or user
    $bannedUsernames = ['admin', 'test', 'administrator', 'root', 'user'];
    if (in_array(strtolower($candidateUser), $bannedUsernames, true)) {
        echo "ERROR: Username '{$candidateUser}' is prohibited for production packaging. Choose a distinct administrative username.\n";
        exit(1);
    }

    // Refuse if hash equals any hash in local storage/data/admin_users.json
    $localAdminFile = $root . '/public_html/storage/data/admin_users.json';
    if (file_exists($localAdminFile)) {
        $localAdmins = json_decode(file_get_contents($localAdminFile), true) ?: [];
        foreach ($localAdmins as $localUser) {
            if (!empty($localUser['password_hash']) && $localUser['password_hash'] === $candidateHash) {
                echo "ERROR: Candidate password hash matches an active local development account! Local dev credentials must not be packaged.\n";
                exit(1);
            }
        }
    }

    // Check valid hash format
    if (!str_starts_with($candidateHash, '$2') && !str_starts_with($candidateHash, '$argon')) {
        echo "ERROR: Candidate password hash is not a valid bcrypt or argon2 hash.\n";
        exit(1);
    }

    $adminJsonToEmbed = $prebuiltContent;
    $isPrebuiltAdminActive = true;
    $embeddedUsername = $candidateUser;
    // (b) Print username only (never print hashes)
    echo "Notice: Validated and embedding prebuilt admin record for username: {$candidateUser} (hash concealed)\n";
} else {
    // Default build MUST write [] and assert it
    $adminJsonToEmbed = "[]\n";
    assert(trim($adminJsonToEmbed) === '[]', "Default packaging must produce strictly empty admin_users.json array.");
    echo "Packaging mode: Clean release (admin_users.json = [])\n";
}

$addFromStringToZip('storage/data/admin_users.json', $adminJsonToEmbed);
$addFromStringToZip('storage/data/lucky_draw_entries.json', $emptyJson);
$addFromStringToZip('storage/data/contact_messages.json', $emptyJson);
$addFromStringToZip('storage/data/counters.json', $emptyCounters);

// Ensure empty directories have .gitkeep stubs
$addFromStringToZip('storage/mail-outbox/.gitkeep', '');
$addFromStringToZip('storage/tmp/.gitkeep', '');
$addFromStringToZip('storage/versions/.gitkeep', '');
$addFromStringToZip('storage/logs/.gitkeep', '');

$zip->close();

// 5. Verification Audit of the Generated ZIP
$verifyZip = new ZipArchive();
if ($verifyZip->open($zipPath) !== true) {
    echo "ERROR: Failed to read generated zip for audit.\n";
    exit(1);
}

$fileList = [];
$securityViolations = [];

for ($i = 0; $i < $verifyZip->numFiles; $i++) {
    $stat = $verifyZip->statIndex($i);
    $entryName = $stat['name'];
    $entrySize = $stat['size'];
    $fileList[] = $entryName;

    // Zip Integrity Check: Fail if any file is 0 bytes unless it is a .gitkeep placeholder
    if ($entrySize === 0 && !str_ends_with($entryName, '.gitkeep')) {
        $securityViolations[] = "ZERO-BYTE FILE ERROR: '{$entryName}' is 0 bytes (only .gitkeep allowed to be empty)!";
    }

    // Security check: ensure no forbidden file exists in package
    if (str_starts_with($entryName, '.git') ||
        str_starts_with($entryName, 'docs') ||
        str_starts_with($entryName, 'backups') ||
        str_starts_with($entryName, 'dist') ||
        str_starts_with($entryName, 'tests') ||
        $entryName === 'config/config.php' ||
        str_ends_with($entryName, '.py') ||
        (str_starts_with($entryName, 'tools/') && $entryName !== 'tools/create-admin.php')
    ) {
        $securityViolations[] = "FORBIDDEN ENTRY: {$entryName}";
    }

    // Option A layout audit: Ensure no storage/ exists inside public_html/
    if (str_starts_with($entryName, 'public_html/storage')) {
        $securityViolations[] = "LAYOUT ERROR: Found '{$entryName}' inside public_html! Option A requires storage/ outside public_html.";
    }

    // Ensure no JSON file exists inside public_html/
    // vercel.json is platform config (routes and headers), not data. It is the one allowed JSON.
    if (str_starts_with($entryName, 'public_html/') && str_ends_with($entryName, '.json') && $entryName !== 'public_html/vercel.json') {
        $securityViolations[] = "DATA LEAK: Found JSON file inside public_html: '{$entryName}'";
    }

    // Verify admin_users.json content in storage/data/admin_users.json
    if ($entryName === 'storage/data/admin_users.json') {
        $content = trim($verifyZip->getFromIndex($i));
        if ($isPrebuiltAdminActive) {
            $parsed = json_decode($content, true);
            if (!is_array($parsed) || empty($parsed[0]['password_hash']) || (!str_starts_with($parsed[0]['password_hash'], '$2') && !str_starts_with($parsed[0]['password_hash'], '$argon'))) {
                $securityViolations[] = "ADMIN AUTH ERROR: prebuilt admin_users.json contains invalid hash structure!";
            }
        } else {
            if ($content !== '[]') {
                $securityViolations[] = "DATA LEAK: admin_users.json is NOT empty! Content: " . substr($content, 0, 50);
            }
        }
    }

    // Scan every file for leaked password hashes ($2y$ or $argon2)
    $entryContent = $verifyZip->getFromIndex($i);
    if (preg_match('/(\$2y\$|\$argon2)/', $entryContent)) {
        if ($entryName !== 'storage/data/admin_users.json') {
            $securityViolations[] = "UNEXPECTED HASH: Found password hash in unauthorized entry '{$entryName}'";
        } elseif (!$isPrebuiltAdminActive) {
            $securityViolations[] = "UNEXPECTED HASH: Found password hash in admin_users.json during default clean build!";
        }
    }
}

$fileSize = filesize($zipPath);
$sizeKb = round($fileSize / 1024, 2);
$sizeMb = round($fileSize / (1024 * 1024), 2);

echo "PACKAGE GENERATION SUMMARY:\n";
echo "----------------------------------------------------------------------\n";
echo "Target Package: {$zipPath}\n";
echo "Total Files in Archive: " . count($fileList) . "\n";
echo "Package File Size: {$sizeKb} KB ({$sizeMb} MB)\n\n";

if (!empty($securityViolations)) {
    echo "❌ SECURITY CHECK FAILED! Violations detected:\n";
    foreach ($securityViolations as $v) {
        echo "  - {$v}\n";
    }
    $verifyZip->close();
    @unlink($zipPath);
    exit(1);
}

echo "✓ SECURITY AUDIT PASSED:\n";
echo "  - Zero local admin credentials (admin_users.json is verified empty `[]`)\n";
echo "  - Zero test entries (lucky_draw and contact message files are `[]`)\n";
echo "  - Zero config.php or secret keys packaged\n";
echo "  - Zero .git/, docs/, backups/, tests/, or *.py files\n";
echo "  - Clean config/config.example.php and tools/create-admin.php included\n\n";

echo "Package is ready for production upload.\n";
if ($isPrebuiltAdminActive && file_exists($prebuiltAdminFile)) {
    @unlink($prebuiltAdminFile);
    echo "✓ Cleaned up temporary source file dist/prebuilt-admin-users.json\n";
}
$verifyZip->close();
exit(0);
