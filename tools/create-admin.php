<?php
/**
 * Marvelous Travel Services — Admin Account Creation CLI Utility
 * Usage: php tools/create-admin.php <username> <email> <password> [role]
 */

require_once __DIR__ . '/../public_html/includes/bootstrap.php';

if ($argc < 4) {
    echo "Usage: php tools/create-admin.php <username> <email> <password> [role]\n";
    echo "Example: php tools/create-admin.php admin admin@marveloustravelservices.com SecurePass123! super_admin\n";
    exit(1);
}

$username = $argv[1];
$email = $argv[2];
$password = $argv[3];
$role = $argv[4] ?? 'super_admin';

if (strlen($username) < 3) {
    echo "ERROR: Username must be at least 3 characters.\n";
    exit(1);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo "ERROR: Invalid email address.\n";
    exit(1);
}

if (strlen($password) < 6) {
    echo "ERROR: Password must be at least 6 characters.\n";
    exit(1);
}

$result = AdminAuth::createAdmin($username, $email, $password, $role);
if ($result['success']) {
    echo "SUCCESS: Admin user '{$username}' ({$email}) {$result['action']} with role '{$role}'.\n";
    exit(0);
} else {
    echo "ERROR: Failed to save admin user.\n";
    exit(1);
}
