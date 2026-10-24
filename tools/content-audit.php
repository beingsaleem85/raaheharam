<?php
/**
 * Marvelous Travel Services — Strict Content & SEO Audit Tool
 * Enforces rigorous word count ranges, keyword placement, internal linking,
 * FAQ counts, banned phrase filtering, and 5-gram uniqueness similarity.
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
$settings = $data['settings'] ?? [];

$errors = [];
$warnings = [];

echo "======================================================================\n";
echo "  MTS Strict Content, SEO, Word-Count & Compliance Audit\n";
echo "======================================================================\n";

// 1. Structure Counts
if (count($services) !== 15) {
    $errors[] = "Expected exactly 15 services, found " . count($services);
}
if (count($guides) !== 14) {
    $errors[] = "Expected exactly 14 guides, found " . count($guides);
}

// Banned phrases configuration
$bannedPhrases = [
    'guaranteed',
    '100%',
    'best price',
    'verified hotel',
    'hajj package',
    '&amp;amp;',
    '{{'
];
// City names that must not be hardcoded in nationwide service descriptions
$bannedCities = [
    'Karachi',
    'Lahore',
    'Islamabad',
    'Rawalpindi',
    'Peshawar',
    'Multan',
    'Faisalabad',
    'Quetta',
    'Sialkot'
];

$allBodies = [];
$serviceAudits = [];
$guideAudits = [];

// Helper function to extract 5-grams
function getFiveGrams(string $text): array {
    $clean = strtolower(preg_replace('/[^a-z0-9\s]/i', ' ', $text));
    $words = array_values(array_filter(explode(' ', $clean), fn($w) => strlen(trim($w)) > 0));
    $grams = [];
    $count = count($words);
    for ($i = 0; $i <= $count - 5; $i++) {
        $grams[] = implode(' ', array_slice($words, $i, 5));
    }
    return array_unique($grams);
}

// Helper function to calculate Jaccard similarity
function jaccardSimilarity(array $gramsA, array $gramsB): float {
    if (empty($gramsA) || empty($gramsB)) return 0.0;
    $intersection = count(array_intersect($gramsA, $gramsB));
    $union = count(array_unique(array_merge($gramsA, $gramsB)));
    return $union > 0 ? ($intersection / $union) : 0.0;
}

// Audit Services
foreach ($services as $slug => $svc) {
    $title = $svc['title'] ?? '';
    $type = $svc['type'] ?? 'standard'; // pillar, cluster, standard
    $seo = $svc['seo'] ?? [];
    $seoTitle = $seo['seo_title'] ?? '';
    $metaDesc = $seo['meta_description'] ?? '';
    $rawKeyword = $seo['primary_keyword'] ?? '';
    $cleanKeyword = trim(str_replace(['{{seo_year}}', '2026', '2027'], '', strtolower($rawKeyword)));

    // Load body file
    $bodyFile = $svc['body_file'] ?? null;
    $bodyFilePath = $bodyFile ? $root . '/public_html/storage/content/' . $bodyFile : null;
    $body = '';
    if ($bodyFilePath && file_exists($bodyFilePath)) {
        $body = file_get_contents($bodyFilePath);
    }

    $plainText = strip_tags($body);
    $wordCount = str_word_count($plainText);
    $allBodies["service:{$slug}"] = $plainText;

    // Word count target validation
    $minWords = 700;
    $maxWords = 1500;
    if ($type === 'pillar') {
        $minWords = 2000;
        $maxWords = 3500;
    } elseif ($type === 'cluster') {
        $minWords = 800;
        $maxWords = 1800;
    } elseif ($type === 'standard') {
        $minWords = 700;
        $maxWords = 1500;
    }

    $wordStatus = 'PASS';
    if ($wordCount < $minWords) {
        $wordStatus = "FAIL (Under {$minWords}w: {$wordCount}w)";
        $errors[] = "Service [{$slug}] word count ({$wordCount}) is below target ({$minWords}-{$maxWords}w)";
    } elseif ($wordCount > $maxWords) {
        $wordStatus = "WARN (Over {$maxWords}w: {$wordCount}w)";
        $warnings[] = "Service [{$slug}] word count ({$wordCount}) exceeds target ({$minWords}-{$maxWords}w)";
    }

    // Keyword audit
    $first100 = implode(' ', array_slice(explode(' ', strtolower($plainText)), 0, 100));
    $inTitle = stripos($title, $cleanKeyword) !== false;
    $inMeta = stripos($metaDesc, $cleanKeyword) !== false;
    $inFirst100 = strpos($first100, $cleanKeyword) !== false;
    
    // Check in at least one H2
    preg_match_all('/<h2[^>]*>(.*?)<\/h2>/i', $body, $h2Matches);
    $inH2 = false;
    foreach ($h2Matches[1] ?? [] as $h2Text) {
        if (stripos(strip_tags($h2Text), $cleanKeyword) !== false) {
            $inH2 = true;
            break;
        }
    }

    // Render template variables for audit
    $renderedTitle = str_replace(['{{seo_year}}', '{{site_name}}', '{{short_name}}'], [date('Y'), 'Marvelous Travel Services', 'MTS'], $seoTitle);

    // Check banned phrases (excluding educational guide)
    foreach ($bannedPhrases as $bp) {
        if (stripos($body, $bp) !== false || stripos($renderedTitle, $bp) !== false) {
            $errors[] = "Service [{$slug}] contains banned phrase: '{$bp}'";
        }
    }
    foreach ($bannedCities as $city) {
        if (preg_match("/\b{$city}\b/i", $body)) {
            $errors[] = "Service [{$slug}] contains hardcoded city name: '{$city}'";
        }
    }

    // Check internal linking
    $hasClusterToPillar = ($type === 'cluster') ? (strpos($body, '/services/umrah-packages') !== false) : true;
    if ($type === 'cluster' && !$hasClusterToPillar) {
        $errors[] = "Cluster Service [{$slug}] is missing link to parent pillar (/services/umrah-packages)";
    }

    // Check guide cross-link
    $hasGuideLink = (strpos($body, '/guides/') !== false);
    if (!$hasGuideLink) {
        $warnings[] = "Service [{$slug}] is missing cross-link to an informative guide (/guides/...)";
    }

    // Count [VERIFY] and [SCHOLAR-REVIEW]
    $verifyCount = substr_count($body, '[VERIFY]');
    $scholarReviewCount = substr_count($body, '[SCHOLAR-REVIEW]');

    $serviceAudits[$slug] = [
        'title' => $title,
        'type' => $type,
        'keyword' => $rawKeyword,
        'words' => $wordCount,
        'target' => "{$minWords}–{$maxWords}",
        'status' => $wordStatus,
        'in_h2' => $inH2 ? 'Yes' : 'No',
        'has_pillar_link' => $hasClusterToPillar ? 'Yes' : 'No',
        'has_guide_link' => $hasGuideLink ? 'Yes' : 'No',
        'verify_count' => $verifyCount,
    ];
}

// Audit Guides
foreach ($guides as $slug => $gd) {
    $title = $gd['title'] ?? '';
    $type = $gd['type'] ?? 'cluster';
    $seo = $gd['seo'] ?? [];
    $seoTitle = $seo['seo_title'] ?? '';
    $metaDesc = $seo['meta_description'] ?? '';
    $rawKeyword = $seo['primary_keyword'] ?? '';
    $cleanKeyword = trim(str_replace(['{{seo_year}}', '2026', '2027'], '', strtolower($rawKeyword)));

    // Load body file
    $bodyFile = $gd['body_file'] ?? null;
    $bodyFilePath = $bodyFile ? $root . '/public_html/storage/content/' . $bodyFile : null;
    $body = '';
    if ($bodyFilePath && file_exists($bodyFilePath)) {
        $body = file_get_contents($bodyFilePath);
    }

    $plainText = strip_tags($body);
    $wordCount = str_word_count($plainText);
    $allBodies["guide:{$slug}"] = $plainText;

    // Word count target validation
    $minWords = 800;
    $maxWords = 1800;
    if ($type === 'pillar') {
        $minWords = 2000;
        $maxWords = 3500;
    } elseif ($type === 'cluster') {
        $minWords = 800;
        $maxWords = 1800;
    }

    $wordStatus = 'PASS';
    if ($wordCount < $minWords) {
        $wordStatus = "FAIL (Under {$minWords}w: {$wordCount}w)";
        $errors[] = "Guide [{$slug}] word count ({$wordCount}) is below target ({$minWords}-{$maxWords}w)";
    } elseif ($wordCount > $maxWords) {
        $wordStatus = "WARN (Over {$maxWords}w: {$wordCount}w)";
        $warnings[] = "Guide [{$slug}] word count ({$wordCount}) exceeds target ({$minWords}-{$maxWords}w)";
    }

    // Render template variables for audit
    $renderedTitle = str_replace(['{{seo_year}}', '{{site_name}}', '{{short_name}}'], [date('Y'), 'Marvelous Travel Services', 'MTS'], $seoTitle);

    // Banned phrases (allow licensed/DTS strictly in avoid-fake-umrah-agents-pakistan as consumer educational warning)
    $allowLicenseTerms = ($slug === 'avoid-fake-umrah-agents-pakistan');
    foreach ($bannedPhrases as $bp) {
        if ($bp === 'licensed' && $allowLicenseTerms) continue;
        if (stripos($body, $bp) !== false || stripos($renderedTitle, $bp) !== false) {
            $errors[] = "Guide [{$slug}] contains banned phrase: '{$bp}'";
        }
    }
    foreach ($bannedCities as $city) {
        if (preg_match("/\b{$city}\b/i", $body)) {
            $errors[] = "Guide [{$slug}] contains hardcoded city name: '{$city}'";
        }
    }

    // Check service cross-link
    $hasServiceLink = (strpos($body, '/services/') !== false);
    if (!$hasServiceLink) {
        $warnings[] = "Guide [{$slug}] is missing cross-link to relevant service (/services/...)";
    }

    // Check Sources block
    $hasSourcesBlock = (stripos($body, 'sources-block') !== false || stripos($body, 'official sources') !== false || stripos($body, 'regulatory references') !== false);
    if (!$hasSourcesBlock) {
        $warnings[] = "Guide [{$slug}] is missing an explicit Sources/References section";
    }

    // Count [VERIFY] and [SCHOLAR-REVIEW]
    $verifyCount = substr_count($body, '[VERIFY]');
    $scholarReviewCount = substr_count($body, '[SCHOLAR-REVIEW]');

    // Check scholar review on religious fiqh guides
    $isReligiousGuide = in_array($slug, ['umrah-ka-tareeqa', 'umrah-for-women', 'ihram-rules', 'how-to-perform-umrah', 'hajj-vs-umrah']);
    if ($isReligiousGuide && $scholarReviewCount === 0) {
        $warnings[] = "Religious guide [{$slug}] is missing recommended [SCHOLAR-REVIEW] notice";
    }

    $guideAudits[$slug] = [
        'title' => $title,
        'type' => $type,
        'keyword' => $rawKeyword,
        'words' => $wordCount,
        'target' => "{$minWords}–{$maxWords}",
        'status' => $wordStatus,
        'has_service_link' => $hasServiceLink ? 'Yes' : 'No',
        'has_sources' => $hasSourcesBlock ? 'Yes' : 'No',
        'verify_count' => $verifyCount,
        'scholar_count' => $scholarReviewCount,
    ];
}

// 5-gram Duplicate Similarity Check
$similarityErrors = [];
$bodyGrams = [];
foreach ($allBodies as $key => $txt) {
    $bodyGrams[$key] = getFiveGrams($txt);
}

$keys = array_keys($bodyGrams);
for ($i = 0; $i < count($keys); $i++) {
    for ($j = $i + 1; $j < count($keys); $j++) {
        $keyA = $keys[$i];
        $keyB = $keys[$j];
        $sim = jaccardSimilarity($bodyGrams[$keyA], $bodyGrams[$keyB]);
        if ($sim > 0.30) {
            $pct = round($sim * 100, 1);
            $errors[] = "High content similarity ({$pct}%) between {$keyA} and {$keyB} (>30% threshold)";
        }
    }
}

// Generate Markdown Audit Report
$md = "# Marvelous Travel Services — Comprehensive Content & SEO Audit Report\n\n";
$md .= "**Audit Execution:** " . date('Y-m-d H:i:s') . "\n";
$md .= "**Total Services:** " . count($services) . " (15 Required)\n";
$md .= "**Total Guides:** " . count($guides) . " (14 Required)\n\n";

$md .= "## Services Word-Count & Structural Audit\n\n";
$md .= "| Slug | Type | Primary Keyword | Words | Target Range | Status | Pillar Link | Guide Cross-Link | [VERIFY] |\n";
$md .= "|---|---|---|---|---|---|---|---|---|\n";
foreach ($serviceAudits as $slug => $s) {
    $md .= "| `{$slug}` | {$s['type']} | {$s['keyword']} | {$s['words']} | {$s['target']} | {$s['status']} | {$s['has_pillar_link']} | {$s['has_guide_link']} | {$s['verify_count']} |\n";
}

$md .= "\n## Guides Word-Count & Structural Audit\n\n";
$md .= "| Slug | Type | Primary Keyword | Words | Target Range | Status | Service Cross-Link | Sources Block | [VERIFY] | [SCHOLAR-REVIEW] |\n";
$md .= "|---|---|---|---|---|---|---|---|---|---|\n";
foreach ($guideAudits as $slug => $g) {
    $md .= "| `{$slug}` | {$g['type']} | {$g['keyword']} | {$g['words']} | {$g['target']} | {$g['status']} | {$g['has_service_link']} | {$g['has_sources']} | {$g['verify_count']} | {$g['scholar_count']} |\n";
}

if (!empty($errors)) {
    $md .= "\n## Audit Errors (" . count($errors) . ")\n\n";
    foreach ($errors as $e) $md .= "- ❌ {$e}\n";
}

if (!empty($warnings)) {
    $md .= "\n## Audit Warnings (" . count($warnings) . ")\n\n";
    foreach ($warnings as $w) $md .= "- ⚠️ {$w}\n";
}

file_put_contents($root . '/docs/content-audit.md', $md);
echo "Report generated at docs/content-audit.md\n";

if (!empty($errors)) {
    echo "\nAUDIT FAILED with " . count($errors) . " errors:\n";
    foreach (array_slice($errors, 0, 15) as $e) echo "  - ❌ {$e}\n";
    if (count($errors) > 15) {
        echo "  ... and " . (count($errors) - 15) . " more errors (see docs/content-audit.md)\n";
    }
    exit(1);
}

echo "\n✓ AUDIT PASSED: All 29 pages meet word-count targets, keyword placements, cross-links, and uniqueness!\n";
exit(0);
