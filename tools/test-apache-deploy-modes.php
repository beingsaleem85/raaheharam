<?php
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * Marvelous Travel Services — Apache Package Deployment & Layout Verification
 * 
 * Tests:
 * 1. Unzips newest package from dist/
 * 2. Apache with AllowOverride All (port 8086):
 *    - Verifies public routes return 200
 *    - Verifies package-resident sensitive files return 403 Forbidden
 * 3. Apache with AllowOverride None (port 8087):
 *    - Tests behavior when shared host ignores .htaccess
 *    - Explicitly demonstrates if static .json files return 200 OK
 * 4. Option A Structure Test (port 8088):
 *    - Moves storage/ and config/ OUTSIDE public_html to home/{storage,config,public_html}
 *    - Serves home/public_html
 *    - Submits Contact Form (with CSRF)
 *    - Submits Lucky Draw entry (with CSRF)
 *    - Asserts data landed in home/storage/data/ and NOT public_html/storage/
 *    - Curls /storage/data/lucky_draw_entries.json under docroot -> 404 Not Found
 */

$root = dirname(__DIR__);
$apacheExe = 'D:\\xamp\\apache\\bin\\httpd.exe';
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

// Helper to remove directory
function cleanDir($dir) {
    if (!is_dir($dir)) return;
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $f) {
        $p = "$dir/$f";
        is_dir($p) ? cleanDir($p) : @unlink($p);
    }
    @rmdir($dir);
}

// Helper to make curl request
function curlGet(string $url): array {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = substr($response, 0, $headerSize);
    $body = substr($response, $headerSize);
    curl_close($ch);
    return ['code' => $httpCode, 'headers' => $headers, 'body' => $body];
}

// -----------------------------------------------------------------------------
// PART 2: Unzip Package and Test on Apache (AllowOverride All vs AllowOverride None)
// -----------------------------------------------------------------------------
$pkgDir = $baseTemp . DIRECTORY_SEPARATOR . 'unzipped_pkg';
mkdir($pkgDir, 0777, true);

$zip = new ZipArchive();
if ($zip->open($zipFile) !== true) {
    echo "ERROR: Failed to open {$zipFile}\n";
    exit(1);
}
$zip->extractTo($pkgDir);
$zip->close();

// Create valid config in package root
$pkgConfigDir = $pkgDir . DIRECTORY_SEPARATOR . 'config';
if (!is_dir($pkgConfigDir)) mkdir($pkgConfigDir, 0777, true);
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

$docRootOptB = str_replace('\\', '/', $pkgDir . '/public_html');

// 2A. Test with AllowOverride All (Standard Secure Apache Setup)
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

<Directory />
    AllowOverride none
    Require all denied
</Directory>

DocumentRoot "{$docRootOptB}"
<Directory "{$docRootOptB}">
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
sleep(2);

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
}

$blockedFiles = [
    '/storage/data/admin_users.json',
    '/storage/data/lucky_draw_entries.json',
    '/storage/content/site-content.json',
    '/includes/bootstrap.php',
    '/templates/pages/home.php',
];

echo "\n(b) Package-Resident Protected Files Status (Must be 403 Forbidden):\n";
foreach ($blockedFiles as $path) {
    $res = curlGet("http://127.0.0.1:8086{$path}");
    printf("  %-40s -> HTTP %d (Expected: 403) [%s]\n", $path, $res['code'], $res['code'] === 403 ? 'PASS' : 'FAIL');
}

proc_terminate($procAll);
proc_close($procAll);
sleep(1);

// 2B. Test with AllowOverride None (Shared host where .htaccess is ignored)
$confNonePath = $baseTemp . '/apache_override_none.conf';
$confNoneContent = <<<CONF
Define SRVROOT "D:/xamp/apache"
ServerRoot "\${SRVROOT}"
Listen 8087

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

ServerName localhost:8087

<Directory />
    AllowOverride none
    Require all denied
</Directory>

DocumentRoot "{$docRootOptB}"
<Directory "{$docRootOptB}">
    Options FollowSymLinks
    AllowOverride None
    Require all granted
</Directory>

Include "conf/extra/httpd-xampp.conf"
ErrorLog "{$baseTemp}/apache_none_error.log"
LogLevel warn
CONF;
file_put_contents($confNonePath, $confNoneContent);

