<?php
/**
 * Editor API Stub — Publish Changes
 */
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

echo json_encode([
    'success' => false,
    'message' => 'Not implemented yet'
]);
exit;
