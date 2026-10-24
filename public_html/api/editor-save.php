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

$type = trim($_POST['type'] ?? '');
$slug = trim($_POST['slug'] ?? '');
$dataRaw = $_POST['data'] ?? null;
$bodyHtml = isset($_POST['body_html']) ? (string)$_POST['body_html'] : null;

$data = is_array($dataRaw) ? $dataRaw : (json_decode($dataRaw ?: '{}', true) ?: []);

if (empty($type)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Content type is required.']);
    exit;
}

$saved = ContentRepository::saveDraft($type, $slug, $data, $bodyHtml);

echo json_encode([
    'success' => $saved,
    'message' => $saved ? 'Draft saved successfully.' : 'Failed to save draft.',
    'has_draft' => true
]);
exit;
