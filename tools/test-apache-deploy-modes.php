<?php
require_once __DIR__ . '/tool-bootstrap.php';

// Global process tree cleanup handler
$activeProcs = [];
register_shutdown_function(function() {
    global $activeProcs, $baseTemp;
    foreach ($activeProcs as $p) {
        if (is_resource($p)) {
            $st = proc_get_status($p);
            if (!empty($st['pid']) && strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                exec("taskkill /F /T /PID " . (int)$st['pid'] . " 2>&1");
            }
            @proc_terminate($p);
            @proc_close($p);
        }
    }
    if (!empty($baseTemp) && is_dir($baseTemp)) {
        cleanDir($baseTemp);
    }
});

function waitForPort(int $port, float $timeout = 20.0): bool {
    $start = microtime(true);
    while (microtime(true) - $start < $timeout) {
        $fp = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.25);
        if ($fp) {
            fclose($fp);
            return true;
        }
        usleep(250000);
    }
    return false;
}
/**
 * Marvelous Travel Services — Apache Option A Deployment & Layout Verification
 * 
 * Verifies that the Option A production zip archive:
 * 1. Has storage/, config/, tools/ outside public_html.
 * 2. Under AllowOverride All (port 8086):
 *    - Public routes return 200.
 *    - /storage/...json, /config/..., /tools/... return 403 or 404 (never 200).
 *    - Submits Contact Form -> records in storage/data/contact_messages.json.
 *    - Submits Lucky Draw -> records in storage/data/lucky_draw_entries.json.
 *    - Admin Editor: login, save draft, publish draft, upload image.
 *    - Confirms storage/versions/ snapshot created on publish.
 * 3. Under AllowOverride None (port 8087) (.htaccess ignored):
 *    - Public route / returns 200.
 *    - /storage/...json, /config/..., /tools/... return 404 (never 200).
 *    - PHP files inside public_html execute, no source leak.
 */

$root = dirname(__DIR__);
$apacheExe = 'D:\\xamp\\apache\\bin\\httpd.exe';
$phpCli = PHP_BINARY;
if (!file_exists($apacheExe)) {
    echo "ERROR: Apache executable not found at {$apacheExe}\n";
    exit(1);
}

$zips = glob($root . '/dist/mts-deploy-*.zip');
if (empty($zips)) {
    echo "ERROR: No deploy package found in dist/\n";
    exit(1);
}
sort($zips);
$zipFile = end($zips);
echo "Testing Deployment Package: " . basename($zipFile) . "\n\n";

$baseTemp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mts_apache_test_' . uniqid();
mkdir($baseTemp, 0777, true);

function cleanDir($dir) {
    if (!is_dir($dir)) return;
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $f) {
        $p = "$dir/$f";
        is_dir($p) ? cleanDir($p) : @unlink($p);
    }
    @rmdir($dir);
}

function curlGet(string $url, string $cookieFile = ''): array {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    if (!empty($cookieFile)) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);
    curl_close($ch);
    return ['code' => $httpCode, 'headers' => $headers, 'body' => $body];
}

// 1. Unzip Option A package directly
$pkgDir = $baseTemp . DIRECTORY_SEPARATOR . 'unzipped_pkg';
mkdir($pkgDir, 0777, true);

$zip = new ZipArchive();
if ($zip->open($zipFile) !== true) {
    echo "ERROR: Failed to open {$zipFile}\n";
    exit(1);
}
$zip->extractTo($pkgDir);
$zip->close();

// Setup config.php in package root config/
$pkgConfigDir = $pkgDir . DIRECTORY_SEPARATOR . 'config';
$pkgConfigContent = "<?php
return [
    'site' => [
        'base_url' => 'http://127.0.0.1:8086',
        'environment' => 'production',
        'name' => 'Marvelous Travel Services'
    ],
    'mail' => [
        'from_email' => 'info@example.com',
        'from_name' => 'MTS'
    ]
];
";
file_put_contents($pkgConfigDir . '/config.php', $pkgConfigContent);

$docRoot = str_replace('\\', '/', $pkgDir . '/public_html');

// Assert Option A layout physically: storage exists at $pkgDir/storage and NOT in public_html
if (!is_dir($pkgDir . '/storage')) {
    echo "FATAL: storage/ missing in package root!\n";
    exit(1);
}
if (is_dir($pkgDir . '/public_html/storage')) {
    echo "FATAL: public_html/storage exists! Option A violated.\n";
    exit(1);
}

