<?php
/**
 * Marvelous Travel Services — Umrah Package Lucky Draw Submission Handler
 * Endpoint: /api/v1/lucky-draw/submit & /api/lucky-draw-submit.php
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed. POST required.']);
    exit;
}

// 0. On Vercel the local JSON fallback cannot be written. Without Supabase an entry would be
// accepted but never saved, so refuse the submission instead of losing it silently.
if (IS_VERCEL && !SupabaseClient::isConfigured()) {
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'Lucky draw registration is temporarily unavailable. Please contact us on WhatsApp.']);
    exit;
}

// 1. Honeypot check
if (!empty($_POST['website_hp'])) {
    // Silent success for automated bots
    echo json_encode([
        'success' => true,
        'entry_code' => 'UPLD-' . date('Y') . '-000000',
        'message' => 'Your entry has been received.'
    ]);
    exit;
}

// 2. CSRF Token Verification
$csrfToken = $_POST['csrf_token'] ?? '';
if (!CSRF::validateToken($csrfToken)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid or expired security token. Please refresh the page and try again.']);
    exit;
}

// 3. Rate Limiting (Max 5 submissions per hour per IP)
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$ipHash = md5($clientIp);
$rateLimitFile = TMP_ROOT . '/rate_ld_' . $ipHash . '.json';
$now = time();
$window = 3600; // 1 hour
$maxAttempts = 5;

$attempts = [];
if (file_exists($rateLimitFile)) {
    $rawAttempts = json_decode(@file_get_contents($rateLimitFile), true);
    if (is_array($rawAttempts)) {
        $attempts = array_filter($rawAttempts, fn($ts) => ($now - $ts) < $window);
    }
}

if (count($attempts) >= $maxAttempts) {
    http_response_code(429);
    echo json_encode(['success' => false, 'message' => 'Rate limit exceeded. You may only submit 5 lucky draw entries per hour from this connection.']);
    exit;
}

// 4. Input Fields Validation
$fullName = trim($_POST['full_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$cnic = trim($_POST['cnic_or_passport'] ?? '');
$address = trim($_POST['mailing_address'] ?? '');

$errors = [];

if (empty($fullName) || !Validators::validateFullName($fullName)) {
    $errors['full_name'] = 'Full name must be at least 3 characters and contain only letters and spaces.';
}

if (empty($phone) || !Validators::validatePhone($phone)) {
    $errors['phone'] = 'Please enter a valid Pakistani mobile number (03XXXXXXXXX or +923XXXXXXXXX).';
}

if (empty($email) || !Validators::validateEmail($email)) {
    $errors['email'] = 'Please provide a valid email address.';
}

if (empty($cnic) || !Validators::validateCnicOrPassport($cnic)) {
    $errors['cnic_or_passport'] = 'Please provide a valid 13-digit CNIC or 6-9 character Passport number.';
}

if (empty($address) || !Validators::validateMailingAddress($address)) {
    $errors['mailing_address'] = 'Mailing address must be at least 10 characters in length.';
}

// 5. File Upload Verification (Strict MIME & Size <= 1MB)
$uploadedFile = $_FILES['payment_screenshot'] ?? null;
if (!$uploadedFile || $uploadedFile['error'] !== UPLOAD_ERR_OK) {
    $errors['payment_screenshot'] = 'Please attach your payment deposit slip (PNG, JPG, or PDF up to 1 MB).';
} else {
    // Check file size (1MB = 1048576 bytes)
    if ($uploadedFile['size'] > 1048576) {
        $errors['payment_screenshot'] = 'File size exceeds the 1 MB limit. Please compress your screenshot before uploading.';
    }

    // Strict MIME validation via fileinfo
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $uploadedFile['tmp_name']);
    finfo_close($finfo);

    $allowedMimes = ['image/jpeg', 'image/png', 'application/pdf'];
    $allowedExts = ['jpg', 'jpeg', 'png', 'pdf'];
    $ext = strtolower(pathinfo($uploadedFile['name'], PATHINFO_EXTENSION));

    if (!in_array($mimeType, $allowedMimes, true) || !in_array($ext, $allowedExts, true)) {
        $errors['payment_screenshot'] = 'Invalid file format. Only authentic JPG, PNG images and PDF documents are allowed.';
    }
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

// 5b. Optional Turnstile check (only when enabled in config)
if (Turnstile::enabled() && !Turnstile::verify((string)($_POST['cf-turnstile-response'] ?? ''), $clientIp)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Security check failed. Please complete the verification and try again.']);
    exit;
}

// 5c. Duplicate detection. Policy: warn (default, allow and flag), block, or allow.
$duplicateOf = LuckyDrawDuplicates::find([
    'cnic_or_passport' => $cnic,
    'phone' => $phone,
    'email' => $email,
], LuckyDrawDuplicates::loadExisting());
if (!empty($duplicateOf) && LuckyDrawDuplicates::policy() === 'block') {
    http_response_code(409);
    echo json_encode([
        'success' => false,
        'message' => 'An entry with this CNIC/passport, or with this phone and email, is already registered. Please contact us on WhatsApp if you need help.'
    ]);
    exit;
}

// Record submission attempt
$attempts[] = $now;
@file_put_contents($rateLimitFile, json_encode(array_values($attempts)));

// 6. Generate Sequence Tracking ID: UPLD-<YEAR>-<6DIGIT>
$year = date('Y');
$dataFile = STORAGE_ROOT . '/data/lucky_draw_entries.json';
$seqNumber = 1;

if (file_exists($dataFile)) {
    $existing = json_decode(@file_get_contents($dataFile), true);
    if (is_array($existing)) {
        $seqNumber = count($existing) + 1;
    }
}

$entryCode = sprintf('UPLD-%s-%06d', $year, $seqNumber);

// 7. Temporary attachment handling & zero permanent disk storage policy
$tmpDir = TMP_ROOT;
if (!is_dir($tmpDir)) {
    @mkdir($tmpDir, 0755, true);
}
$tempFileName = "slip_" . uniqid() . "_{$entryCode}.{$ext}";
$tempFilePath = "{$tmpDir}/{$tempFileName}";

$moved = move_uploaded_file($uploadedFile['tmp_name'], $tempFilePath);
if (!$moved) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to process payment slip attachment.']);
    exit;
}

try {
    $entryData = [
        'entry_code' => $entryCode,
        'full_name' => $fullName,
        'phone' => $phone,
        'email' => $email,
        'cnic_or_passport' => $cnic,
        'mailing_address' => $address,
        'status' => 'pending',
        'ip_address' => $clientIp,
        'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
        // Flag for the admin team. Warn policy still accepts the entry.
        'possible_duplicate' => !empty($duplicateOf),
        'duplicate_of' => implode(',', $duplicateOf),
    ];

    // Dispatch transactional email with screenshot attached
    $mailResult = Mailer::sendLuckyDrawNotification($entryData, $tempFilePath);
    $entryData['email_sent'] = !empty($mailResult['success']);

    // Persist entry record to Supabase / Local Fallback
    $dbResult = SupabaseClient::insertLuckyDraw($entryData);

} finally {
    // PRIVACY ENFORCEMENT: Never store payment slip permanently on disk
    if (file_exists($tempFilePath)) {
        @unlink($tempFilePath);
    }
}

// Regenerate CSRF token
$newToken = CSRF::regenerate();

http_response_code(200);
echo json_encode([
    'success' => true,
    'entry_code' => $entryCode,
    'message' => "Mubarak! Your Lucky Draw entry has been successfully registered under Entry Code: {$entryCode}. Please save this tracking code for the official balloting announcement.",
    'new_csrf_token' => $newToken
]);
exit;
