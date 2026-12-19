<?php
// Security: these utilities are command-line only. Refuse any web request.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
/**
 * Marvelous Travel Services — Admin Account Creation CLI Utility
 * Usage:
 *   Interactive:     php tools/create-admin.php
 *   Non-interactive: php tools/create-admin.php --username=ops_user --email=ops@example.com --role=super_admin --password=YourPassword123!
 *   Piped stdin:     echo -e "ops_user\nops@example.com\nsuper_admin\nYourPassword123!\nYourPassword123!\n" | php tools/create-admin.php
 */

if (file_exists(__DIR__ . '/tool-bootstrap.php')) {
    require_once __DIR__ . '/tool-bootstrap.php';
}

// Require running from project root where public_html/ and storage/ live
$expectedPublic = getcwd() . '/public_html/includes/bootstrap.php';
if (!file_exists($expectedPublic)) {
    fwrite(STDERR, "ERROR: Run this script from the project root (e.g., 'php tools/create-admin.php').\n");
    fwrite(STDERR, "Could not find 'public_html/includes/bootstrap.php' in working directory '" . getcwd() . "'.\n");
    exit(1);
}

$bootstrapPath = $expectedPublic;
require_once $bootstrapPath;

// Parse CLI options
$options = getopt('', ['username:', 'email:', 'role:', 'password:']);

function readInput(string $prompt, string $default = ''): string {
    echo $prompt . ($default ? " [{$default}]: " : ": ");
    $line = trim((string)fgets(STDIN));
    return ($line !== '') ? $line : $default;
}

function readHiddenPassword(string $prompt = "Enter Password"): string {
    // If running in non-interactive / piped stream, read directly from STDIN
    if (!posix_isatty(STDIN)) {
        echo $prompt . ": \n";
        return trim((string)fgets(STDIN));
    }

    echo $prompt . ": ";
    $password = '';
    
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        $cmd = 'powershell -Command "$p = Read-Host -AsSecureString; $b = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($p); [System.Runtime.InteropServices.Marshal]::PtrToStringAuto($b)"';
        $password = trim((string)shell_exec($cmd));
        echo "\n";
    } else {
        @system('stty -echo');
        $password = trim((string)fgets(STDIN));
        @system('stty echo');
        echo "\n";
    }
    
    return $password;
}

if (!function_exists('posix_isatty')) {
    function posix_isatty($fd) {
        // Fallback for Windows without posix extension
        return true;
    }
}

echo "========================================================\n";
echo "  Marvelous Travel Services — Create Admin User\n";
echo "========================================================\n";

$username = $options['username'] ?? null;
if ($username === null) {
    $username = readInput("Enter Username");
}
if (strlen($username) < 3) {
    echo "ERROR: Username must be at least 3 characters long.\n";
    exit(1);
}

$email = $options['email'] ?? null;
if ($email === null) {
    $email = readInput("Enter Email Address");
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo "ERROR: Invalid email format.\n";
    exit(1);
}

$role = $options['role'] ?? null;
if ($role === null) {
    $role = readInput("Enter Role (super_admin, editor)", "super_admin");
}
if (!in_array($role, ['super_admin', 'editor'])) {
    echo "ERROR: Invalid role. Allowed roles: super_admin, editor.\n";
    exit(1);
}

$password = $options['password'] ?? null;
if ($password === null) {
    $pass1 = readHiddenPassword("Enter Admin Password");
    if (strlen($pass1) < 8) {
        echo "ERROR: Password must be at least 8 characters long.\n";
        exit(1);
    }
    
    $pass2 = readHiddenPassword("Confirm Admin Password");
    if ($pass1 !== $pass2) {
        echo "ERROR: Passwords do not match.\n";
        exit(1);
    }
    $password = $pass1;
} else {
    if (strlen($password) < 8) {
        echo "ERROR: Password must be at least 8 characters long.\n";
        exit(1);
    }
}

$result = AdminAuth::createAdmin($username, $email, $password, $role);
if (!empty($result['success'])) {
    echo "SUCCESS: Admin user '{$username}' ({$email}) successfully created with role '{$role}'.\n";
    exit(0);
} else {
    echo "ERROR: Failed to save admin user. " . ($result['error'] ?? '') . "\n";
    exit(1);
}