// =====================================================================
// TEST 2A: APACHE WITH AllowOverride All (port 8086)
// =====================================================================
$confAllPath = $baseTemp . '/apache_override_all.conf';
$confAllContent = <<<CONF
Define SRVROOT "D:/xamp/apache"
ServerRoot "\${SRVROOT}"
Listen 8086

LoadModule access_compat_module modules/mod_access_compat.so
LoadModule actions_module modules/mod_actions.so
LoadModule alias_module modules/mod_alias.so
LoadModule allowmethods_module modules/mod_allowmethods.so
LoadModule auth_basic_module modules/mod_auth_basic.so
LoadModule authn_core_module modules/mod_authn_core.so
LoadModule authn_file_module modules/mod_authn_file.so
LoadModule authz_core_module modules/mod_authz_core.so
LoadModule authz_groupfile_module modules/mod_authz_groupfile.so
LoadModule authz_host_module modules/mod_authz_host.so
LoadModule authz_user_module modules/mod_authz_user.so
LoadModule dir_module modules/mod_dir.so
LoadModule env_module modules/mod_env.so
LoadModule headers_module modules/mod_headers.so
LoadModule mime_module modules/mod_mime.so
LoadModule rewrite_module modules/mod_rewrite.so

ServerName localhost:8086
DirectoryIndex index.php index.html

<Directory />
    AllowOverride none
    Require all denied
</Directory>

DocumentRoot "{$docRoot}"
<Directory "{$docRoot}">
    Options FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>

Include "conf/extra/httpd-xampp.conf"
ErrorLog "{$baseTemp}/apache_all_error.log"
LogLevel warn
CONF;
file_put_contents($confAllPath, $confAllContent);

echo "======================================================================\n";
echo "  TEST 2A: APACHE WITH AllowOverride All (port 8086)\n";
echo "======================================================================\n";
$procAll = proc_open("\"{$apacheExe}\" -f \"{$confAllPath}\"", [0 => ['pipe', 'r'], 1 => ['file', $baseTemp . '/apache_all.log', 'a'], 2 => ['file', $baseTemp . '/apache_all.log', 'a']], $pipesAll);
if (isset($pipesAll[0])) fclose($pipesAll[0]);
$activeProcs['all'] = $procAll;
if (!waitForPort(8086, 20.0)) {
    echo "ERROR: Apache on port 8086 failed to become ready within 20s.\n";
    exit(1);
}

// (a) Public Routes Status
$publicRoutes = [
    '/' => 200,
    '/services' => 200,
    '/guides' => 200,
    '/sitemap.xml' => 200,
    '/robots.txt' => 200,
];

echo "\n(a) Public Routes Status:\n";
foreach ($publicRoutes as $path => $expected) {
    $res = curlGet("http://127.0.0.1:8086{$path}");
    printf("  %-25s -> HTTP %d (Expected: %d) [%s]\n", $path, $res['code'], $expected, $res['code'] === $expected ? 'PASS' : 'FAIL');
    if ($res['code'] !== $expected) exit(1);
}

// (b) Sensitive Paths (Must be 403 or 404, never 200)
$sensitivePaths = [
    '/storage/data/lucky_draw_entries.json',
    '/storage/content/site-content.json',
    '/config/config.php',
    '/tools/create-admin.php',
    '/includes/bootstrap.php',
    '/templates/pages/home.php',
];

echo "\n(b) Sensitive Files Access Status (Must be 403 or 404, NEVER 200):\n";
foreach ($sensitivePaths as $path) {
    $res = curlGet("http://127.0.0.1:8086{$path}");
    $pass = ($res['code'] === 403 || $res['code'] === 404);
    printf("  %-42s -> HTTP %d [%s]\n", $path, $res['code'], $pass ? 'PASS' : 'FAIL (200 LEAK)');
    if (!$pass) exit(1);
}

// (c) Submit Contact Form
echo "\n(c) Submitting Contact Form to Option A server...\n";
$contactCookie = $baseTemp . '/contact_cookie.txt';
$contactPage = curlGet('http://127.0.0.1:8086/contact', $contactCookie);
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $contactPage['body'], $cm);
$cCsrf = $cm[1] ?? '';

