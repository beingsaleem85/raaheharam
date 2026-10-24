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

$allowedMimes = ['image/jpeg', 'image/png', 'image/svg+xml', 'image/webp'];
$allowedExts = ['jpg', 'jpeg', 'png', 'svg', 'webp'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($mime, $allowedMimes, true) || !in_array($ext, $allowedExts, true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Disallowed format. Only PNG, JPG, WebP, and SVG images allowed.']);
    exit;
}

$targetDir = dirname(__DIR__) . '/assets/img';
if (!is_dir($targetDir)) @mkdir($targetDir, 0755, true);

$safeBaseName = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($file['name'], PATHINFO_FILENAME));
$finalName = "{$safeBaseName}_" . uniqid() . ".{$ext}";
$targetPath = "{$targetDir}/{$finalName}";

// SVG Sanitization
if ($ext === 'svg' || $mime === 'image/svg+xml') {
    $rawSvg = file_get_contents($file['tmp_name']);
    $cleanSvg = ContentRepository::sanitizeSvg($rawSvg);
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

    $versionsLogoDir = dirname(__DIR__) . '/storage/versions/logos';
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
