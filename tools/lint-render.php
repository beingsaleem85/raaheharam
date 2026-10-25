<?php
require_once __DIR__ . '/tool-bootstrap.php';
/**
 * Marvelous Travel Services — Rendered Public Body & Content Store Linter (Strict)
 * 
 * Renders each of the 29 HTML bodies exactly as the public page does (stripping verify spans)
 * and lints against:
 * 1. Dangling colons before punctuation: `:\s*[.,;)]`
 * 2. Empty parentheses: `\(\s*\)`
 * 3. Stray space before punctuation: `\s+[.,;:)]` (excluding inside tags)
 * 4. Space after open parenthesis: `[(]\s`
 * 5. Double spaces inside sentence text (outside tags)
 * 6. Paragraph ending with colon not followed by ul/ol/table/blockquote/dl/details
 * 7. Two [VERIFY] tags less than 40 chars apart in the raw source
 * 8. Backslash before an apostrophe or quote (`\'` or `\"`)
 * 9. Verify tag placed after punctuation (`.[VERIFY]`)
 * 10. Doubled punctuation (`..`, `,,`, `;;`, `::`)
 * 11. Unbalanced parentheses per paragraph
 * 12. Lowercase letter starting a sentence after `. ` or `). `
 * 13. Strict linting across all text fields in site-content.json
 */

$root = dirname(__DIR__);
require_once $root . '/public_html/includes/bootstrap.php';

$bodyDirs = [
    'services' => $root . '/public_html/storage/content/bodies/services',
    'guides' => $root . '/public_html/storage/content/bodies/guides',
];

$errors = [];
$totalFiles = 0;

$abbrevs = ['e.g.', 'i.e.', 'vs.', 'approx.', 'etc.', 'a.m.', 'p.m.', 'min.', 'no.', 'al.', 'dept.', 'st.', 'vol.'];

foreach ($bodyDirs as $type => $dir) {
    if (!is_dir($dir)) continue;
    $files = glob($dir . '/*.html');
    foreach ($files as $filePath) {
        $totalFiles++;
        $relName = $type . '/' . basename($filePath);
        $rawHtml = file_get_contents($filePath);

        // 1. Check for backslash before apostrophe or quote
        if (preg_match('/\\\\[\'"]/', $rawHtml, $m)) {
            $errors[] = "[{$relName}] Found literal backslash before quote/apostrophe: '{$m[0]}'";
        }

        // 2. Check for verify span placed after a period or punctuation
        if (preg_match('/[.,;]\s*<span class=["\']verify["\']/', $rawHtml, $m)) {
            $errors[] = "[{$relName}] Verify tag placed after punctuation: '{$m[0]}'";
        }

        // 3. Check raw source for two [VERIFY] spans less than 40 characters apart
        if (preg_match_all('/<span class=["\']verify["\'][^>]*>\[VERIFY\]<\/span>/', $rawHtml, $matches, PREG_OFFSET_CAPTURE)) {
            $lastEnd = -100;
            foreach ($matches[0] as $m) {
                $offset = $m[1];
                $len = strlen($m[0]);
                if ($lastEnd > 0 && ($offset - $lastEnd) < 40) {
                    $errors[] = "[{$relName}] Two [VERIFY] spans less than 40 characters apart in raw source (distance: " . ($offset - $lastEnd) . " chars)";
                }
                $lastEnd = $offset + $len;
            }
        }

        // 4. Render as public page (verify spans stripped)
        $renderedHtml = ContentRepository::prepareHtmlForRender($rawHtml, true);

        // Check for known garbles
        if (stripos($renderedHtml, 'the high speeds') !== false) {
            $errors[] = "[{$relName}] Found known garble: 'the high speeds'";
        }
        if (stripos($renderedHtml, 'to completely') !== false) {
            $errors[] = "[{$relName}] Found known garble: 'to completely'";
        }

        // Check paragraph ending with colon not followed by ul/ol/table/blockquote/dl/details
        if (preg_match_all('/<p[^>]*>(?:(?!<\/p>).)*:\s*<\/p>(?!\s*<(?:ul|ol|table|blockquote|dl|details))/is', $renderedHtml, $pMatches)) {
            foreach ($pMatches[0] as $pm) {
                $snippet = trim(strip_tags($pm));
                $errors[] = "[{$relName}] Paragraph ends with colon but is not followed by list/table/quote: '{$snippet}'";
            }
        }

        // Check unbalanced parentheses per paragraph
        if (preg_match_all('/<(?:p|li|td)[^>]*>(.*?)<\/(?:p|li|td)>/is', $renderedHtml, $blockMatches)) {
            foreach ($blockMatches[1] as $b) {
                $bText = strip_tags($b);
                $openP = substr_count($bText, '(');
                $closeP = substr_count($bText, ')');
                if ($openP !== $closeP) {
                    $snippet = substr($bText, 0, 60);
                    $errors[] = "[{$relName}] Unbalanced parentheses ({$openP} '(' vs {$closeP} ')'): '{$snippet}...'";
                }
            }
        }

        // Clean out HTML tags for text analysis
        // Replace block tags with newline to preserve sentence boundaries
        $textWithBreaks = preg_replace('/<(?:p|div|h[1-6]|li|tr|th|td|blockquote|details|summary)[^>]*>/i', "\n", $renderedHtml);
        $cleanText = strip_tags($textWithBreaks);

        // Check: colon followed immediately by punctuation: `:\s*[.,;)]`
        if (preg_match('/:\s*[.,;)]/', $cleanText, $m)) {
            $errors[] = "[{$relName}] Dangling colon before punctuation: '{$m[0]}'";
        }

        // Check: empty parentheses: `\(\s*\)`
        if (preg_match('/\(\s*\)/', $cleanText)) {
            $errors[] = "[{$relName}] Empty parentheses '()'";
        }

        // Check: space after open paren: `[(]\s`
        if (preg_match('/[(]\s+[^\s]/', $cleanText, $m)) {
            $errors[] = "[{$relName}] Stray space after open parenthesis: '{$m[0]}'";
        }

        // Check doubled punctuation: `..`, `,,`, `;;`, `::` (excluding valid ellipsis `...`)
        if (preg_match('/([,;:!?])\s*\1|(?<!\.)\.\.(?!\.)/', $cleanText, $m)) {
            $errors[] = "[{$relName}] Doubled punctuation detected: '{$m[0]}'";
        }

        // Check line by line for spacing, lowercase after period, and repeated words
        $lines = explode("\n", $cleanText);
        foreach ($lines as $lineNum => $line) {
            $trimmed = trim($line);
            if (empty($trimmed)) continue;

            // Space before closing punctuation: `\s+[.,;:)]`
            if (preg_match('/\b\s+([.,;:)]|\.(?!\.))/', $line, $m)) {
                $errors[] = "[{$relName}:L{$lineNum}] Stray space before punctuation: '" . trim($m[0]) . "'";
            }

            // Double spaces inside sentence text
            if (preg_match('/[^\s]\s{2,}[^\s]/', $line, $m)) {
                $errors[] = "[{$relName}:L{$lineNum}] Double space detected: '" . trim($m[0]) . "'";
            }

            // Word repeated consecutively
            $lineClean = preg_replace('/Day-by-Day/i', 'Day', $line);
            if (preg_match('/\b([a-zA-Z]{3,})\s+\1\b/i', $lineClean, $m)) {
                $errors[] = "[{$relName}:L{$lineNum}] Word repeated consecutively: '" . trim($m[0]) . "'";
            }

            // Check lowercase starting sentence after `. ` or `). `
            // Mask allowed abbreviations first
            $maskedLine = $line;
            foreach ($abbrevs as $abbr) {
                $maskedLine = preg_replace('/' . preg_quote($abbr, '/') . '/i', 'ABBR', $maskedLine);
            }
            // Mask domain names like visa.mofa.gov.sa
            $maskedLine = preg_replace('/[a-zA-Z0-9_-]+\.[a-zA-Z0-9_.-]+/', 'DOMAIN', $maskedLine);

            if (preg_match('/(?:(?<=[a-zA-Z0-9]\.)|(?<=\)\.))\s+([a-z])/', $maskedLine, $m)) {
                $errors[] = "[{$relName}:L{$lineNum}] Lowercase letter starting sentence after period: '...{$m[0]}...'";
            }
        }
    }
}

