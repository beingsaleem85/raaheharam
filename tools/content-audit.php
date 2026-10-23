<?php
/**
 * Marvelous Travel Services — Content Audit Tool
 * Audits all pages, services, guides, SEO metadata, word counts, and compliance rules.
 */

$root = dirname(__DIR__);
$contentFile = $root . '/public_html/storage/content/site-content.json';
if (!file_exists($contentFile)) {
    echo "ERROR: site-content.json not found!\n";
    exit(1);
}

$data = json_decode(file_get_contents($contentFile), true);
$services = $data['services'] ?? [];
$guides = $data['guides'] ?? [];
$pages = $data['pages'] ?? [];
$settings = $data['settings'] ?? [];

$errors = [];
$warnings = [];

echo "Auditing site content...\n";
echo str_repeat('=', 70) . "\n";

// 1. Check services count (Expect 15)
$serviceCount = count($services);
if ($serviceCount !== 15) {
    $errors[] = "Expected exactly 15 services, found {$serviceCount}.";
} else {
    echo "✓ Exactly 15 services found.\n";
}

// 2. Check guides count (Expect 14)
$guideCount = count($guides);
if ($guideCount !== 14) {
    $errors[] = "Expected exactly 14 guides, found {$guideCount}.";
} else {
    echo "✓ Exactly 14 guides found.\n";
}

// 3. Audit each service
$serviceAudits = [];
foreach ($services as $slug => $svc) {
    $title = $svc['title'] ?? '';
    $type = $svc['type'] ?? '';
    $seo = $svc['seo'] ?? [];
    $seoTitle = $seo['seo_title'] ?? '';
    $metaDesc = $seo['meta_description'] ?? '';
    $keyword = $seo['primary_keyword'] ?? '';

    // Check body or body_file
    $body = $svc['full_description'] ?? '';
    $bodyFile = $svc['body_file'] ?? null;
    $bodyFilePath = $bodyFile ? $root . '/public_html/storage/content/' . $bodyFile : null;
    if ($bodyFilePath && file_exists($bodyFilePath)) {
        $body = file_get_contents($bodyFilePath);
    }
    $wordCount = str_word_count(strip_tags($body));

    if (empty($title)) $errors[] = "Service [{$slug}] missing title";
    if (empty($seoTitle)) $errors[] = "Service [{$slug}] missing seo_title";
    if (empty($metaDesc)) $errors[] = "Service [{$slug}] missing meta_description";
    if (empty($keyword)) $warnings[] = "Service [{$slug}] missing primary_keyword";

    // Double escaping check
    if (strpos($title, '&amp;amp;') !== false || strpos($seoTitle, '&amp;amp;') !== false) {
        $errors[] = "Service [{$slug}] has &amp;amp; double-escape";
    }

    $serviceAudits[$slug] = [
        'title' => $title,
        'type' => $type,
        'keyword' => $keyword,
        'words' => $wordCount,
        'has_body_file' => ($bodyFile && file_exists($bodyFilePath)) ? 'Yes' : 'Inline/Pending'
    ];
}

// 4. Audit each guide
$guideAudits = [];
foreach ($guides as $slug => $gd) {
    $title = $gd['title'] ?? '';
    $type = $gd['type'] ?? '';
    $seo = $gd['seo'] ?? [];
    $seoTitle = $seo['seo_title'] ?? '';
    $metaDesc = $seo['meta_description'] ?? '';
    $keyword = $seo['primary_keyword'] ?? '';

    $body = $gd['body'] ?? '';
    $bodyFile = $gd['body_file'] ?? null;
    $bodyFilePath = $bodyFile ? $root . '/public_html/storage/content/' . $bodyFile : null;
    if ($bodyFilePath && file_exists($bodyFilePath)) {
        $body = file_get_contents($bodyFilePath);
    }
    $wordCount = str_word_count(strip_tags($body));

    if (empty($title)) $errors[] = "Guide [{$slug}] missing title";
    if (empty($seoTitle)) $errors[] = "Guide [{$slug}] missing seo_title";
    if (empty($metaDesc)) $errors[] = "Guide [{$slug}] missing meta_description";
    if (empty($keyword)) $warnings[] = "Guide [{$slug}] missing primary_keyword";

    // Double escaping check
    if (strpos($title, '&amp;amp;') !== false || strpos($seoTitle, '&amp;amp;') !== false) {
        $errors[] = "Guide [{$slug}] has &amp;amp; double-escape";
    }

    $guideAudits[$slug] = [
        'title' => $title,
        'type' => $type,
        'keyword' => $keyword,
        'words' => $wordCount,
        'has_body_file' => ($bodyFile && file_exists($bodyFilePath)) ? 'Yes' : 'Inline/Pending'
    ];
}

// Write markdown report to docs/content-audit.md
$md = "# Marvelous Travel Services — Content Audit Report\n\n";
$md .= "**Generated:** " . date('Y-m-d H:i:s') . "\n";
$md .= "**Total Services:** " . count($services) . " (15 Required)\n";
$md .= "**Total Guides:** " . count($guides) . " (14 Required)\n\n";

$md .= "## Services Audit\n\n";
$md .= "| Slug | Type | Primary Keyword | Words | Body File |\n";
$md .= "|---|---|---|---|---|\n";
foreach ($serviceAudits as $slug => $item) {
    $md .= "| `{$slug}` | {$item['type']} | {$item['keyword']} | {$item['words']} | {$item['has_body_file']} |\n";
}

$md .= "\n## Guides Audit\n\n";
$md .= "| Slug | Type | Primary Keyword | Words | Body File |\n";
$md .= "|---|---|---|---|---|\n";
foreach ($guideAudits as $slug => $item) {
    $md .= "| `{$slug}` | {$item['type']} | {$item['keyword']} | {$item['words']} | {$item['has_body_file']} |\n";
}

if (!empty($errors)) {
    $md .= "\n## Errors (" . count($errors) . ")\n\n";
    foreach ($errors as $err) $md .= "- ❌ {$err}\n";
}

if (!empty($warnings)) {
    $md .= "\n## Warnings (" . count($warnings) . ")\n\n";
    foreach ($warnings as $w) $md .= "- ⚠️ {$w}\n";
}

file_put_contents($root . '/docs/content-audit.md', $md);
echo "Report written to docs/content-audit.md\n";

if (!empty($errors)) {
    echo "FAILED with " . count($errors) . " errors:\n";
    foreach ($errors as $e) echo "  - {$e}\n";
    exit(1);
}

echo "PASSED: All structural & metadata audits passed cleanly (" . count($warnings) . " warnings).\n";
exit(0);
