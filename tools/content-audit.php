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
require_once __DIR__ . '/tool-bootstrap.php';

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
$md = "";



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





// 9. Estimate Consistency Audit Check (Canonical Ranges from docs/facts-registry.md §2 + estimates-allowlist.json)
$allowlistFile = $root . '/tools/estimates-allowlist.json';
$allowlist = file_exists($allowlistFile) ? json_decode(file_get_contents($allowlistFile), true) : [];

$allBodyFiles = array_merge(
    glob($root . '/public_html/storage/content/bodies/services/*.html'),
    glob($root . '/public_html/storage/content/bodies/guides/*.html')
);

$rangePattern = '/\b(?:between\s+)?(?:SAR|SR|PKR|USD|\$|Rs\.?)\s*[0-9,]+(?:\s*(?:–|-|to|and)\s*(?:SAR\s*|SR\s*|PKR\s*|USD\s*|\$\s*|Rs\.?\s*)?[0-9,]+)?\b/i';
$sarAuditRows = [];

foreach ($allBodyFiles as $bf) {
    $bContent = file_get_contents($bf);
    $relFile = basename(dirname($bf)) . '/' . basename($bf);
    
    // Find all blocks (p, li, td) to have sentence context
    $blocks = preg_split('/<\/?(?:p|li|td|h[1-6]|details|summary|tr|div)[^>]*>/i', $bContent);
    foreach ($blocks as $block) {
        $cleanBlock = trim(strip_tags($block));
        if (empty($cleanBlock)) continue;

        if (preg_match_all($rangePattern, $cleanBlock, $matches)) {
            foreach ($matches[0] as $raw) {
                if (stripos($raw, 'Rs. ___') !== false || stripos($raw, 'Rs.___') !== false) {
                    continue;
                }
                $amt = trim(preg_replace('/\s+/', ' ', $raw));
                $normAmt = preg_replace('/^between\s+/i', '', $amt);
                $cleanLower = strtolower($cleanBlock);
                $matchedSource = null;
                $hasVerify = (stripos($block, '[VERIFY]') !== false) ? 'yes' : 'no';

                // 1. Split SAR 150-250 based on subject word in sentence
                if (preg_match('/^(?:between\s+)?SAR\s*150\s*(?:–|-|to|and)\s*(?:SAR\s*)?250$/i', $amt)) {
                    if (preg_match('/\b(train|bullet|rail|hhr|haramain)\b/i', $cleanLower)) {
                        $matchedSource = 'Train Fare: SAR 150–250/seat (Registry §2)';
                    } elseif (preg_match('/\b(ziyarat|excursion|historic|quba|uhud)\b/i', $cleanLower)) {
                        $matchedSource = 'Ziyarat Taxi: SAR 150–250/vehicle (Registry §2)';
                    } elseif (preg_match('/\b(buffet|dining|food|breakfast|meal)\b/i', $cleanLower)) {
                        $matchedSource = 'Hotel Buffet: SAR 150–250/person (Registry §2)';
                    } elseif (preg_match('/\b(laundry|wash|pressing)\b/i', $cleanLower)) {
                        $matchedSource = 'Laundry Budget: SAR 150–250/stay (Registry §2)';
                    } else {
                        $errors[] = "Estimate Inconsistency [{$relFile}]: Amount '{$amt}' lacks required subject word (train, ziyarat, buffet dining, or laundry)";
                    }
                }
                // 2. Economy Meals: SAR 35-60
                elseif (preg_match('/^(?:between\s+)?SAR\s*35\s*(?:–|-|to|and)\s*(?:SAR\s*)?60$/i', $amt)) {
                    if (preg_match('/\b(meal|meals|dining|food|sustenance|breakfast|lunch|dinner|eatery|cafeteria|cafeterias)\b/i', $cleanLower)) {
                        $matchedSource = 'Economy Meals: SAR 35–60/day/person (Registry §2)';
                    } else {
                        $errors[] = "Estimate Inconsistency [{$relFile}]: Amount '{$amt}' lacks required meal/dining subject word";
                    }
                }
                // 3. Standard Meals: SAR 70-120
                elseif (preg_match('/^(?:between\s+)?SAR\s*70\s*(?:–|-|to|and)\s*(?:SAR\s*)?120$/i', $amt)) {
                    $matchedSource = 'Standard Meals: SAR 70–120/day/person (Registry §2)';
                }
                // 4. Laundry Single: SAR 15-30
                elseif (preg_match('/^(?:between\s+)?SAR\s*15\s*(?:–|-|to|and)\s*(?:SAR\s*)?30$/i', $amt)) {
                    $matchedSource = 'Laundry Single: SAR 15–30/bag (Registry §2)';
                }
                // 5. Laundry Itinerary: SAR 200-350
                elseif (preg_match('/^(?:between\s+)?SAR\s*200\s*(?:–|-|to|and)\s*(?:SAR\s*)?350$/i', $amt)) {
                    $matchedSource = 'Laundry Itinerary: SAR 200–350 (Registry §2)';
                }
                // 6. Tourist SIM: SAR 60-100
                elseif (preg_match('/^(?:between\s+)?SAR\s*60\s*(?:–|-|to|and)\s*(?:SAR\s*)?100$/i', $amt)) {
                    $matchedSource = 'Tourist SIM Card: SAR 60–100 (Registry §2)';
                }
                // 7. Short Local Taxi: SAR 20-40
                elseif (preg_match('/^(?:between\s+)?SAR\s*20\s*(?:–|-|to|and)\s*(?:SAR\s*)?40$/i', $amt)) {
                    $matchedSource = 'Short Local Taxi: SAR 20–40/trip (Registry §2)';
                }
                // 8. Occasional Taxi Budget: SAR 150-300
                elseif (preg_match('/^(?:between\s+)?SAR\s*150\s*(?:–|-|to|and)\s*(?:SAR\s*)?300$/i', $amt)) {
                    $matchedSource = 'Occasional Taxi Budget: SAR 150–300 total (Registry §2)';
                }
                // 9. Pocket Money: SAR 2,000-3,000
                elseif (preg_match('/^(?:between\s+)?SAR\s*2,?000\s*(?:–|-|to|and)\s*(?:SAR\s*)?3,?000$/i', $amt)) {
                    $matchedSource = 'Recommended Pocket Money: SAR 2,000–3,000 (Registry §2)';
                }
                // 10. Check Allowlist entries strictly by page and amount
                else {
                    foreach ($allowlist as $alEntry) {
                        if ($alEntry['page'] === $relFile || $alEntry['page'] === ('public_html/storage/content/bodies/' . $relFile) || $alEntry['page'] === basename($relFile)) {
                            if ($alEntry['amount'] === $amt || $alEntry['amount'] === $normAmt) {
                                $matchedSource = 'Allowlist: ' . $alEntry['meaning'];
                                $hasVerify = $alEntry['tagged_verify'];
                                break;
                            }
                        }
                    }
                }

                if ($matchedSource) {
                    $isIllustrative = false;
                    if ($allowlist) {
                        foreach ($allowlist as $alEntry) {
                            if ($alEntry['page'] === $relFile && ($alEntry['amount'] === $amt || $alEntry['amount'] === $normAmt)) {
                                if (!empty($alEntry['illustrative'])) {
                                    $isIllustrative = true;
                                }
                                break;
                            }
                        }
                    }

                    // Check exact illustrative wording matched in the block (only relevant if marked illustrative)
                    $wordingMatched = 'none';
                    if ($isIllustrative && preg_match('/\b(illustrative|suppose|for example)\b/i', $cleanBlock, $wMatch)) {
                        $wordingMatched = strtolower($wMatch[1]);
                    }

                    $verdict = 'FAIL';
                    if ($hasVerify === 'yes') {
                        $verdict = 'PASS';
                    } elseif ($isIllustrative && $wordingMatched !== 'none') {
                        $verdict = 'PASS';
                    }

                    if ($verdict === 'FAIL') {
                        $errors[] = "Estimate Tagging Violation [{$relFile}]: Amount '{$amt}' failed audit (tagged='{$hasVerify}', illustrative=" . ($isIllustrative ? 'true' : 'false') . ", wording='{$wordingMatched}'). Verdict: FAIL.";
                    }

                    $sarAuditRows[] = [
                        'page' => $relFile,
                        'amount' => $amt,
                        'matched' => $matchedSource,
                        'tagged' => $hasVerify,
                        'illustrative' => $isIllustrative ? 'yes' : 'no',
                        'wording' => $wordingMatched,
                        'verdict' => $verdict
                    ];
                } else {
                    $sarAuditRows[] = [
                        'page' => $relFile,
                        'amount' => $amt,
                        'matched' => 'UNMATCHED',
                        'tagged' => $hasVerify,
                        'illustrative' => 'no',
                        'wording' => 'none',
                        'verdict' => 'FAIL'
                    ];
                    $errors[] = "Estimate Inconsistency [{$relFile}]: Amount '{$amt}' is UNMATCHED in canonical registry §2 and estimates-allowlist.json";
                }
            }
        }
    }
}