$ch = curl_init('http://127.0.0.1:8086/api/v1/contact/submit');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'csrf_token' => $cCsrf,
    'website_hp' => '',
    'full_name' => 'Option A Pilgrim',
    'phone' => '03001234567',
    'email' => 'pilgrim@example.com',
    'service' => 'economy-umrah-packages',
    'message' => 'Testing Option A data isolation layout above web root.'
]));
curl_setopt($ch, CURLOPT_COOKIEJAR, $contactCookie);
curl_setopt($ch, CURLOPT_COOKIEFILE, $contactCookie);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["X-Requested-With: XMLHttpRequest"]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$contactRes = curl_exec($ch);
$contactCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "  Contact Form Submission Status: HTTP {$contactCode} [" . ($contactCode === 200 ? "PASS" : "FAIL") . "]\n";

// (d) Submit Lucky Draw Entry
echo "\n(d) Submitting Lucky Draw Entry to Option A server...\n";
$ldCookie = $baseTemp . '/ld_cookie.txt';
$ldPage = curlGet('http://127.0.0.1:8086/umrah-package-lucky-draw', $ldCookie);
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $ldPage['body'], $lm);
$ldCsrf = $lm[1] ?? '';

$testSlipPath = $baseTemp . '/receipt.jpg';
file_put_contents($testSlipPath, base64_decode('/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpMDE0NDQfJzk9ODI8LjM0Mv/AAAsIAAEAAQEBEQD/xAAfAAABBQEBAQEBAQAAAAAAAAAAAQIDBAUGBwgJCgv/2gAIAQEAAD8AvwD/2Q=='));

$cfile = new CURLFile($testSlipPath, 'image/jpeg', 'receipt.jpg');
$ldFields = [
    'csrf_token' => $ldCsrf,
    'website_hp' => '',
    'full_name' => 'Option A Contestant',
    'phone' => '03219876543',
    'email' => 'contestant@example.com',
    'cnic_or_passport' => '35201-1234567-1',
    'mailing_address' => 'Gulshan-e-Iqbal, Karachi',
    'payment_screenshot' => $cfile
];

$ch = curl_init('http://127.0.0.1:8086/api/v1/lucky-draw/submit');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $ldFields);
curl_setopt($ch, CURLOPT_COOKIEJAR, $ldCookie);
curl_setopt($ch, CURLOPT_COOKIEFILE, $ldCookie);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["X-Requested-With: XMLHttpRequest"]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$ldRes = curl_exec($ch);
$ldCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "  Lucky Draw Submission Status: HTTP {$ldCode} [" . ($ldCode === 200 ? "PASS" : "FAIL") . "]\n";

// Verify storage/data records in Option A root
$optAContactFile = $pkgDir . '/storage/data/contact_messages.json';
$optALdFile = $pkgDir . '/storage/data/lucky_draw_entries.json';
$contactEntries = json_decode(file_get_contents($optAContactFile), true) ?: [];
$ldEntries = json_decode(file_get_contents($optALdFile), true) ?: [];
echo "  - storage/data/contact_messages.json count: " . count($contactEntries) . " [" . (count($contactEntries) === 1 ? "PASS" : "FAIL") . "]\n";
echo "  - storage/data/lucky_draw_entries.json count: " . count($ldEntries) . " [" . (count($ldEntries) === 1 ? "PASS" : "FAIL") . "]\n";

// (e) Admin Editor Workflow (Login, Save, Publish, Upload)
echo "\n(e) Testing Admin Editor Workflow against Option A server...\n";

// Create admin user in Option A storage
$adminUser = 'deploy_admin_' . bin2hex(random_bytes(3));
$adminPass = 'SuperSecurePass14#A!';
$adminHash = password_hash($adminPass, PASSWORD_DEFAULT);
$adminRecord = [[
    'id' => 'usr_deploy_1',
    'username' => $adminUser,
    'email' => 'admin@deploy.local',
    'password_hash' => $adminHash,
    'role' => 'super_admin',
    'created_at' => date('c')
]];
file_put_contents($pkgDir . '/storage/data/admin_users.json', json_encode($adminRecord, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

$chAdm = curl_init();
curl_setopt_array($chAdm, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => true,
    CURLOPT_COOKIEJAR => '',
    CURLOPT_TIMEOUT => 6,
    CURLOPT_FOLLOWLOCATION => true
]);

// 1. Fetch login page for CSRF
curl_setopt($chAdm, CURLOPT_URL, 'http://127.0.0.1:8086/admin-editor/');
curl_setopt($chAdm, CURLOPT_POST, false);
$respLogin = curl_exec($chAdm);
$bodyLogin = substr($respLogin, curl_getinfo($chAdm, CURLINFO_HEADER_SIZE));
preg_match('/name="csrf_token"\s+value="([a-f0-9]{64})"/', $bodyLogin, $alm);
$admCsrf = $alm[1] ?? '';

// 2. Perform Login via /api/editor-login.php
curl_setopt_array($chAdm, [
    CURLOPT_URL => 'http://127.0.0.1:8086/api/editor-login.php',
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'csrf_token' => $admCsrf,
        'username' => $adminUser,
        'password' => $adminPass
    ])
]);
$respLog = curl_exec($chAdm);
$codeLog = curl_getinfo($chAdm, CURLINFO_HTTP_CODE);
$jsonLog = json_decode(substr($respLog, curl_getinfo($chAdm, CURLINFO_HEADER_SIZE)), true);
echo "  Admin Login: HTTP {$codeLog} (Success: " . (!empty($jsonLog['success']) ? 'true' : 'false') . ") [" . ($codeLog === 200 && !empty($jsonLog['success']) ? 'PASS' : 'FAIL') . "]\n";

