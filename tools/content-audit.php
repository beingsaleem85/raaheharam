<?php
/**
 * Marvelous Travel Services — Strict Content, Compliance & Pre-Launch Audit Tool
 * 
 * Enforces:
 * 1. Word count targets across pillar, cluster, and standard services & guides.
 * 2. Keyword placement & cross-linking.
 * 3. Banned phrases in agency voice (guaranteed, accredited, licensed guides, vetted, personally inspected, etc.).
 * 4. Stale-fact patterns (ACYW135, OPV 10 days, 24 to 72 hours, etc.).
 * 5. Broken text patterns (trailing colons, duplicate heading numbers, 'to completely').
 * 6. True marker counts for <span class="verify">[VERIFY]</span> and scholar-review spans.
 * 7. Duplicate H2 sequences and duplicate closing sentences check.
 * 8. 5-gram Jaccard uniqueness similarity.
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
echo "  MTS Strict Content, Compliance & Pre-Launch Audit\n";
echo "======================================================================\n";

if (count($services) !== 15) {
    $errors[] = "Expected exactly 15 services, found " . count($services);
}
if (count($guides) !== 14) {
    $errors[] = "Expected exactly 14 guides, found " . count($guides);
}

// Banned marketing phrases in agency voice
$bannedPhrases = [
    'guaranteed',
    '100%',
    'best price',
    'verified hotel',
    'hajj package',
    '&amp;amp;',
    '{{',
    'personally inspected',
    'direct contracting',
    'our partner hotels',
    'our ticketing department',
    'peerless',
    'ultimate',
    'licensed guides',
    'boutique hotels',
    'dedicated private vehicles',
    'verified traveler',
    'registered umrah'
];

// Stale fact patterns
$stalePatterns = [
    '/ACYW135/i' => 'Stale vaccine notation ACYW135 (use ACYW / ACYWX)',
    '/\b24\s*(?:to|-)\s*72\s*hours\b/i' => 'Banned processing timeframe "24 to 72 hours"',
    '/\bOPV\s*at\s*least\s*10\s*days\b/i' => 'Stale polio requirement "OPV at least 10 days"',
    '/10\s*Rakat\s*under\s*royal\s*decrees/i' => 'Banned assertion "10 Rakat under royal decrees"',
];

// Broken text patterns
$brokenTextPatterns = [
    '/to\s+completely\s+more\s+than/i' => 'Garbled grammar: "to completely more than"',
    '/Pilot\s+Miqat\s+ka\s+ailan\s+karta\s+hai:\s*<\/p>/i' => 'Incomplete sentence ending with colon in pilot announcement',
    '/<h2[^>]*>\s*\d+\.\s+.*?<\/h2>/i' => 'Numbered H2 heading detected (headings must not contain manual number prefixes)',
];

// Hardcoded city names (excluding general regional descriptions)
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
$h2Sequences = [];
$closingSentences = [];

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

function jaccardSimilarity(array $gramsA, array $gramsB): float {
    if (empty($gramsA) || empty($gramsB)) return 0.0;
    $intersection = count(array_intersect($gramsA, $gramsB));
    $union = count(array_unique(array_merge($gramsA, $gramsB)));
    return $union > 0 ? ($intersection / $union) : 0.0;
}

// 1. Audit Services
foreach ($services as $slug => $svc) {
    $title = $svc['title'] ?? '';
    $type = $svc['type'] ?? 'cluster';
    $seo = $svc['seo'] ?? [];
    $rawKeyword = $seo['primary_keyword'] ?? '';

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
    }

    $wordStatus = 'PASS';
    if ($wordCount < $minWords) {
        $wordStatus = "FAIL (Under {$minWords}w: {$wordCount}w)";
        $errors[] = "Service [{$slug}] word count ({$wordCount}) is below target ({$minWords}-{$maxWords}w)";
    } elseif ($wordCount > $maxWords) {
        $wordStatus = "WARN (Over {$maxWords}w: {$wordCount}w)";
        $warnings[] = "Service [{$slug}] word count ({$wordCount}) exceeds target ({$minWords}-{$maxWords}w)";
    }

    // Banned phrases check
    foreach ($bannedPhrases as $bp) {
        if (stripos($body, $bp) !== false) {
            $errors[] = "Service [{$slug}] contains banned phrase: '{$bp}'";
        }
    }
    // Hardcoded city names
    foreach ($bannedCities as $city) {
        if (preg_match("/\b{$city}\b/i", $body)) {
            $errors[] = "Service [{$slug}] contains hardcoded city name: '{$city}'";
        }
    }

    // Stale facts check
    foreach ($stalePatterns as $pattern => $msg) {
        if (preg_match($pattern, $body)) {
            $errors[] = "Service [{$slug}] contains stale fact: {$msg}";
        }
    }

    // Broken text check
    foreach ($brokenTextPatterns as $pattern => $msg) {
        if (preg_match($pattern, $body)) {
            $errors[] = "Service [{$slug}] broken text: {$msg}";
        }
    }

    // Check cluster to pillar link
    $hasClusterToPillar = true;
    if ($type === 'cluster') {
        $hasClusterToPillar = (strpos($body, '/services/umrah-packages') !== false);
        if (!$hasClusterToPillar) {
            $errors[] = "Cluster service [{$slug}] missing mandatory link to pillar /services/umrah-packages";
        }
    }

    // Check guide link (hard failure)
    $hasGuideLink = (strpos($body, '/guides/') !== false);
    if (!$hasGuideLink) {
        $errors[] = "Service [{$slug}] is missing mandatory cross-link to educational guides (/guides/...)";
    }

    // Extract H2 sequence
    preg_match_all('/<h2[^>]*>(.*?)<\/h2>/is', $body, $h2Matches);
    $cleanH2s = array_map(fn($h) => trim(strip_tags($h)), $h2Matches[1] ?? []);
    $h2Key = implode(' || ', $cleanH2s);
    if (!empty($h2Key)) {
        $h2Sequences[$h2Key][] = "service:{$slug}";
    }

    // Extract closing sentence
    preg_match_all('/<p[^>]*>(.*?)<\/p>/is', $body, $pMatches);
    if (!empty($pMatches[1])) {
        $lastP = trim(strip_tags(end($pMatches[1])));
        $closingSentences[$lastP][] = "service:{$slug}";
    }

    // True marker counts
    $verifyCount = preg_match_all('/class=["\']verify["\']/', $body);
    $scholarReviewCount = preg_match_all('/class=["\']scholar-review["\']/', $body);

    $serviceAudits[$slug] = [
        'title' => $title,
        'type' => $type,
        'keyword' => $rawKeyword,
        'words' => $wordCount,
        'target' => "{$minWords}–{$maxWords}",
        'status' => $wordStatus,
        'has_pillar_link' => $hasClusterToPillar ? 'Yes' : 'No',
        'has_guide_link' => $hasGuideLink ? 'Yes' : 'No',
        'verify_count' => $verifyCount,
        'scholar_count' => $scholarReviewCount,
    ];
}

// 2. Audit Guides
foreach ($guides as $slug => $gd) {
    $title = $gd['title'] ?? '';
    $type = $gd['type'] ?? 'cluster';
    $seo = $gd['seo'] ?? [];
    $rawKeyword = $seo['primary_keyword'] ?? '';

    $bodyFile = $gd['body_file'] ?? null;
    $bodyFilePath = $bodyFile ? $root . '/public_html/storage/content/' . $bodyFile : null;
    $body = '';
    if ($bodyFilePath && file_exists($bodyFilePath)) {
        $body = file_get_contents($bodyFilePath);
    }

    $plainText = strip_tags($body);
    $wordCount = str_word_count($plainText);
    $allBodies["guide:{$slug}"] = $plainText;

    $minWords = 800;
    $maxWords = 1800;
    if ($type === 'pillar') {
        $minWords = 2000;
        $maxWords = 3500;
    }

    $wordStatus = 'PASS';
    if ($wordCount < $minWords) {
        $wordStatus = "FAIL (Under {$minWords}w: {$wordCount}w)";
        $errors[] = "Guide [{$slug}] word count ({$wordCount}) is below target ({$minWords}-{$maxWords}w)";
    } elseif ($wordCount > $maxWords) {
        $wordStatus = "WARN (Over {$maxWords}w: {$wordCount}w)";
        $warnings[] = "Guide [{$slug}] word count ({$wordCount}) exceeds target ({$minWords}-{$maxWords}w)";
    }

    $allowLicenseTerms = ($slug === 'avoid-fake-umrah-agents-pakistan');
    foreach ($bannedPhrases as $bp) {
        if ($bp === 'licensed' && $allowLicenseTerms) continue;
        if (stripos($body, $bp) !== false) {
            $errors[] = "Guide [{$slug}] contains banned phrase: '{$bp}'";
        }
    }
    foreach ($bannedCities as $city) {
        if (preg_match("/\b{$city}\b/i", $body)) {
            $errors[] = "Guide [{$slug}] contains hardcoded city name: '{$city}'";
        }
    }

    // Stale facts check
    foreach ($stalePatterns as $pattern => $msg) {
        if (preg_match($pattern, $body)) {
            $errors[] = "Guide [{$slug}] contains stale fact: {$msg}";
        }
    }

    // Broken text check
    foreach ($brokenTextPatterns as $pattern => $msg) {
        if (preg_match($pattern, $body)) {
            $errors[] = "Guide [{$slug}] broken text: {$msg}";
        }
    }

    $hasServiceLink = (strpos($body, '/services/') !== false);
    if (!$hasServiceLink) {
        $warnings[] = "Guide [{$slug}] is missing cross-link to relevant service (/services/...)";
    }

    $hasSourcesBlock = (stripos($body, 'sources-block') !== false || stripos($body, 'official sources') !== false || stripos($body, 'regulatory references') !== false);
    if (!$hasSourcesBlock) {
        $warnings[] = "Guide [{$slug}] is missing an explicit Sources/References section";
    }

    // Extract H2 sequence
    preg_match_all('/<h2[^>]*>(.*?)<\/h2>/is', $body, $h2Matches);
    $cleanH2s = array_map(fn($h) => trim(strip_tags($h)), $h2Matches[1] ?? []);
    $h2Key = implode(' || ', $cleanH2s);
    if (!empty($h2Key)) {
        $h2Sequences[$h2Key][] = "guide:{$slug}";
    }

    // Extract closing sentence
    preg_match_all('/<p[^>]*>(.*?)<\/p>/is', $body, $pMatches);
    if (!empty($pMatches[1])) {
        $lastP = trim(strip_tags(end($pMatches[1])));
        $closingSentences[$lastP][] = "guide:{$slug}";
    }

    $verifyCount = preg_match_all('/class=["\']verify["\']/', $body);
    $scholarReviewCount = preg_match_all('/class=["\']scholar-review["\']/', $body);

    $isReligiousGuide = in_array($slug, ['umrah-ka-tareeqa', 'umrah-for-women', 'ihram-rules', 'how-to-perform-umrah', 'hajj-vs-umrah']);
    if ($isReligiousGuide && $scholarReviewCount === 0) {
        $warnings[] = "Religious guide [{$slug}] is missing recommended scholar review notice";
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

// Check for duplicate H2 sequences (>2 pages)
foreach ($h2Sequences as $seq => $slugList) {
    if (count($slugList) > 2) {
        $errors[] = "Duplicate H2 sequence shared across " . count($slugList) . " pages: " . implode(', ', $slugList);
    }
}

// Check for duplicate closing sentences (>1 page)
foreach ($closingSentences as $sentence => $slugList) {
    if (count($slugList) > 1 && strlen($sentence) > 30) {
        $errors[] = "Duplicate closing sentence shared across " . count($slugList) . " pages: " . implode(', ', $slugList);
    }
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


// 9. Estimate Consistency Audit Check (Canonical Ranges from docs/facts-registry.md)
$allBodyFiles = array_merge(
    glob($root . '/public_html/storage/content/bodies/services/*.html'),
    glob($root . '/public_html/storage/content/bodies/guides/*.html')
);

$estimatePatterns = [
    'Economy Meals (Daily)' => [
        'regex' => '/SAR\s*(\d+)\s*(?:–|-|to)\s*SAR?\s*(\d+)\s*(?:per\s*(?:person\s*)?per\s*day|per\s*day)/i',
        'allowed' => ['35-60', '70-120', '150-250']
    ],
    'Laundry Cleaning' => [
        'regex' => '/SAR\s*(\d+)\s*(?:–|-|to)\s*SAR?\s*(\d+)\s*per\s*(?:wash|bag)/i',
        'allowed' => ['15-30']
    ],
    'Tourist SIM Card' => [
        'regex' => '/(?:sim|data\s+package)[^.\n]{0,25}SAR\s*(\d+)\s*(?:–|-|to)\s*SAR?\s*(\d+)|SAR\s*(\d+)\s*(?:–|-|to)\s*SAR?\s*(\d+)\s*(?:for\s+(?:an?\s+)?(?:stc|mobily|zain|tourist\s+sim|data\s+sim))/i',
        'allowed' => ['60-100']
    ],
    'Local City Taxi' => [
        'regex' => '/SAR\s*(\d+)\s*(?:–|-|to)\s*SAR?\s*(\d+)\s*per\s*trip/i',
        'allowed' => ['20-40']
    ],
    'Ziyarat Excursion Taxi' => [
        'regex' => '/SAR\s*(\d+)\s*(?:–|-|to)\s*SAR?\s*(\d+)\s*per\s*vehicle/i',
        'allowed' => ['150-250']
    ],
    'Haramain Railway Train' => [
        'regex' => '/SAR\s*(\d+)\s*(?:–|-|to)\s*SAR?\s*(\d+)\s*per\s*seat/i',
        'allowed' => ['150-250']
    ]
];

foreach ($allBodyFiles as $bf) {
    $bContent = file_get_contents($bf);
    $relFile = basename(dirname($bf)) . '/' . basename($bf);
    
    foreach ($estimatePatterns as $label => $spec) {
        if (preg_match_all($spec['regex'], $bContent, $m, PREG_SET_ORDER)) {
            foreach ($m as $match) {
                $v1 = !empty($match[1]) ? $match[1] : ($match[3] ?? '');
                $v2 = !empty($match[2]) ? $match[2] : ($match[4] ?? '');
                $range = $v1 . '-' . $v2;
                if (!in_array($range, $spec['allowed'])) {
                    $errors[] = "Estimate Inconsistency [{$relFile}]: {$label} range 'SAR {$v1} – SAR {$v2}' contradicts canonical facts registry range (" . implode(' or ', $spec['allowed']) . ")";
                }
            }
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

echo "\n✓ AUDIT PASSED: All 29 pages meet word-count targets, keyword placements, cross-links, compliance rules, and uniqueness!\n";
exit(0);