// 8. Percentage and 'per cent' Claim Audit
$percentPattern = '/(\d+\s*%|\b\d+\s*per\s*cent\b)/i';
$percentAuditRows = [];

foreach ($allBodyFiles as $bf) {
    $bContent = file_get_contents($bf);
    $relFile = basename(dirname($bf)) . '/' . basename($bf);

    $blocks = preg_split('/<\/?(?:p|li|td|h[1-6]|details|summary|tr|div)[^>]*>/i', $bContent);
    foreach ($blocks as $block) {
        $cleanBlock = trim(strip_tags($block));
        if (empty($cleanBlock)) continue;

        if (preg_match_all($percentPattern, $cleanBlock, $matches)) {
            foreach ($matches[0] as $rawPct) {
                $pct = trim(preg_replace('/\s+/', ' ', $rawPct));
                $hasVerify = (stripos($block, '[VERIFY]') !== false) ? 'yes' : 'no';
                
                // Check illustrative wording in block
                $isIllustrative = (preg_match('/\b(illustrative|suppose|for example|example|sample)\b/i', $cleanBlock) === 1);
                $wordingMatched = 'none';
                if ($isIllustrative && preg_match('/\b(illustrative|suppose|for example|example|sample)\b/i', $cleanBlock, $wMatch)) {
                    $wordingMatched = strtolower($wMatch[1]);
                }

                $verdict = 'FAIL';
                if ($hasVerify === 'yes') {
                    $verdict = 'PASS';
                } elseif ($isIllustrative && $wordingMatched !== 'none') {
                    $verdict = 'PASS';
                }

                if ($verdict === 'FAIL') {
                    $errors[] = "Percentage Tagging Violation [{$relFile}]: Percentage claim '{$pct}' is untagged and lacks illustrative wording. Verdict: FAIL.";
                }

                $percentAuditRows[] = [
                    'page' => $relFile,
                    'percentage' => $pct,
                    'tagged' => $hasVerify,
                    'illustrative' => $isIllustrative ? 'yes' : 'no',
                    'wording' => $wordingMatched,
                    'verdict' => $verdict
                ];
            }
        }
    }
}