// 3. Access Dashboard
curl_setopt_array($chAdm, [
    CURLOPT_URL => 'http://127.0.0.1:8086/admin-editor/dashboard',
    CURLOPT_POST => false
]);
$respDash = curl_exec($chAdm);
$codeDash = curl_getinfo($chAdm, CURLINFO_HTTP_CODE);
echo "  Dashboard Access: HTTP {$codeDash} [" . ($codeDash === 200 ? 'PASS' : 'FAIL') . "]\n";
$bodyDash = substr($respDash, curl_getinfo($chAdm, CURLINFO_HEADER_SIZE));
preg_match('/id="admin_csrf_token"\s+value="([a-f0-9]{64})"/', $bodyDash, $dm);
$authCsrf = $dm[1] ?? $admCsrf;

// 4. Save Content Draft
curl_setopt_array($chAdm, [
    CURLOPT_URL => 'http://127.0.0.1:8086/api/editor-save.php',
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'csrf_token' => $authCsrf,
        'type' => 'settings',
        'slug' => 'global',
        'data' => json_encode(['tagline' => 'Option A Verified Partner'])
    ])
]);
$respSave = curl_exec($chAdm);
$codeSave = curl_getinfo($chAdm, CURLINFO_HTTP_CODE);
$draftExists = file_exists($pkgDir . '/storage/content/draft/site-content.json');
echo "  Content Save Draft: HTTP {$codeSave} (draft/site-content.json created: " . ($draftExists ? 'YES' : 'NO') . ") [" . ($codeSave === 200 && $draftExists ? 'PASS' : 'FAIL') . "]\n";

// 5. Publish Draft
curl_setopt_array($chAdm, [
    CURLOPT_URL => 'http://127.0.0.1:8086/api/editor-publish.php',
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'csrf_token' => $authCsrf,
        'action' => 'publish'
    ])
]);
$respPub = curl_exec($chAdm);
$codePub = curl_getinfo($chAdm, CURLINFO_HTTP_CODE);
$versions = glob($pkgDir . '/storage/versions/v_*.json');
echo "  Publish Draft: HTTP {$codePub} (Snapshot created: " . count($versions) . " in storage/versions/) [" . ($codePub === 200 && count($versions) > 0 ? 'PASS' : 'FAIL') . "]\n";

// 6. Media Upload
$testImgPath = $baseTemp . '/upload_test.jpg';
file_put_contents($testImgPath, base64_decode('/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAgGBgcGBQgHBwcJCQgKDBQNDAsLDBkSEw8UHRofHh0aHBwgJC4nICIsIxwcKDcpMDE0NDQfJzk9ODI8LjM0Mv/AAAsIAAEAAQEBEQD/xAAfAAABBQEBAQEBAQAAAAAAAAAAAQIDBAUGBwgJCgv/2gAIAQEAAD8AvwD/2Q=='));
$cimg = new CURLFile($testImgPath, 'image/jpeg', 'upload_test.jpg');

curl_setopt_array($chAdm, [
    CURLOPT_URL => 'http://127.0.0.1:8086/api/editor-upload.php',
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => [
        'csrf_token' => $authCsrf,
        'media_file' => $cimg
    ]
]);
$respUp = curl_exec($chAdm);
$codeUp = curl_getinfo($chAdm, CURLINFO_HTTP_CODE);
$jsonUp = json_decode(substr($respUp, curl_getinfo($chAdm, CURLINFO_HEADER_SIZE)), true);
$uploadedFilename = $jsonUp['filename'] ?? ($jsonUp['name'] ?? '');
$uploadedFile = $pkgDir . '/public_html/assets/img/' . $uploadedFilename;
$uploadSuccess = !empty($jsonUp['success']) && !empty($uploadedFilename) && file_exists($uploadedFile);
echo "  Media Upload: HTTP {$codeUp} (Saved to public_html/assets/img/: " . ($uploadSuccess ? 'YES' : 'NO') . ") [" . ($codeUp === 200 && $uploadSuccess ? 'PASS' : 'FAIL') . "]\n";

