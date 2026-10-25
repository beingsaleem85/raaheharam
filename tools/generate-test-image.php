<?php
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * Generate a deterministic ~3MB test JPEG image
 */
$dest = $argv[1] ?? __DIR__ . '/test_3mb_slip.jpg';
$w = 3200;
$h = 2400;
$img = imagecreatetruecolor($w, $h);

for ($i = 0; $i < 200; $i++) {
    $color = imagecolorallocate($img, rand(0, 255), rand(0, 255), rand(0, 255));
    imagerectangle($img, rand(0, $w), rand(0, $h), rand(0, $w), rand(0, $h), $color);
}

imagejpeg($img, $dest, 100);
imagedestroy($img);

echo json_encode([
    'file' => $dest,
    'size' => filesize($dest),
    'size_mb' => round(filesize($dest) / (1024 * 1024), 2)
]);
