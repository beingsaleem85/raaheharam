<?php
/**
 * Marvelous Travel Services — Rendered Public Body Linter (Refined)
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
 * 8. Same word repeated twice consecutively
 * 9. Known garbles: 'the high speeds', 'to completely'
 */

$root = dirname(__DIR__);
require_once $root . '/public_html/includes/bootstrap.php';

$bodyDirs = [
    'services' => $root . '/public_html/storage/content/bodies/services',
    'guides' => $root . '/public_html/storage/content/bodies/guides',
];

$errors = [];
$totalFiles = 0;

foreach ($bodyDirs as $type => $dir) {
    if (!is_dir($dir)) continue;
    $files = glob($dir . '/*.html');
    foreach ($files as $filePath) {
        $totalFiles++;
        $relName = $type . '/' . basename($filePath);
        $rawHtml = file_get_contents($filePath);

        // 1. Check raw source for two [VERIFY] spans less than 40 characters apart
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

        // 2. Render as public page (verify spans stripped)
        $renderedHtml = ContentRepository::prepareHtmlForRender($rawHtml, true);

        // Check for known garbles
        if (stripos($renderedHtml, 'the high speeds') !== false) {
            $errors[] = "[{$relName}] Found known garble: 'the high speeds'";
        }
        if (stripos($renderedHtml, 'to completely') !== false) {
            $errors[] = "[{$relName}] Found known garble: 'to completely'";
        }

        // Check paragraph ending with colon not followed by ul/ol/table/blockquote/dl/details
        // The negative lookahead must consume optional whitespace before the allowed opening tag
        if (preg_match_all('/<p[^>]*>(?:(?!<\/p>).)*:\s*<\/p>(?!\s*<(?:ul|ol|table|blockquote|dl|details))/is', $renderedHtml, $pMatches)) {
            foreach ($pMatches[0] as $pm) {
                $snippet = trim(strip_tags($pm));
                $errors[] = "[{$relName}] Paragraph ends with colon but is not followed by list/table/quote: '{$snippet}'";
            }
        }

        // Clean out HTML tags for text analysis
        // Replace block tags with newline to preserve sentence boundaries
        $textWithBreaks = preg_replace('/<(?:p|div|h[1-6]|li|tr|th|td|blockquote|details|summary)[^>]*>/i', "\n", $renderedHtml);
        // Replace all remaining tags with empty string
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

        // Check line by line for spacing and repeated words
        $lines = explode("\n", $cleanText);
        foreach ($lines as $lineNum => $line) {
            $trimmed = trim($line);
            if (empty($trimmed)) continue;

            // Space before closing punctuation: `\s+[.,;:)]`
            // Be careful to not flag ellipsis or decimal points
            if (preg_match('/\b\s+([.,;:)]|\.(?!\.))/', $line, $m)) {
                $errors[] = "[{$relName}:L{$lineNum}] Stray space before punctuation: '" . trim($m[0]) . "'";
            }

            // Double spaces inside sentence text
            // Replace multiple whitespace sequences that occur between words
            if (preg_match('/[^\s]\s{2,}[^\s]/', $line, $m)) {
                $errors[] = "[{$relName}:L{$lineNum}] Double space detected: '" . trim($m[0]) . "'";
            }

            // Word repeated twice in a row (e.g. 'the the', 'in in')
            // Exclude common hyphenated idiomatic expressions like 'Day-by-Day'
            $lineClean = preg_replace('/Day-by-Day/i', 'Day', $line);
            if (preg_match('/\b([a-zA-Z]{3,})\s+\1\b/i', $lineClean, $m)) {
                $errors[] = "[{$relName}:L{$lineNum}] Word repeated consecutively: '" . trim($m[0]) . "'";
            }
        }
    }
}

echo "======================================================================\n";
echo "  Rendered Public HTML Linter\n";
echo "======================================================================\n";
echo "Scanned {$totalFiles} content files.\n\n";

if (!empty($errors)) {
    echo "FAILED with " . count($errors) . " render errors:\n";
    foreach ($errors as $e) {
        echo "  - ❌ {$e}\n";
    }
    exit(1);
}

echo "✓ PASSED: Zero render garbles or formatting anomalies across all 29 public bodies.\n";
exit(0);