// 5. Audit site-content.json text fields
$scFile = $root . '/public_html/storage/content/site-content.json';
if (file_exists($scFile)) {
    $scRaw = file_get_contents($scFile);
    if (preg_match('/\\\\[\'"]/', $scRaw, $m)) {
        $errors[] = "[site-content.json] Found literal backslash before quote/apostrophe: '{$m[0]}'";
    }

    $scData = json_decode($scRaw, true);
    function auditStringsRecursively($val, $path, &$errors, $abbrevs) {
        if (is_array($val)) {
            foreach ($val as $k => $v) {
                auditStringsRecursively($v, $path ? "{$path}.{$k}" : $k, $errors, $abbrevs);
            }
        } elseif (is_string($val)) {
            // Check for backslash quotes
            if (preg_match('/\\\\[\'"]/', $val, $m)) {
                $errors[] = "[site-content.json:{$path}] Backslash before quote: '{$m[0]}'";
            }
            // Check lowercase after period (for English text sentences)
            $masked = $val;
            foreach ($abbrevs as $abbr) {
                $masked = preg_replace('/' . preg_quote($abbr, '/') . '/i', 'ABBR', $masked);
            }
            $masked = preg_replace('/[a-zA-Z0-9_-]+\.[a-zA-Z0-9_.-]+/', 'DOMAIN', $masked);
            if (preg_match('/(?:(?<=[a-zA-Z0-9]\.)|(?<=\)\.))\s+([a-z])/', $masked, $m)) {
                // If it's a known URL or file path, skip
                if (!preg_match('/\.(jpg|png|svg|webp|php|html|json)/i', $val)) {
                    $errors[] = "[site-content.json:{$path}] Lowercase starting sentence after period: '...{$m[0]}...'";
                }
            }
        }
    }
    auditStringsRecursively($scData, '', $errors, $abbrevs);
}

echo "======================================================================\n";
echo "  Rendered Public HTML & Content Store Linter (Strict)\n";
echo "======================================================================\n";
echo "Scanned {$totalFiles} content files and site-content.json.\n\n";

if (!empty($errors)) {
    echo "FAILED with " . count($errors) . " render errors:\n";
    foreach ($errors as $e) {
        echo "  - ❌ {$e}\n";
    }
    exit(1);
}

echo "✓ PASSED: Zero render garbles, punctuation errors, backslashes, or formatting anomalies across all 29 public bodies and content store.\n";
exit(0);
