<?php
/**
 * Marvelous Travel Services — Admin Editor Save Draft API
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

$action = trim($_POST['action'] ?? 'save');
$type = trim($_POST['type'] ?? '');
$slug = trim($_POST['slug'] ?? '');
$oldSlug = trim($_POST['old_slug'] ?? '');
$dataRaw = $_POST['data'] ?? null;
$bodyHtml = isset($_POST['body_html']) ? (string)$_POST['body_html'] : null;

// Prevent Path Traversal
if (!empty($slug) && (str_contains($slug, '..') || str_contains($slug, '/') || str_contains($slug, '\\'))) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid slug format. Path traversal characters not allowed.']);
    exit;
}
if (!empty($oldSlug) && (str_contains($oldSlug, '..') || str_contains($oldSlug, '/') || str_contains($oldSlug, '\\'))) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid old_slug format. Path traversal characters not allowed.']);
    exit;
}

// 1. Create Item Action
if ($action === 'create_item') {
    $data = is_array($dataRaw) ? $dataRaw : (json_decode($dataRaw ?: '{}', true) ?: []);
    $res = ContentRepository::createItem($type, $slug, $data, $bodyHtml ?? '');
    if (!$res['success']) http_response_code(400);
    echo json_encode($res);
    exit;
}

// 2. Delete Item Action
if ($action === 'delete_item') {
    $res = ContentRepository::deleteItem($type, $slug);
    if (!$res['success']) http_response_code(400);
    echo json_encode($res);
    exit;
}

// 3. Save Redirect Action
if ($action === 'save_redirect') {
    $from = trim($_POST['from'] ?? '');
    $to = trim($_POST['to'] ?? '');
    $saved = ContentRepository::saveRedirect($from, $to);
    if (!$saved) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid redirect parameters.']);
    } else {
        echo json_encode(['success' => true, 'message' => "Redirect '{$from}' -> '{$to}' saved."]);
    }
    exit;
}

// 4. Delete Redirect Action
if ($action === 'delete_redirect') {
    $from = trim($_POST['from'] ?? '');
    $deleted = ContentRepository::deleteRedirect($from);
    echo json_encode(['success' => $deleted, 'message' => $deleted ? "Redirect '{$from}' deleted." : 'Redirect not found.']);
    exit;
}

// 5. Standard Save Draft Action
$data = is_array($dataRaw) ? $dataRaw : (json_decode($dataRaw ?: '{}', true) ?: []);

if (empty($type)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Content type is required.']);
    exit;
}

$saved = ContentRepository::saveDraft($type, $slug, $data, $bodyHtml, $oldSlug ?: null);

if (!$saved) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Failed to save draft. Check input formats.']);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Draft saved successfully.',
    'has_draft' => true
]);
exit;
