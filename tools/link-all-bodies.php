<?php
require_once __DIR__ . '/tool-bootstrap.php';
$jsonFile = __DIR__ . '/../public_html/storage/content/site-content.json';
$data = json_decode(file_get_contents($jsonFile), true);
$updated = 0;
$missing = 0;

foreach ($data['services'] as &$svc) {
    $expected = 'bodies/services/' . $svc['slug'] . '.html';
    $fullPath = __DIR__ . '/../public_html/storage/content/' . $expected;
    if (file_exists($fullPath)) {
        if (($svc['body_file'] ?? '') !== $expected) {
            $svc['body_file'] = $expected;
            $updated++;
        }
    } else {
        echo "MISSING SERVICE BODY: $fullPath\n";
        $missing++;
    }
}
unset($svc);

foreach ($data['guides'] as &$guide) {
    $expected = 'bodies/guides/' . $guide['slug'] . '.html';
    $fullPath = __DIR__ . '/../public_html/storage/content/' . $expected;
    if (file_exists($fullPath)) {
        if (($guide['body_file'] ?? '') !== $expected) {
            $guide['body_file'] = $expected;
            $updated++;
        }
    } else {
        echo "MISSING GUIDE BODY: $fullPath\n";
        $missing++;
    }
}
unset($guide);

if ($updated > 0) {
    file_put_contents($jsonFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    echo "Updated $updated body_file references in site-content.json\n";
} else {
    echo "All body_file references were already up-to-date!\n";
}

echo "Total missing: $missing\n";
