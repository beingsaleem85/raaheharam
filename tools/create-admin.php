<?php
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * Marvelous Travel Services — Admin Account Creation CLI Utility
 * Usage: php tools/create-admin.php
 * Prompts interactively with hidden password input (passwords are never passed via CLI arguments).
 */

require_once __DIR__ . '/../public_html/includes/bootstrap.php';

function readInput(string $prompt, string $default = ''): string {
    echo $prompt . ($default ? " [{$default}]: " : ": ");
    $line = trim((string)fgets(STDIN));
    return ($line !== '') ? $line : $default;
}

function readHiddenPassword(string $prompt = "Enter Password"): string {
    echo $prompt . ": ";
    $password = '';
    
    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
        // PowerShell secure string reading on Windows
        $cmd = 'powershell -Command "$p = Read-Host -AsSecureString; $b = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($p); [System.Runtime.InteropServices.Marshal]::PtrToStringAuto($b)"';
        $password = trim((string)shell_exec($cmd));
        echo "\n";
    } else {
        // POSIX terminal stty echo disabling
        @system('stty -echo');
        $password = trim((string)fgets(STDIN));
        @system('stty echo');
        echo "\n";
    }
    
    return $password;
}

echo "========================================================\n";
echo "  Marvelous Travel Services — Create Admin User\n";
echo "========================================================\n";

$username = readInput("Enter Username");
if (strlen($username) < 3) {
    echo "ERROR: Username must be at least 3 characters long.\n";
    exit(1);
}

$email = readInput("Enter Email Address");
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo "ERROR: Invalid email format.\n";
    exit(1);
}

$role = readInput("Enter Role (super_admin, editor)", "super_admin");
if (!in_array($role, ['super_admin', 'editor'])) {
    echo "ERROR: Invalid role. Allowed roles: super_admin, editor.\n";
    exit(1);
}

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

$result = AdminAuth::createAdmin($username, $email, $pass1, $role);
if (!empty($result['success'])) {
    echo "SUCCESS: Admin user '{$username}' ({$email}) successfully created with role '{$role}'.\n";
    exit(0);
} else {
    echo "ERROR: Failed to save admin user. " . ($result['error'] ?? '') . "\n";
    exit(1);
}
