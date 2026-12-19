<?php
// Security: these utilities are command-line only. Refuse any web request.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/**
 * Marvelous Travel Services — Local Pre-Deployment Admin Hash Generator
 * 
 * Allows creating a hashed administrator account locally BEFORE building the deployment
 * package, completely eliminating the need for SSH / CLI access on shared hosting servers.
 * 
 * Usage:
 *   Interactive:     php tools/make-admin-file.php
 *   Non-interactive: php tools/make-admin-file.php --username=admin --password=YourStrongSecret123! --name="Owner"
 * 
 * Writes ONLY the bcrypt hashed record to dist/prebuilt-admin-users.json.
 * Plaintext passwords are never stored or logged anywhere.
 */

require_once __DIR__ . '/tool-bootstrap.php';

$root = dirname(__DIR__);
$distDir = $root . '/dist';
if (!is_dir($distDir)) {
    @mkdir($distDir, 0755, true);
}

$outputFile = $distDir . '/prebuilt-admin-users.json';

// Parse options
$options = getopt('', ['username:', 'password:', 'name:', 'confirm:', 'output:']);

$username = $options['username'] ?? null;
$password = $options['password'] ?? null;
$fullName = $options['name'] ?? null;
if (!empty($options['output'])) {
    $outputFile = $options['output'];
    $outDir = dirname($outputFile);
    if (!is_dir($outDir)) {
        @mkdir($outDir, 0755, true);
    }
}

echo "======================================================================\n";
echo "  MARVELOUS TRAVEL SERVICES — PRE-DEPLOYMENT ADMIN GENERATOR\n";
echo "======================================================================\n";
echo "This tool generates a cryptographically hashed admin record locally\n";
echo "for deployment to cPanel / shared hosts without SSH server access.\n\n";

if ($username === null) {
    echo "Enter Administrator Username (e.g. mts_director): ";
    $line = trim(fgets(STDIN));
    $username = !empty($line) ? $line : '';
}

if ($fullName === null) {
    if (PHP_SAPI === 'cli' && (!empty($username) && !empty($password))) {
        $fullName = 'System Administrator';
    } else {
        echo "Enter Administrator Full Name [default: System Administrator]: ";
        $line = trim(fgets(STDIN));
        $fullName = !empty($line) ? $line : 'System Administrator';
    }
}

if ($password === null) {
    echo "Enter Strong Production Password (min 14 chars): ";
    $password = trim(fgets(STDIN));
    
    echo "Confirm Production Password: ";
    $confirm = trim(fgets(STDIN));
    
    if ($password !== $confirm) {
        echo "ERROR: Passwords do not match!\n";
        exit(1);
    }
}

// Security validations
if (strlen($username) < 3) {
    echo "ERROR: Username must be at least 3 characters.\n";
    exit(1);
}

$bannedUsernames = ['admin', 'test', 'administrator', 'root', 'user'];
if (in_array(strtolower($username), $bannedUsernames, true)) {
    echo "ERROR: Username '{$username}' is prohibited for security. Choose a distinct username (e.g. mts_ops, director_ali).\n";
    exit(1);
}

if (strlen($password) < 14) {
    echo "ERROR: Production password must be at least 14 characters long.\n";
    exit(1);
}

// Hash password with bcrypt
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
if (!$hash) {
    echo "ERROR: Failed to hash password.\n";
    exit(1);
}

$record = [
    [
        'id' => 'usr_' . substr(md5(uniqid('', true)), 0, 12),
        'username' => $username,
        'name' => $fullName,
        'password_hash' => $hash,
        'created_at' => date('Y-m-d H:i:s'),
        'role' => 'superadmin',
        'auth_source' => 'prebuilt_package_hash'
    ]
];

$json = json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
file_put_contents($outputFile, $json);

echo "\n✓ SUCCESS: Production admin record created successfully!\n";
echo "Saved bcrypt hash to: {$outputFile}\n";
echo "User: {$username} ({$fullName})\n";
echo "Role: superadmin\n";
echo "\nNext Step: Run 'php tools/make-deploy-package.php --with-admin' to embed this account.\n";
exit(0);
