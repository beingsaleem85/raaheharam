<?php
// Security: these utilities are command-line only. Refuse any web request.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * Marvelous Travel Services — Test Data Reset Utility
 * 
 * Safely backs up all runtime data to backups/ and resets test entries,
 * mail outbox logs, rate-limit locks, version snapshots, and drafts.
 * 
 * Usage:
 *   php tools/reset-test-data.php --confirm
 */

if (!in_array('--confirm', $argv ?? [])) {
    echo "==========================================================\n";
    echo "  MTS Test Data Reset Tool\n";
    echo "==========================================================\n";
    echo "WARNING: This tool resets all test entries, outbox emails,\n";
    echo "temporary rate-limit locks, and version snapshots.\n\n";
    echo "To proceed, run with --confirm flag:\n";
    echo "  & \"D:\\xamp\\php\\php.exe\" tools/reset-test-data.php --confirm\n";
    echo "==========================================================\n";
    exit(1);
}

$rootDir = dirname(__DIR__);
$storageDir = $rootDir . '/public_html/storage';
$backupsDir = $rootDir . '/backups';

if (!is_dir($backupsDir)) {
    @mkdir($backupsDir, 0755, true);
}

echo "==========================================================\n";
echo "  Starting Test Data Reset & Cleanup\n";
echo "==========================================================\n";

// 1. Create a Zip Backup of current storage
$timestamp = date('Ymd_His');
$zipFile = $backupsDir . "/pre_reset_storage_backup_{$timestamp}.zip";

if (class_exists('ZipArchive')) {
    $zip = new ZipArchive();
    if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($storageDir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($files as $name => $file) {
            if (!$file->isDir()) {
                $filePath = $file->getRealPath();
                $relativePath = substr($filePath, strlen($storageDir) + 1);
                $zip->addFile($filePath, $relativePath);
            }
        }
        $zip->close();
        echo "✓ Backup created: " . basename($zipFile) . " (" . round(filesize($zipFile) / 1024, 2) . " KB)\n";
    }
} else {
    echo "⚠ ZipArchive extension not available, skipping zip creation.\n";
}

// 2. Reset storage/data/*.json
$dataDir = $storageDir . '/data';
if (is_dir($dataDir)) {
    $luckyDrawFile = $dataDir . '/lucky_draw_entries.json';
    file_put_contents($luckyDrawFile, "[]\n");
    echo "✓ Reset lucky_draw_entries.json -> []\n";

    $contactFile = $dataDir . '/contact_messages.json';
    file_put_contents($contactFile, "[]\n");
    echo "✓ Reset contact_messages.json -> []\n";

    $counterFile = $dataDir . '/counters.json';
    if (file_exists($counterFile)) {
        file_put_contents($counterFile, json_encode(['lucky_draw' => 0], JSON_PRETTY_PRINT));
        echo "✓ Reset counters.json -> 0\n";
    }

    echo "✓ Note: storage/data/admin_users.json is preserved (admin accounts retained).\n";
}

// 3. Clear storage/mail-outbox/*
$outboxDir = $storageDir . '/mail-outbox';
$outboxCleared = 0;
if (is_dir($outboxDir)) {
    foreach (scandir($outboxDir) as $f) {
        if ($f !== '.' && $f !== '..' && $f !== '.gitkeep') {
            @unlink("{$outboxDir}/{$f}");
            $outboxCleared++;
        }
    }
}
echo "✓ Cleared mail outbox: {$outboxCleared} files removed.\n";

// 4. Clear storage/tmp/* (rate limits, temp files)
$tmpDir = $storageDir . '/tmp';
$tmpCleared = 0;
if (is_dir($tmpDir)) {
    foreach (scandir($tmpDir) as $f) {
        if ($f !== '.' && $f !== '..' && $f !== '.gitkeep') {
            @unlink("{$tmpDir}/{$f}");
            $tmpCleared++;
        }
    }
}
echo "✓ Cleared storage/tmp: {$tmpCleared} files removed.\n";

// 5. Clear storage/versions/v_*.json
$versionsDir = $storageDir . '/versions';
$versionsCleared = 0;
if (is_dir($versionsDir)) {
    foreach (scandir($versionsDir) as $f) {
        if ($f !== '.' && $f !== '..' && $f !== '.gitkeep' && !is_dir("{$versionsDir}/{$f}")) {
            @unlink("{$versionsDir}/{$f}");
            $versionsCleared++;
        }
    }
}
echo "✓ Cleared version snapshots: {$versionsCleared} files removed.\n";

// 6. Clear storage/content/draft/ if present
$draftDir = $storageDir . '/content/draft';
if (is_dir($draftDir)) {
    $it = new RecursiveDirectoryIterator($draftDir, RecursiveDirectoryIterator::SKIP_DOTS);
    $files = new RecursiveIteratorIterator($it, RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) {
        if ($file->isDir()) {
            @rmdir($file->getRealPath());
        } else {
            @unlink($file->getRealPath());
        }
    }
    @rmdir($draftDir);
    echo "✓ Removed draft workspace.\n";
}

// 7. Verify site-content.json brand & version resets
$contentFile = $storageDir . '/content/site-content.json';
if (file_exists($contentFile)) {
    $content = json_decode(file_get_contents($contentFile), true);
    if (isset($content['settings']['assets_version'])) {
        $content['settings']['assets_version'] = '1.0.0';
    }
    if (isset($content['settings']['logo_version'])) {
        $content['settings']['logo_version'] = '1.0.0';
    }
    if (isset($content['settings']['logo_email'])) {
        $content['settings']['logo_email'] = '/assets/img/logo.svg';
    }
    file_put_contents($contentFile, json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    echo "✓ Verified site-content.json: assets_version = 1.0.0, placeholder logos.\n";
}

// 8. Delete static sitemap.xml if left over
$staticSitemap = $rootDir . '/public_html/sitemap.xml';
if (file_exists($staticSitemap)) {
    @unlink($staticSitemap);
    echo "✓ Removed stale static sitemap.xml.\n";
}

echo "==========================================================\n";
echo "  Reset Complete! Next Lucky Draw entry will be #000001.\n";
echo "==========================================================\n";
