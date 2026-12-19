<?php
/**
 * Marvelous Travel Services — Contact Inquiry Submission Handler
 * Endpoint: /api/v1/contact/submit & /api/contact-submit.php
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed. POST required.']);
    exit;
}

// 1. Honeypot anti-spam check
if (!empty($_POST['website_hp'])) {
    // Silently succeed for bots
    echo json_encode(['success' => true, 'message' => 'Thank you for your message. We will get back to you shortly.']);
    exit;
}

// 2. CSRF Token Verification
$csrfToken = $_POST['csrf_token'] ?? '';
if (!CSRF::validateToken($csrfToken)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid or expired security token. Please refresh the page and try again.']);
    exit;
}

// 3. IP Rate Limiting (Max 5 requests per 15 minutes)
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$ipHash = md5($clientIp);
$rateLimitFile = STORAGE_ROOT . '/tmp/rate_contact_' . $ipHash . '.json';
$now = time();
$window = 900; // 15 minutes
$maxAttempts = 5;

$attempts = [];
if (file_exists($rateLimitFile)) {
    $rawAttempts = json_decode(@file_get_contents($rateLimitFile), true);
    if (is_array($rawAttempts)) {
        // Filter out attempts older than window
        $attempts = array_filter($rawAttempts, fn($ts) => ($now - $ts) < $window);
    }
}

if (count($attempts) >= $maxAttempts) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Too many inquiries submitted from your network. Please wait a few minutes before trying again.']);
    exit;
}

// 4. Validate Input Fields
$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$service = trim($_POST['service'] ?? 'General Inquiry');
$message = trim($_POST['message'] ?? '');

$errors = [];

if (empty($fullName) || !Validators::validateFullName($fullName)) {
    $errors['full_name'] = 'Please enter a valid full name (minimum 3 characters, alphabetic).';
}

if (empty($email) || !Validators::validateEmail($email)) {
    $errors['email'] = 'Please enter a valid email address.';
}

if (!empty($phone) && !Validators::validatePhone($phone)) {
    $errors['phone'] = 'Please enter a valid Pakistani mobile number (e.g. 03XXXXXXXXX).';
}

if (empty($message) || strlen($message) < 10) {
    $errors['message'] = 'Message must be at least 10 characters in length.';
} elseif (strlen($message) > 5000) {
    $errors['message'] = 'Message must be 5000 characters or fewer.';
}

// Bound free-text fields so the stored record and notification email stay sane.
if (strlen($service) > 120) {
    $service = substr($service, 0, 120);
}

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please correct the highlighted fields.',
        'errors' => $errors
    ]);
    exit;
}

// 5. Record submission attempt for rate limiting
$attempts[] = $now;
@file_put_contents($rateLimitFile, json_encode(array_values($attempts)));

// 6. Persist to Database / Local Fallback
$contactData = [
    'full_name' => $fullName,
    'email' => $email,
    'phone' => $phone,
    'subject' => "Inquiry regarding: {$service}",
    'service' => $service,
    'message' => $message,
    'status' => 'unread',
    'ip_address' => $clientIp,
    'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
];

$dbResult = SupabaseClient::insertContact($contactData);

// 7. Dispatch Transactional Notification Email
$mailResult = Mailer::sendContactNotification($contactData);

// 8. Regenerate CSRF token for next submission
$newToken = CSRF::regenerate();

// 9. Return JSON Response
http_response_code(200);
echo json_encode([
    'success' => true,
    'message' => 'JazakAllah Khair! Your inquiry has been received. Our pilgrimage consultants will contact you shortly.',
    'new_csrf_token' => $newToken
]);
exit;