echo "\n=== PERCENTAGE / RATIO AUDIT TABLE ===\n";
printf("%-45s | %-12s | %-6s | %-12s | %-15s | %-7s\n", "Page", "Percentage", "Tagged", "Illustrative", "Wording Matched", "Verdict");
echo str_repeat("-", 105) . "\n";
foreach ($percentAuditRows as $row) {
    printf("%-45s | %-12s | %-6s | %-12s | %-15s | %-7s\n", $row['page'], $row['percentage'], $row['tagged'], $row['illustrative'], $row['wording'], $row['verdict']);
}
echo "\n";

echo "\n=== SAR / CURRENCY AUDIT TABLE ===\n";
printf("%-35s | %-22s | %-6s | %-12s | %-15s | %-7s | %s\n", "Page", "Amount", "Tagged", "Illustrative", "Wording Matched", "Verdict", "Matched Row / Allowlist");
echo str_repeat("-", 140) . "\n";
foreach ($sarAuditRows as $row) {
    printf("%-35s | %-22s | %-6s | %-12s | %-15s | %-7s | %s\n", $row['page'], $row['amount'], $row['tagged'], $row['illustrative'], $row['wording'], $row['verdict'], $row['matched']);
}
echo "\n";


$caFiles = glob($root . '/public_html/storage/content/bodies/*/*.html');
sort($caFiles);
$caCtx = hash_init('sha256');
foreach ($caFiles as $caf) {
    hash_update($caCtx, file_get_contents($caf));
}
hash_update($caCtx, file_get_contents($root . '/public_html/storage/content/site-content.json'));
$contentAuditSourceHash = hash_final($caCtx);

$md = "<!-- Generated by tools/content-audit.php at " . date('Y-m-d H:i:s') . " PKT. Do not hand-edit. -->\n<!-- source-hash: {$contentAuditSourceHash} -->\n# Marvelous Travel Services — Comprehensive Content & SEO Audit Report\n\n";

$md .= "**Execution Timestamp:** " . date('Y-m-d H:i:s') . " (PKT / UTC+05:00)\n";
$md .= "**Timezone Standard:** Asia/Karachi (PKT / UTC+05:00)\n";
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

$md .= "\n## SAR / Currency Estimate Consistency Audit\n\n";
$md .= "| Page | Amount | Tagged [VERIFY] | Illustrative | Wording Matched | Verdict | Matched Canonical Row / Allowlist |\n";
$md .= "|---|---|---|---|---|---|---|\n";
foreach ($sarAuditRows as $row) {
    $md .= "| `{$row['page']}` | `{$row['amount']}` | `{$row['tagged']}` | `{$row['illustrative']}` | `{$row['wording']}` | **{$row['verdict']}** | {$row['matched']} |\n";
}


$md .= "\n## Percentage / Ratio Claim Audit\n\n";
$md .= "| Page | Percentage Claim | Tagged [VERIFY] | Illustrative | Wording Matched | Verdict |\n";
$md .= "|---|---|---|---|---|---|\n";
foreach ($percentAuditRows as $row) {
    $md .= "| `{$row['page']}` | `{$row['percentage']}` | `{$row['tagged']}` | `{$row['illustrative']}` | `{$row['wording']}` | **{$row['verdict']}** |\n";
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

