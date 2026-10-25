<?php
require_once __DIR__ . '/tool-bootstrap.php';
$contentFile = __DIR__ . '/../public_html/storage/content/site-content.json';
$data = json_decode(file_get_contents($contentFile), true);

$serviceBodies = [
    'umrah-packages',
    'economy-umrah-packages',
    '3-star-umrah-packages',
    '4-star-umrah-packages',
    '5-star-vip-umrah-packages',
    '7-days-umrah-package',
    '10-days-umrah-package',
    '15-days-umrah-package',
    '21-days-umrah-package'
];

foreach ($serviceBodies as $slug) {
    if (isset($data['services'][$slug])) {
        $data['services'][$slug]['body_file'] = "bodies/services/{$slug}.html";
    }
}

$guideBodies = [
    'umrah-visa-from-pakistan',
    'how-to-perform-umrah',
    'avoid-fake-umrah-agents-pakistan'
];

foreach ($guideBodies as $slug) {
    if (isset($data['guides'][$slug])) {
        $data['guides'][$slug]['body_file'] = "bodies/guides/{$slug}.html";
    }
}

file_put_contents($contentFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
echo "Linked " . count($serviceBodies) . " services and " . count($guideBodies) . " guides to body files.\n";