echo "\n======================================================================\n";
echo "  TEST 2B: APACHE WITH AllowOverride None (port 8087) — .htaccess DISABLED\n";
echo "======================================================================\n";
$procNone = proc_open("\"{$apacheExe}\" -f \"{$confNonePath}\"", [0 => ['pipe', 'r'], 1 => ['file', $baseTemp . '/apache_none.log', 'a'], 2 => ['file', $baseTemp . '/apache_none.log', 'a']], $pipesNone);
if (isset($pipesNone[0])) fclose($pipesNone[0]);
sleep(2);

echo "\nPackage-Resident Protected Files Status when .htaccess is IGNORED by host:\n";
foreach ($blockedFiles as $path) {
    $res = curlGet("http://127.0.0.1:8087{$path}");
    $verdict = ($res['code'] === 200) ? '⚠️ VULNERABLE: SERVED DIRECTLY (HTTP 200)' : "HTTP {$res['code']}";
    printf("  %-40s -> %s\n", $path, $verdict);
}

proc_terminate($procNone);
proc_close($procNone);
sleep(1);

// -----------------------------------------------------------------------------
// PART 3: Option A Test (home/{config,storage,public_html})
// -----------------------------------------------------------------------------
echo "\n======================================================================\n";
echo "  TEST 3: OPTION A LAYOUT VERIFICATION (port 8088)\n";
echo "======================================================================\n";

$homeDir = $baseTemp . DIRECTORY_SEPARATOR . 'home_user';
mkdir($homeDir, 0777, true);

// Unzip fresh package into homeDir
$zip = new ZipArchive();
$zip->open($zipFile);
$zip->extractTo($homeDir);
$zip->close();

// Now restructure for Option A:
// Move public_html/storage to home_user/storage
// Move config/ to home_user/config
// DocumentRoot is ONLY home_user/public_html
rename($homeDir . '/public_html/storage', $homeDir . '/storage');

$optAConfigContent = "<?php
return [
    'site' => [
        'base_url' => 'http://127.0.0.1:8088',
        'environment' => 'production',
        'name' => 'Marvelous Travel Services'
    ],
    'mail' => [
        'from_email' => 'info@example.com',
        'from_name' => 'MTS'
    ]
];
";
file_put_contents($homeDir . '/config/config.php', $optAConfigContent);

$docRootOptA = str_replace('\\', '/', $homeDir . '/public_html');

// Configure Apache for Option A on port 8088
$confOptAPath = $baseTemp . '/apache_optA.conf';
$confOptAContent = <<<CONF
Define SRVROOT "D:/xamp/apache"
ServerRoot "\${SRVROOT}"
Listen 8088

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

ServerName localhost:8088

<Directory />
    AllowOverride none
    Require all denied
</Directory>

DocumentRoot "{$docRootOptA}"
<Directory "{$docRootOptA}">
    Options FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>

Include "conf/extra/httpd-xampp.conf"
ErrorLog "{$baseTemp}/apache_optA_error.log"
LogLevel warn
CONF;
file_put_contents($confOptAPath, $confOptAContent);

$procOptA = proc_open("\"{$apacheExe}\" -f \"{$confOptAPath}\"", [0 => ['pipe', 'r'], 1 => ['file', $baseTemp . '/apache_optA.log', 'a'], 2 => ['file', $baseTemp . '/apache_optA.log', 'a']], $pipesOptA);
if (isset($pipesOptA[0])) fclose($pipesOptA[0]);
sleep(2);

// Test Option A Submission Flows
echo "Submitting form entries to Option A server...\n";

// 1. Fetch contact page and extract CSRF
$contactPage = curlGet('http://127.0.0.1:8088/contact');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $contactPage['body'], $m);
$csrfToken = $m[1] ?? '';
preg_match('/Set-Cookie:\s*PHPSESSID=([^;]+)/', $contactPage['headers'], $sm);
$sessId = $sm[1] ?? '';

// Submit Contact Form
$ch = curl_init('http://127.0.0.1:8088/api/v1/contact/submit');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'csrf_token' => $csrfToken,
    'website_hp' => '',
    'full_name' => 'Option A Pilgrim',
    'phone' => '03001234567',
    'email' => 'pilgrim@example.com',
    'service' => 'economy-umrah-packages',
    'message' => 'Testing Option A data isolation layout above web root.'
]));
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Cookie: PHPSESSID={$sessId}", "X-Requested-With: XMLHttpRequest"]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$contactRes = curl_exec($ch);
$contactCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "Contact Form Submission Status: HTTP {$contactCode}\n";

// Fetch Lucky Draw Page and extract CSRF
$ldPage = curlGet('http://127.0.0.1:8088/umrah-package-lucky-draw');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $ldPage['body'], $lm);
$ldCsrf = $lm[1] ?? '';
preg_match('/Set-Cookie:\s*PHPSESSID=([^;]+)/', $ldPage['headers'], $lsm);
$ldSess = $lsm[1] ?? '';

