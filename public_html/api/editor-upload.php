<?php
/**
 * Marvelous Travel Services — Admin Editor Media & Logo Upload API
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (!AdminAuth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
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

$action = trim($_POST['action'] ?? 'upload');

// 1. List Media Action
if ($action === 'list') {
    $media = ContentRepository::getMediaList();
    echo json_encode(['success' => true, 'media' => $media]);
    exit;
}

// 2. Delete Media Action
if ($action === 'delete') {
    $filename = trim($_POST['filename'] ?? '');
    $force = !empty($_POST['force']);
    $res = ContentRepository::deleteMedia($filename, $force);
    if (!$res['success'] && empty($res['in_use'])) {
        http_response_code(400);
    }
    echo json_encode($res);
    exit;
}

// 3. Media Upload (General & Logo Variants)
$file = $_FILES['media_file'] ?? ($_FILES['logo_file'] ?? null);
if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No valid media file provided.']);
    exit;
}

if ($file['size'] > 5 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'File size exceeds 5MB limit.']);
    exit;
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

// The extension must match the real content type (e.g. a PNG cannot be saved as .svg,
// and an SVG cannot be saved as .png), so the stored file is always what its name says.
$extToMime = [
    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png' => ['image/png'],
    'webp' => ['image/webp'],
    'svg' => ['image/svg+xml', 'text/plain', 'text/xml', 'application/xml'],
];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

// SVG is text, so finfo may report text/plain or text/xml for it; the sanitizer
// below validates it as SVG (non-SVG input yields an empty string and is rejected).
$matchesExt = isset($extToMime[$ext]) && in_array($mime, $extToMime[$ext], true);
if (!$matchesExt) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Disallowed format. Only PNG, JPG, WebP, and SVG images allowed, and the extension must match the file contents.']);
    exit;
}
if ($ext === 'svg') {
    $rawSvgCheck = file_get_contents($file['tmp_name']);
    if (stripos((string)$rawSvgCheck, '<svg') === false) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'File is not a valid SVG image.']);
        exit;
    }
}

$targetDir = dirname(__DIR__) . '/assets/img';
if (!is_dir($targetDir)) @mkdir($targetDir, 0755, true);

$safeBaseName = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($file['name'], PATHINFO_FILENAME));
$finalName = "{$safeBaseName}_" . uniqid() . ".{$ext}";
$targetPath = "{$targetDir}/{$finalName}";

// SVG Sanitization
if ($ext === 'svg') {
    $rawSvg = file_get_contents($file['tmp_name']);
    $cleanSvg = ContentRepository::sanitizeSvg($rawSvg);
    if ($cleanSvg === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'SVG could not be parsed safely and was rejected.']);
        exit;
    }
    file_put_contents($targetPath, $cleanSvg);
} else {
    // GD Resize / Optimization for raster images
    if (extension_loaded('gd')) {
        $sourceImg = null;
        if ($ext === 'jpg' || $ext === 'jpeg') {
            $sourceImg = @imagecreatefromjpeg($file['tmp_name']);
        } elseif ($ext === 'png') {
            $sourceImg = @imagecreatefrompng($file['tmp_name']);
        } elseif ($ext === 'webp') {
            $sourceImg = @imagecreatefromwebp($file['tmp_name']);
        }

        if ($sourceImg) {
            $w = imagesx($sourceImg);
            $h = imagesy($sourceImg);
            $maxW = 1920;

            if ($w > $maxW) {
                $newW = $maxW;
                $newH = (int)round(($h / $w) * $maxW);
                $resized = imagecreatetruecolor($newW, $newH);
                if ($ext === 'png' || $ext === 'webp') {
                    imagealphablending($resized, false);
                    imagesavealpha($resized, true);
                }
                imagecopyresampled($resized, $sourceImg, 0, 0, 0, 0, $newW, $newH, $w, $h);
                imagedestroy($sourceImg);
                $sourceImg = $resized;
            }

            if ($ext === 'jpg' || $ext === 'jpeg') {
                imagejpeg($sourceImg, $targetPath, 85);
            } elseif ($ext === 'png') {
                imagepng($sourceImg, $targetPath, 8);
            } elseif ($ext === 'webp') {
                imagewebp($sourceImg, $targetPath, 85);
            }
            imagedestroy($sourceImg);
        } else {
            move_uploaded_file($file['tmp_name'], $targetPath);
        }
    } else {
        move_uploaded_file($file['tmp_name'], $targetPath);
    }
}

// 4. Handle Logo Variant Upload
if ($action === 'upload_logo') {
    $variant = trim($_POST['variant'] ?? 'header'); // header, footer, favicon, apple_touch, og
    $useSingle = !empty($_POST['use_single']);
    $relUrl = "/assets/img/{$finalName}";

    $versionsLogoDir = STORAGE_ROOT . '/versions/logos';
    if (!is_dir($versionsLogoDir)) @mkdir($versionsLogoDir, 0755, true);

    $settings = ContentRepository::getSetting('settings', []);
    $content = ContentRepository::getDraftContent();
    $currSettings = $content['settings'] ?? [];

    $newAssetsVersion = time();
    $currSettings['assets_version'] = (string)$newAssetsVersion;

    if ($useSingle || $variant === 'header') {
        $oldLogo = $currSettings['logo_header'] ?? '';
        if (!empty($oldLogo) && file_exists(dirname(__DIR__) . $oldLogo)) {
            @copy(dirname(__DIR__) . $oldLogo, "{$versionsLogoDir}/" . date('Ymd_His') . "_" . basename($oldLogo));
        }
        $currSettings['logo_header'] = $relUrl;
    }

    if ($useSingle || $variant === 'footer') {
        $currSettings['logo_footer'] = $relUrl;
    }
    if ($useSingle || $variant === 'favicon') {
        $currSettings['favicon'] = $relUrl;
    }
    if ($useSingle || $variant === 'apple_touch') {
        $currSettings['apple_touch_icon'] = $relUrl;
    }
    if ($useSingle || $variant === 'og') {
        $currSettings['og_image'] = $relUrl;
    }

    ContentRepository::saveDraft('settings', 'global', $currSettings);

    echo json_encode([
        'success' => true,
        'message' => "Logo ({$variant}) updated and assets version bumped to {$newAssetsVersion}.",
        'url' => $relUrl,
        'filename' => $finalName,
        'assets_version' => $newAssetsVersion
    ]);
    exit;
}

echo json_encode([
    'success' => true,
    'message' => 'Media file uploaded successfully.',
    'url' => "/assets/img/{$finalName}",
    'filename' => $finalName
]);
exit;