curl_close($chAdm);

if (isset($procAll) && is_resource($procAll)) {
    $st = proc_get_status($procAll);
    if (!empty($st['pid']) && strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        exec("taskkill /F /T /PID " . (int)$st['pid'] . " 2>&1");
    }
    proc_terminate($procAll);
    proc_close($procAll);
    unset($activeProcs['all']);
}
usleep(400000);

// =====================================================================
// TEST 2B: APACHE WITH AllowOverride None (port 8087) (.htaccess IGNORED)
// =====================================================================
$confNonePath = $baseTemp . '/apache_override_none.conf';
$confNoneContent = str_replace(['8086', 'AllowOverride All'], ['8087', 'AllowOverride None'], $confAllContent);
file_put_contents($confNonePath, $confNoneContent);

echo "\n======================================================================\n";
echo "  TEST 2B: APACHE WITH AllowOverride None (port 8087) — .htaccess DISABLED\n";
echo "======================================================================\n";
$procNone = proc_open("\"{$apacheExe}\" -f \"{$confNonePath}\"", [0 => ['pipe', 'r'], 1 => ['file', $baseTemp . '/apache_none.log', 'a'], 2 => ['file', $baseTemp . '/apache_none.log', 'a']], $pipesNone);
if (isset($pipesNone[0])) fclose($pipesNone[0]);
$activeProcs['none'] = $procNone;
if (!waitForPort(8087, 20.0)) {
    echo "ERROR: Apache on port 8087 failed to become ready within 20s.\n";
    exit(1);
}

// (a) Public Root Status
$rootRes = curlGet("http://127.0.0.1:8087/");
echo "\n(a) Public Home Route Status:\n";
printf("  /                         -> HTTP %d (Expected: 200) [%s]\n", $rootRes['code'], $rootRes['code'] === 200 ? 'PASS' : 'FAIL');

// (b) Sensitive Paths Outside DocumentRoot
echo "\n(b) Storage & Config Files Outside DocumentRoot (Must be 404 Not Found):\n";
$nonePaths = [
    '/storage/data/lucky_draw_entries.json' => 404,
    '/storage/data/admin_users.json' => 404,
    '/storage/content/site-content.json' => 404,
    '/config/config.php' => 404,
    '/tools/create-admin.php' => 404,
];
foreach ($nonePaths as $path => $expected) {
    $res = curlGet("http://127.0.0.1:8087{$path}");
    $pass = ($res['code'] === $expected);
    printf("  %-42s -> HTTP %d (Expected: %d) [%s]\n", $path, $res['code'], $expected, $pass ? 'PASS' : 'FAIL (VULNERABLE 200)');
    if (!$pass) exit(1);
}

// (c) PHP scripts inside public_html (without .htaccess, Apache executes PHP, returning no source code)
echo "\n(c) Public_html PHP Script Direct Access (Execution check, no source leak):\n";
$phpScripts = [
    '/includes/bootstrap.php',
    '/templates/pages/home.php',
];
foreach ($phpScripts as $path) {
    $res = curlGet("http://127.0.0.1:8087{$path}");
    $hasSource = str_contains($res['body'], '<?php');
    $statusText = $hasSource ? 'SOURCE LEAK! (FAIL)' : "HTTP {$res['code']} (Executes, no source leak) [PASS]";
    printf("  %-42s -> %s\n", $path, $statusText);
    if ($hasSource) exit(1);
}

if (isset($procNone) && is_resource($procNone)) {
    $st = proc_get_status($procNone);
    if (!empty($st['pid']) && strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        exec("taskkill /F /T /PID " . (int)$st['pid'] . " 2>&1");
    }
    proc_terminate($procNone);
    proc_close($procNone);
    unset($activeProcs['none']);
}
usleep(400000);

cleanDir($baseTemp);

echo "\n======================================================================\n";
echo "  APACHE DEPLOYMENT MODES & OPTION A VERIFICATION COMPLETE\n";
echo "======================================================================\n";
exit(0);
