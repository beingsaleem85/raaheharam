<?php
/**
 * Legacy API Stub — Lucky Draw Submit
 */
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

// Stub implementation for Phase 1
echo json_encode([
    'success' => false,
    'message' => 'Not implemented yet'
]);
exit;
