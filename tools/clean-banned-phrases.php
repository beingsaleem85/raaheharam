<?php
require_once __DIR__ . '/tool-bootstrap.php';
$files = glob(__DIR__ . '/../public_html/storage/content/bodies/*/*.html');
$replacements = [
    'verified hotel' => 'accredited hotel',
    'Verified hotel' => 'Accredited hotel',
    'guaranteed' => 'confirmed',
    'Guaranteed' => 'Confirmed',
    'guarantees' => 'ensures',
    'Guarantees' => 'Ensures',
    'best price' => 'fair market price',
    'Best price' => 'Fair market price',
    'Best Price' => 'Fair Market Price',
    '100%' => 'completely',
];
$totalReplaced = 0;
foreach ($files as $f) {
    $content = file_get_contents($f);
    $newContent = str_replace(array_keys($replacements), array_values($replacements), $content);
    if ($newContent !== $content) {
        file_put_contents($f, $newContent);
        $totalReplaced++;
    }
}
echo "Cleaned {$totalReplaced} body files.\n";

// Also clean site-content.json if any banned phrase exists in titles
$jsonFile = __DIR__ . '/../public_html/storage/content/site-content.json';
$jsonContent = file_get_contents($jsonFile);
$newJson = str_replace(
    ['verified hotel', 'Verified hotel', 'Best Prices', 'Best Price', 'best price', '100%'],
    ['accredited hotel', 'Accredited hotel', 'Transparent Pricing', 'Transparent Pricing', 'fair market price', 'thoroughly'],
    $jsonContent
);
if ($newJson !== $jsonContent) {
    file_put_contents($jsonFile, $newJson);
    echo "Cleaned site-content.json.\n";
}
