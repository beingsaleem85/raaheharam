<?php
// Security: these utilities are command-line only. Refuse any web request.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * Helper to manage ephemeral admin accounts for automated tests
 */
require_once __DIR__ . '/../public_html/includes/bootstrap.php';

$action = $argv[1] ?? 'create';

if ($action === 'create') {
    $u = 'shot_adm_' . bin2hex(random_bytes(4));
    $p = bin2hex(random_bytes(10)) . 'A1!x';
    $e = $u . '@example.com';
    AdminAuth::createAdmin($u, $e, $p, 'super_admin');
    echo json_encode(['u' => $u, 'p' => $p]);
    exit(0);
}

if ($action === 'delete') {
    $u = $argv[2] ?? '';
    if (!empty($u)) {
        $file = __DIR__ . '/../public_html/storage/data/admin_users.json';
        if (file_exists($file)) {
            $users = json_decode(file_get_contents($file), true) ?: [];
            $users = array_values(array_filter($users, fn($x) => ($x['username'] ?? '') !== $u));
            file_put_contents($file, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }
    }
    echo json_encode(['deleted' => true]);
    exit(0);
}