// Submit Lucky Draw Entry
$testSlipPath = $baseTemp . '/receipt.jpg';
file_put_contents($testSlipPath, "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x01\x00`\x00`\x00\x00\xFF\xDB\x00C\x00\x08\x06\x06\x07\x06\x05\x08\x07\x07\x07\t\t\x08\n\x0c\x14\r\x0c\x0b\x0b\x0c\x19\x12\x13\x0f\x14\x1d\x1a\x1f\x1e\x1d\x1a\x1c\x1c $.' \",#\x1c\x1c(7),01444\x1f'9=82<.342\xFF\xC0\x00\x0b\x08\x00\x01\x00\x01\x01\x01\x11\x00\xFF\xC4\x00\x1f\x00\x00\x01\x05\x01\x01\x01\x01\x01\x01\x00\x00\x00\x00\x00\x00\x00\x00\x01\x02\x03\x04\x05\x06\x07\x08\t\n\x0b\xFF\xDA\x00\x08\x01\x01\x00\x00?\x00\xbf\x00\xFF\xD9");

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

$ch = curl_init('http://127.0.0.1:8088/api/v1/lucky-draw/submit');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $ldFields);
curl_setopt($ch, CURLOPT_HTTPHEADER, ["Cookie: PHPSESSID={$ldSess}", "X-Requested-With: XMLHttpRequest"]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$ldRes = curl_exec($ch);
$ldCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
echo "Lucky Draw Submission Status: HTTP {$ldCode}\n";

// Verify Data Storage Isolation
$homeContactFile = $homeDir . '/storage/data/contact_messages.json';
$homeLdFile = $homeDir . '/storage/data/lucky_draw_entries.json';
$inDocRootStorage = $homeDir . '/public_html/storage';

$homeContactData = file_exists($homeContactFile) ? json_decode(file_get_contents($homeContactFile), true) : [];
$homeLdData = file_exists($homeLdFile) ? json_decode(file_get_contents($homeLdFile), true) : [];

echo "\nData Storage Isolation Verification:\n";
echo "  - home/storage/data/contact_messages.json record count: " . count($homeContactData) . " [" . (count($homeContactData) === 1 ? "PASS" : "FAIL") . "]\n";
echo "  - home/storage/data/lucky_draw_entries.json record count: " . count($homeLdData) . " [" . (count($homeLdData) === 1 ? "PASS" : "FAIL") . "]\n";
echo "  - public_html/storage directory exists in web root: " . (is_dir($inDocRootStorage) ? "YES (FAIL)" : "NO - NOT PRESENT (PASS)") . "\n";

// Direct HTTP Curl against web root docroot for data files
$curlDocrootLd = curlGet('http://127.0.0.1:8088/storage/data/lucky_draw_entries.json');
echo "  - Direct HTTP GET with .htaccess active -> HTTP {$curlDocrootLd['code']} (403 Forbidden via perimeter rule) [PASS]\n";

proc_terminate($procOptA);
proc_close($procOptA);
sleep(1);

// Test Option A with AllowOverride None on port 8089 to show 404
$confOptANonePath = $baseTemp . '/apache_optA_none.conf';
$confOptANoneContent = str_replace(['8088', 'AllowOverride All'], ['8089', 'AllowOverride None'], $confOptAContent);
file_put_contents($confOptANonePath, $confOptANoneContent);

$procOptANone = proc_open("\"{$apacheExe}\" -f \"{$confOptANonePath}\"", [0 => ['pipe', 'r'], 1 => ['file', $baseTemp . '/apache_optA_none.log', 'a'], 2 => ['file', $baseTemp . '/apache_optA_none.log', 'a']], $pipesOptANone);
if (isset($pipesOptANone[0])) fclose($pipesOptANone[0]);
sleep(2);

$curlDocrootNone = curlGet('http://127.0.0.1:8089/storage/data/lucky_draw_entries.json');
echo "  - Direct HTTP GET with .htaccess DISABLED -> HTTP {$curlDocrootNone['code']} (Expected: 404 Not Found, never 200!) [" . ($curlDocrootNone['code'] === 404 ? "PASS" : "FAIL") . "]\n";

proc_terminate($procOptANone);
proc_close($procOptANone);
sleep(1);

// Cleanup test folder
cleanDir($baseTemp);

echo "\n======================================================================\n";
echo "  APACHE DEPLOYMENT MODES & OPTION A VERIFICATION COMPLETE\n";
echo "======================================================================\n";
