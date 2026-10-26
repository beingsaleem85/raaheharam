<?php
require_once __DIR__ . '/tool-bootstrap.php';

// Register global shutdown handler to guarantee process tree cleanup
register_shutdown_function(function() {
    global $proc;
    if (isset($proc) && is_resource($proc)) {
        $st = proc_get_status($proc);
        if (!empty($st['pid']) && strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            exec("taskkill /F /T /PID " . (int)$st['pid'] . " 2>&1");
        }
        @proc_terminate($proc);
        @proc_close($proc);
    }
});
/**
 * Marvelous Travel Services — Deployment Unzip & Serve Verification Test
 * 
 * Unzips the production archive into an isolated temporary folder, starts a local
 * PHP server on port 8001, and performs HTTP requests to verify routing, static serving,
 * and security perimeter blocks.
 */

$root = dirname(__DIR__);
$phpCli = PHP_BINARY;

$options = getopt('', ['zip::', 'allow-old']);

$zipFile = null;
if (!empty($options['zip'])) {
    $zipFile = $options['zip'];
} else {
    $zips = glob($root . '/dist/mts-deploy-*.zip');
    if (empty($zips)) {
        echo "ERROR: No deploy zip found in dist/\n";
        exit(1);
    }
    sort($zips);
    $zipFile = end($zips);
}

if (!file_exists($zipFile)) {
    echo "ERROR: Zip file '{$zipFile}' does not exist.\n";
    exit(1);
}

$allowOld = isset($options['allow-old']);
$mtime = filemtime($zipFile);
$ageSeconds = time() - $mtime;
$ageMinutes = round($ageSeconds / 60, 1);

echo "Deploy Zip to Test: " . basename($zipFile) . "\n";
echo "Zip mtime: " . date('Y-m-d H:i:s T', $mtime) . "\n";
echo "Zip age: {$ageSeconds}s ({$ageMinutes} minutes)\n";

if (!$allowOld && $ageSeconds > 900) {
    echo "ERROR: Zip file is older than 15 minutes ({$ageMinutes} mins > 15 mins max threshold). Run a fresh build or pass --allow-old.\n";
    exit(1);
}

$tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mts_unzip_test_' . uniqid();
mkdir($tempDir, 0777, true);

echo "Unzipping into: {$tempDir}\n";
$zip = new ZipArchive();
if ($zip->open($zipFile) !== true) {
    echo "ERROR: Could not open zip archive.\n";
    exit(1);
}

// Security Audit on the ZIP before running
echo "Auditing zip contents for credentials and hash leaks...\n";
$adminContent = $zip->getFromName('storage/data/admin_users.json');
if ($adminContent === false) {
    // Check legacy fallback path if testing an old archive
    $adminContent = $zip->getFromName('public_html/storage/data/admin_users.json');
}
if ($adminContent === false) {
    echo "ERROR: storage/data/admin_users.json missing from zip!\n";
    exit(1);
}

$trimmedAdmin = trim($adminContent);
$isDefaultEmpty = ($trimmedAdmin === '[]');

// Check every file in zip for leaked password hashes
$hashHits = [];
for ($i = 0; $i < $zip->numFiles; $i++) {
    $stat = $zip->statIndex($i);
    $entryName = $stat['name'];
    $content = $zip->getFromIndex($i);
    if (preg_match('/(\$2y\$|\$argon2)/', $content)) {
        if ($entryName !== 'storage/data/admin_users.json' && $entryName !== 'public_html/storage/data/admin_users.json') {
            $hashHits[] = "Unauthorized entry contains password hash: {$entryName}";
        } elseif ($isDefaultEmpty) {
            $hashHits[] = "Default build admin_users.json contains unauthorized password hash!";
        }
    }
}

if (!empty($hashHits)) {
    echo "❌ SECURITY AUDIT FAILED on zip archive:\n";
    foreach ($hashHits as $hit) {
        echo "  - {$hit}\n";
    }
    exit(1);
}

if (!$isDefaultEmpty) {
    $parsedAdmins = json_decode($trimmedAdmin, true);
    $usernameList = array_map(fn($u) => $u['username'] ?? 'unknown', $parsedAdmins ?: []);
    echo "Notice: Zip contains prebuilt admin account(s): " . implode(', ', $usernameList) . " (hash concealed)\n";
} else {
    echo "✓ Verified: Default package contains strictly empty admin_users.json ([]).\n";
}
echo "✓ Verified: Zero unauthorized password hashes detected across {$zip->numFiles} archive entries.\n";

$zip->extractTo($tempDir);
$zip->close();

// Prepare config for server
$configDir = $tempDir . DIRECTORY_SEPARATOR . 'config';
if (!is_dir($configDir)) mkdir($configDir, 0777, true);
$configContent = "<?php
return [
    'site' => [
        'base_url' => 'http://127.0.0.1:8001',
        'environment' => 'development',
        'name' => 'Marvelous Travel Services'
    ],
    'mail' => [
        'from_email' => 'test@example.com',
        'from_name' => 'MTS'
    ]
];
";
file_put_contents($configDir . DIRECTORY_SEPARATOR . 'config.php', $configContent);

