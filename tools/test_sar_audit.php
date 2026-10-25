<?php
require_once __DIR__ . '/tool-bootstrap.php';
$root = dirname(__DIR__);
$allowlistFile = $root . '/tools/estimates-allowlist.json';
$allowlist = json_decode(file_get_contents($allowlistFile), true);

$canonicalMap = [
    // Pattern => Registry row description
    '/^(?:between\s+)?SAR\s*35\s*(?:–|-|to|and)\s*(?:SAR\s*)?60$/i' => 'Economy Meals: SAR 35–60/day/person (Registry §2)',
    '/^(?:between\s+)?SAR\s*70\s*(?:–|-|to|and)\s*(?:SAR\s*)?120$/i' => 'Standard Meals: SAR 70–120/day/person (Registry §2)',
    '/^(?:between\s+)?SAR\s*150\s*(?:–|-|to|and)\s*(?:SAR\s*)?250$/i' => 'Haramain Train / Ziyarat Taxi / Dining: SAR 150–250 (Registry §2)',
    '/^(?:between\s+)?SAR\s*15\s*(?:–|-|to|and)\s*(?:SAR\s*)?30$/i' => 'Laundry Single: SAR 15–30/bag (Registry §2)',
    '/^(?:between\s+)?SAR\s*200\s*(?:–|-|to|and)\s*(?:SAR\s*)?350$/i' => 'Laundry Itinerary: SAR 200–350 (Registry §2)',
    '/^(?:between\s+)?SAR\s*60\s*(?:–|-|to|and)\s*(?:SAR\s*)?100$/i' => 'Tourist SIM Card: SAR 60–100 (Registry §2)',
    '/^(?:between\s+)?SAR\s*20\s*(?:–|-|to|and)\s*(?:SAR\s*)?40$/i' => 'Short Local Taxi: SAR 20–40/trip (Registry §2)',
    '/^(?:between\s+)?SAR\s*150\s*(?:–|-|to|and)\s*(?:SAR\s*)?300$/i' => 'Occasional Taxi Budget: SAR 150–300 total (Registry §2)',
    '/^(?:between\s+)?SAR\s*2,?000\s*(?:–|-|to|and)\s*(?:SAR\s*)?3,?000$/i' => 'Recommended Pocket Money: SAR 2,000–3,000 (Registry §2)',
];

$allBodyFiles = array_merge(
    glob($root . '/public_html/storage/content/bodies/services/*.html'),
    glob($root . '/public_html/storage/content/bodies/guides/*.html')
);

$rangePattern = '/\b(?:between\s+)?(?:SAR|SR)\s*[0-9,]+(?:\s*(?:–|-|to|and)\s*(?:SAR\s*|SR\s*)?[0-9,]+)?\b/i';

$auditRows = [];
$unmatched = [];

foreach ($allBodyFiles as $file) {
    $relFile = basename(dirname($file)) . '/' . basename($file);
    $content = file_get_contents($file);
    // strip HTML tags
    $clean = strip_tags($content);
    
    if (preg_match_all($rangePattern, $clean, $matches)) {
        foreach ($matches[0] as $raw) {
            $amt = trim(preg_replace('/\s+/', ' ', $raw));
            $matchedSource = null;
            
            // Check canonical registry
            foreach ($canonicalMap as $pattern => $label) {
                if (preg_match($pattern, $amt)) {
                    $matchedSource = $label;
                    break;
                }
            }
            
            // Check allowlist
            if (!$matchedSource) {
                // Normalize for allowlist key lookup
                $normAmt = preg_replace('/^between\s+/i', '', $amt);
                if (isset($allowlist[$normAmt])) {
                    $matchedSource = 'Allowlist: ' . $allowlist[$normAmt];
                } elseif (isset($allowlist[$amt])) {
                    $matchedSource = 'Allowlist: ' . $allowlist[$amt];
                }
            }
            
            if ($matchedSource) {
                $auditRows[] = [
                    'page' => $relFile,
                    'amount' => $amt,
                    'matched' => $matchedSource,
                    'status' => 'MATCHED'
                ];
            } else {
                $auditRows[] = [
                    'page' => $relFile,
                    'amount' => $amt,
                    'matched' => 'UNMATCHED',
                    'status' => 'UNMATCHED'
                ];
                $unmatched[] = "{$relFile} -> {$amt}";
            }
        }
    }
}

echo "=== SAR / SR AUDIT TABLE ===\n";
printf("%-40s | %-30s | %s\n", "Page", "Amount", "Matched Row / Allowlist");
echo str_repeat("-", 110) . "\n";
foreach ($auditRows as $r) {
    printf("%-40s | %-30s | %s\n", $r['page'], $r['amount'], $r['matched']);
}
echo str_repeat("-", 110) . "\n";
echo "Total mentions: " . count($auditRows) . " | Unmatched: " . count($unmatched) . "\n";

if (!empty($unmatched)) {
    echo "\nFATAL: Unmatched amounts found:\n";
    foreach ($unmatched as $u) echo "  - {$u}\n";
    exit(1);
} else {
    echo "SUCCESS: All amounts matched canonical registry or allowlist!\n";
    exit(0);
}
