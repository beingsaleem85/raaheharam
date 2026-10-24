<?php
/**
 * Marvelous Travel Services — Admin Editor Publish / Discard Draft API
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!AdminAuth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (!CSRF::validateToken($csrfToken)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Security token mismatch.']);
    exit;
}

$action = trim($_POST['action'] ?? 'publish');
$user = AdminAuth::user();
$username = $user['username'] ?? 'admin';

if ($action === 'discard') {
    $discarded = ContentRepository::discardDraft();
    echo json_encode([
        'success' => $discarded,
        'message' => 'Draft discarded. Public site remains unchanged.'
    ]);
    exit;
}

if ($action === 'revert') {
    $versionFile = trim($_POST['version_file'] ?? '');
    if (empty($versionFile)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Version file identifier is required.']);
        exit;
    }
    $reverted = ContentRepository::revertToVersion($versionFile, $username);
    echo json_encode([
        'success' => $reverted,
        'message' => $reverted ? 'Website reverted successfully.' : 'Failed to revert to specified version.'
    ]);
    exit;
}

// Default: Publish
$result = ContentRepository::publishDraft($username);
echo json_encode($result);
exit;