$docRoot = $tempDir . DIRECTORY_SEPARATOR . 'public_html';
if (!is_dir($docRoot)) {
    echo "ERROR: public_html directory not found in extracted archive.\n";
    exit(1);
}

// Start PHP server on 127.0.0.1:8001
$cmd = sprintf('"%s" -S 127.0.0.1:8001 -t "%s" "%s/index.php"', $phpCli, $docRoot, $docRoot);
$descriptors = [
    0 => ["pipe", "r"],
    1 => ["file", $tempDir . "/server.log", "a"],
    2 => ["file", $tempDir . "/server.log", "a"]
];

echo "Starting test server on 127.0.0.1:8001...\n";
$proc = proc_open($cmd, $descriptors, $pipes, $docRoot);
if (isset($pipes[0])) fclose($pipes[0]);

// Readiness poll on port 8001 (try every 250ms up to 20s)
$ready = false;
$startWait = microtime(true);
while (microtime(true) - $startWait < 20.0) {
    $fp = @fsockopen('127.0.0.1', 8001, $errno, $errstr, 0.25);
    if ($fp) {
        fclose($fp);
        $ready = true;
        break;
    }
    usleep(250000);
}
if (!$ready) {
    echo "ERROR: Test server on port 8001 failed to become ready within 20 seconds.\n";
    if (isset($proc) && is_resource($proc)) {
        $st = proc_get_status($proc);
        if (!empty($st['pid']) && strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            exec("taskkill /F /T /PID " . (int)$st['pid'] . " 2>&1");
        }
        proc_terminate($proc);
        proc_close($proc);
    }
    exit(1);
}

function getStatusCode(string $url): int {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 4);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code;
}

$routesToTest = [
    // Public routes (Must be 200)
    '/' => ['expected' => [200], 'label' => 'Homepage'],
    '/services' => ['expected' => [200], 'label' => 'Services Hub'],
    '/guides' => ['expected' => [200], 'label' => 'Guides Hub'],
    '/sitemap.xml' => ['expected' => [200], 'label' => 'XML Sitemap'],
    '/robots.txt' => ['expected' => [200], 'label' => 'Robots.txt'],

    // Sensitive files & directories (Must be 403 or 404)
    '/config/config.php' => ['expected' => [403, 404], 'label' => 'Config File'],
    '/config/config.example.php' => ['expected' => [403, 404], 'label' => 'Config Example File'],
    '/storage/data/admin_users.json' => ['expected' => [403, 404], 'label' => 'Admin Users JSON'],
    '/storage/data/lucky_draw_entries.json' => ['expected' => [403, 404], 'label' => 'Lucky Draw Entries PII'],
    '/tools/' => ['expected' => [403, 404], 'label' => 'Tools Directory'],
    '/docs/' => ['expected' => [403, 404], 'label' => 'Docs Directory'],
    '/backups/' => ['expected' => [403, 404], 'label' => 'Backups Directory'],
    '/.git/' => ['expected' => [403, 404], 'label' => 'Git Directory'],
];

echo "\n=== UNZIP-AND-SERVE HTTP VERIFICATION TABLE ===\n";
printf("%-38s | %-6s | %-12s | %s\n", "Target Endpoint", "Status", "Expected", "Result");
echo str_repeat("-", 80) . "\n";

$allPassed = true;
foreach ($routesToTest as $path => $spec) {
    $url = 'http://127.0.0.1:8001' . $path;
    $code = getStatusCode($url);
    $ok = in_array($code, $spec['expected']);
    if (!$ok) $allPassed = false;
    
    $statusText = $ok ? "PASS" : "FAIL";
    $expectedText = implode('/', $spec['expected']);
    printf("%-38s | %-6d | %-12s | %s\n", $path, $code, $expectedText, $statusText);
}
echo str_repeat("-", 80) . "\n";

echo "\n>>> RUNNING FULL ROUTE TEST SUITE (tools/route-test.php) ON UNZIPPED PACKAGE...\n";
$routeCmd = sprintf('"%s" "%s/tools/route-test.php" http://127.0.0.1:8001', $phpCli, $root);
passthru($routeCmd, $routeExitCode);
if ($routeExitCode !== 0) {
    $allPassed = false;
    echo "❌ route-test.php failed against unzipped deployment server!\n";
} else {
    echo "✓ route-test.php passed completely against unzipped deployment server!\n";
}

// Terminate test server process tree
if (isset($proc) && is_resource($proc)) {
    $st = proc_get_status($proc);
    if (!empty($st['pid']) && strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        exec("taskkill /F /T /PID " . (int)$st['pid'] . " 2>&1");
    }
    proc_terminate($proc);
    proc_close($proc);
}
usleep(400000); // Allow Windows file locks to clear

// Cleanup
function rmrf($dir) {
    if (!is_dir($dir)) return;
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $f) {
        $p = "$dir/$f";
        is_dir($p) ? rmrf($p) : unlink($p);
    }
    @rmdir($dir);
}
rmrf($tempDir);

if (!$allPassed) {
    echo "\n❌ UNZIP-AND-SERVE TEST FAILED: One or more endpoints returned unexpected status codes.\n";
    exit(1);
}

echo "\n✓ UNZIP-AND-SERVE TEST PASSED: All public routes return 200, all sensitive paths return 403/404, and route suite passed!\n";
exit(0);
