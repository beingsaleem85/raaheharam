<?php
/**
 * Marvelous Travel Services — Content Repository Layer
 * 
 * Manages atomic read/write for site content, pages, services, guides,
 * and global settings with recursive variable interpolation ({{site_name}}, {{seo_year}}, etc.).
 */

class ContentRepository {
    private static ?array $data = null;
    private static ?array $redirects = null;

    private static function getContentFilePath(): string {
        return STORAGE_ROOT . DIRECTORY_SEPARATOR . 'content' . DIRECTORY_SEPARATOR . 'site-content.json';
    }

    private static function getRedirectsFilePath(): string {
        return STORAGE_ROOT . DIRECTORY_SEPARATOR . 'content' . DIRECTORY_SEPARATOR . 'redirects.json';
    }

    public static function load(): array {
        if (self::$data !== null) {
            return self::$data;
        }

        $file = self::getContentFilePath();
        if (!file_exists($file)) {
            self::$data = ['settings' => [], 'pages' => [], 'services' => [], 'guides' => [], 'faqs' => []];
            return self::$data;
        }

        $raw = file_get_contents($file);
        $json = json_decode($raw, true) ?: [];

        // Build replacement map from settings and config
        $settings = $json['settings'] ?? [];
        $siteName = $settings['site_name'] ?? Config::get('site.site_name', 'Marvelous Travel Services');
        $shortName = $settings['short_name'] ?? Config::get('site.short_name', 'MTS');
        $tagline = $settings['tagline'] ?? Config::get('site.tagline', 'Your Trusted Umrah & Travel Partner');
        $seoYear = !empty($settings['seo_year']) ? $settings['seo_year'] : date('Y');
        $baseUrl = Config::get('site.base_url', 'http://localhost');

        $replacements = [
            '{{site_name}}'  => $siteName,
            '{{short_name}}' => $shortName,
            '{{tagline}}'    => $tagline,
            '{{seo_year}}'   => $seoYear,
            '{{base_url}}'   => rtrim($baseUrl, '/')
        ];

        self::$data = self::interpolateRecursive($json, $replacements);
        return self::$data;
    }

    private static function interpolateRecursive(mixed $item, array $map): mixed {
        if (is_string($item)) {
            return str_replace(array_keys($map), array_values($map), $item);
        }
        if (is_array($item)) {
            $result = [];
            foreach ($item as $key => $val) {
                $interpolatedKey = is_string($key) ? str_replace(array_keys($map), array_values($map), $key) : $key;
                $result[$interpolatedKey] = self::interpolateRecursive($val, $map);
            }
            return $result;
        }
        return $item;
    }

    public static function getSettings(): array {
        $data = self::load();
        return $data['settings'] ?? [];
    }

    public static function getSetting(string $key, mixed $default = null): mixed {
        $settings = self::getSettings();
        return $settings[$key] ?? $default;
    }

    public static function getPages(): array {
        $data = self::load();
        return $data['pages'] ?? [];
    }

    public static function getPage(string $slug): ?array {
        $data = self::load();
        return $data['pages'][$slug] ?? null;
    }

    public static function getSection(string $pageSlug, string $sectionKey): ?array {
        $page = self::getPage($pageSlug);
        if (!$page || !isset($page[$sectionKey])) {
            return null;
        }
        return is_array($page[$sectionKey]) ? $page[$sectionKey] : ['content' => $page[$sectionKey]];
    }

    public static function getServices(): array {
        $data = self::load();
        return $data['services'] ?? [];
    }

    public static function getService(string $slug): ?array {
        $services = self::getServices();
        return $services[$slug] ?? null;
    }

    /**
     * Retrieve the full rich HTML body for a service or guide
     * Checks external body file first, falls back to JSON inline content.
     */
    public static function getBody(string $type, string $slug, bool $forPublic = true): string {
        $rootDir = dirname(__DIR__);
        $bodyPath = "{$rootDir}/storage/content/bodies/{$type}/{$slug}.html";

        $html = '';
        if (file_exists($bodyPath)) {
            $html = file_get_contents($bodyPath);
        } else {
            // Check if pointer exists in item
            $item = ($type === 'services') ? self::getService($slug) : self::getGuide($slug);
            if ($item) {
                if (!empty($item['body_file'])) {
                    $customPath = "{$rootDir}/storage/content/" . ltrim($item['body_file'], '/');
                    if (file_exists($customPath)) {
                        $html = file_get_contents($customPath);
                    }
                }
                if (empty($html)) {
                    $html = ($type === 'services') ? ($item['full_description'] ?? '') : ($item['body'] ?? '');
                }
            }
        }

        return self::prepareHtmlForRender($html, $forPublic);
    }

    /**
     * Save body content to external body file
     */
    public static function saveBody(string $type, string $slug, string $html): bool {
        $dir = dirname(__DIR__) . "/storage/content/bodies/{$type}";
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $filePath = "{$dir}/{$slug}.html";
        $saved = (file_put_contents($filePath, $html) !== false);

        if ($saved) {
            // Ensure site-content.json has body_file reference
            $jsonFile = self::getContentFilePath();
            if (file_exists($jsonFile)) {
                $raw = file_get_contents($jsonFile);
                $data = json_decode($raw, true);
                if (is_array($data) && isset($data[$type][$slug])) {
                    $data[$type][$slug]['body_file'] = "bodies/{$type}/{$slug}.html";
                    file_put_contents($jsonFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                    self::$data = null; // Flush cache
                }
            }
        }
        return $saved;
    }

    /**
     * Process HTML for render: interpolate variables, inject heading IDs, handle verify tags
     */
    public static function prepareHtmlForRender(string $html, bool $forPublic = true): string {
        if (empty($html)) return '';

        // Strip or hide verify tags for public visitors
        if ($forPublic) {
            // Replace <span class="verify"...>text</span> with just text or comment
            $html = preg_replace('/<span class="verify"[^>]*>(.*?)<\/span>/is', '$1', $html);
        }

        // Interpolate dynamic template variables
        $data = self::load();
        $settings = $data['settings'] ?? [];
        $siteName = $settings['site_name'] ?? 'Marvelous Travel Services';
        $shortName = $settings['short_name'] ?? 'MTS';
        $seoYear = !empty($settings['seo_year']) ? $settings['seo_year'] : date('Y');
        $baseUrl = rtrim(Config::get('site.base_url', 'http://localhost:8000'), '/');

        $html = str_replace(
            ['{{site_name}}', '{{short_name}}', '{{seo_year}}', '{{base_url}}'],
            [$siteName, $shortName, $seoYear, $baseUrl],
            $html
        );

        // Inject IDs into <h2> headings for table of contents
        $html = preg_replace_callback('/<h2([^>]*)>(.*?)<\/h2>/i', function ($matches) {
            $attrs = $matches[1];
            $title = $matches[2];
            $cleanTitle = html_entity_decode(strip_tags($title), ENT_QUOTES, 'UTF-8');
            $slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower(trim($cleanTitle)));
            $slug = trim($slug, '-');

            if (strpos($attrs, 'id=') === false) {
                return "<h2 id=\"{$slug}\"{$attrs}>{$title}</h2>";
            }
            return "<h2{$attrs}>{$title}</h2>";
        }, $html);

        return $html;
    }

    /**
     * Generate structured Table of Contents from <h2> tags
     */
    public static function getTableOfContents(string $html): array {
        $toc = [];
        if (preg_match_all('/<h2[^>]*id="([^"]+)"[^>]*>(.*?)<\/h2>/i', $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $toc[] = [
                    'id' => $m[1],
                    'title' => html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8')
                ];
            }
        } elseif (preg_match_all('/<h2[^>]*>(.*?)<\/h2>/i', $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $cleanTitle = html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8');
                $slug = trim(preg_replace('/[^a-z0-9]+/i', '-', strtolower($cleanTitle)), '-');
                $toc[] = [
                    'id' => $slug,
                    'title' => $cleanTitle
                ];
            }
        }
        return $toc;
    }

    public static function getGuides(): array {
        $data = self::load();
        return $data['guides'] ?? [];
    }

    public static function getGuide(string $slug): ?array {
        $guides = self::getGuides();
        return $guides[$slug] ?? null;
    }

    public static function getFaqs(): array {
        $data = self::load();
        return $data['pages']['faqs']['faq_list'] ?? [];
    }

    public static function getRedirects(): array {
        if (self::$redirects !== null) {
            return self::$redirects;
        }

        $file = self::getRedirectsFilePath();
        if (!file_exists($file)) {
            self::$redirects = [];
            return self::$redirects;
        }

        $raw = file_get_contents($file);
        self::$redirects = json_decode($raw, true) ?: [];
        return self::$redirects;
    }

    /**
     * Whitelist-based HTML Sanitizer for rich text body content.
     * Allows semantic tags, attributes, and strips scripts, styles, objects, and event handlers.
     */
    public static function sanitizeHtml(string $html): string {
        if (trim($html) === '') return '';
        $dom = new DOMDocument('1.0', 'UTF-8');
        $prev = libxml_use_internal_errors(true);
        $wrapped = '<?xml encoding="utf-8" ?><div id="__sanitizer_root__">' . $html . '</div>';
        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $dom->getElementById('__sanitizer_root__');
        if (!$root) return '';

        $allowedTags = [
            'h2', 'h3', 'h4', 'p', 'ul', 'ol', 'li', 'strong', 'em', 'b', 'i', 'a', 
            'table', 'thead', 'tbody', 'tr', 'th', 'td', 'blockquote', 
            'hr', 'div', 'span', 'time', 'code'
        ];
        $allowedAttributes = [
            'id', 'class', 'href', 'rel', 'target', 'datetime', 'colspan', 'rowspan', 'title', 'aria-label'
        ];

        $cleanNode = function(DOMNode $node) use (&$cleanNode, $allowedTags, $allowedAttributes) {
            $children = [];
            foreach ($node->childNodes as $child) {
                $children[] = $child;
            }

            foreach ($children as $child) {
                if ($child->nodeType === XML_ELEMENT_NODE) {
                    $tag = strtolower($child->nodeName);
                    if (!in_array($tag, $allowedTags, true)) {
                        $node->removeChild($child);
                        continue;
                    }

                    if ($child->hasAttributes()) {
                        $attrsToRemove = [];
                        foreach ($child->attributes as $attr) {
                            $attrName = strtolower($attr->name);
                            $attrVal = $attr->value;

                            if (str_starts_with($attrName, 'on') || !in_array($attrName, $allowedAttributes, true)) {
                                $attrsToRemove[] = $attr->name;
                                continue;
                            }

                            if ($attrName === 'href') {
                                $valLower = strtolower(trim($attrVal));
                                if (str_starts_with($valLower, 'javascript:') || 
                                    str_starts_with($valLower, 'data:') || 
                                    str_starts_with($valLower, 'vbscript:')) {
                                    $attrsToRemove[] = $attr->name;
                                    continue;
                                }
                            }
                        }
                        foreach ($attrsToRemove as $an) {
                            $child->removeAttribute($an);
                        }
                    }

                    $cleanNode($child);
                }
            }
        };

        $cleanNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }
        return $output;
    }

    /**
     * SVG Sanitizer stripping embedded scripts and event handlers
     */
    public static function sanitizeSvg(string $svg): string {
        $svg = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $svg);
        $svg = preg_replace('/<!--(.*?)-->/s', '', $svg);
        $svg = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $svg);
        $svg = preg_replace('/(href|xlink:href)\s*=\s*("|\')\s*javascript:[^"\']*("|\')/i', '', $svg);
        return $svg;
    }

    /**
     * Check if an active draft workspace exists
     */
    public static function hasDraft(): bool {
        $draftFile = dirname(__DIR__) . '/storage/content/draft/site-content.json';
        return file_exists($draftFile);
    }

    /**
     * Get content from draft if present, otherwise live
     */
    public static function getDraftContent(): array {
        $draftFile = dirname(__DIR__) . '/storage/content/draft/site-content.json';
        if (file_exists($draftFile)) {
            $raw = file_get_contents($draftFile);
            return json_decode($raw, true) ?: [];
        }
        return self::load();
    }

    /**
     * Save updates to the draft workspace without affecting the public live website
     */
    public static function saveDraft(string $type, string $slug, array $data, ?string $bodyHtml = null, ?string $oldSlug = null): bool {
        // Prevent path traversal
        if (str_contains($slug, '..') || str_contains($slug, '/') || str_contains($slug, '\\')) {
            return false;
        }
        if ($oldSlug !== null && (str_contains($oldSlug, '..') || str_contains($oldSlug, '/') || str_contains($oldSlug, '\\'))) {
            return false;
        }

        $storageDir = dirname(__DIR__) . '/storage/content';
        $draftDir = "{$storageDir}/draft";
        $draftContentFile = "{$draftDir}/site-content.json";

        if (!is_dir($draftDir)) {
            @mkdir($draftDir, 0755, true);
        }

        // Initialize draft from live if not already cloned
        if (!file_exists($draftContentFile)) {
            $liveContent = file_get_contents(self::getContentFilePath());
            file_put_contents($draftContentFile, $liveContent);
        }

        $draftJson = json_decode(file_get_contents($draftContentFile), true);
        if (!is_array($draftJson)) $draftJson = [];

        // Check for slug modification on services or guides
        if (!empty($oldSlug) && $oldSlug !== $slug && ($type === 'services' || $type === 'guides')) {
            $cleanOld = trim(preg_replace('/[^a-z0-9-]/i', '-', strtolower($oldSlug)), '-');
            $cleanNew = trim(preg_replace('/[^a-z0-9-]/i', '-', strtolower($slug)), '-');

            if (isset($draftJson[$type][$cleanOld])) {
                $itemData = $draftJson[$type][$cleanOld];
                unset($draftJson[$type][$cleanOld]);
                $draftJson[$type][$cleanNew] = array_merge($itemData, $data);
            } else {
                $draftJson[$type][$cleanNew] = $data;
            }

            // Transfer body file if exists
            $draftBodyDir = "{$draftDir}/bodies/{$type}";
            if (file_exists("{$draftBodyDir}/{$cleanOld}.html")) {
                @rename("{$draftBodyDir}/{$cleanOld}.html", "{$draftBodyDir}/{$cleanNew}.html");
            } elseif (file_exists("{$storageDir}/bodies/{$type}/{$cleanOld}.html") && $bodyHtml === null) {
                if (!is_dir($draftBodyDir)) @mkdir($draftBodyDir, 0755, true);
                @copy("{$storageDir}/bodies/{$type}/{$cleanOld}.html", "{$draftBodyDir}/{$cleanNew}.html");
            }

            // Auto-record 301 Permanent Redirect
            self::saveRedirect("/{$type}/{$cleanOld}", "/{$type}/{$cleanNew}");
            $slug = $cleanNew;
        } else {
            if ($type === 'settings') {
                $draftJson['settings'] = array_merge($draftJson['settings'] ?? [], $data);
            } elseif ($type === 'pages') {
                $draftJson['pages'][$slug] = array_merge($draftJson['pages'][$slug] ?? [], $data);
            } elseif ($type === 'services') {
                $draftJson['services'][$slug] = array_merge($draftJson['services'][$slug] ?? [], $data);
            } elseif ($type === 'guides') {
                $draftJson['guides'][$slug] = array_merge($draftJson['guides'][$slug] ?? [], $data);
            } elseif ($type === 'faqs') {
                $draftJson['pages']['faqs']['faq_list'] = $data;
            } elseif ($type === 'lucky_draw') {
                $draftJson['settings']['lucky_draw'] = array_merge($draftJson['settings']['lucky_draw'] ?? [], $data);
            }
        }

        file_put_contents($draftContentFile, json_encode($draftJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        // Save sanitized draft body file if provided
        if ($bodyHtml !== null && ($type === 'services' || $type === 'guides')) {
            $draftBodyDir = "{$draftDir}/bodies/{$type}";
            if (!is_dir($draftBodyDir)) {
                @mkdir($draftBodyDir, 0755, true);
            }
            $cleanHtml = self::sanitizeHtml($bodyHtml);
            file_put_contents("{$draftBodyDir}/{$slug}.html", $cleanHtml);
        }

        return true;
    }

    /**
     * Create a brand new service or guide in draft
     */
    public static function createItem(string $type, string $slug, array $data, string $bodyHtml = ''): array {
        if (!in_array($type, ['services', 'guides'], true)) {
            return ['success' => false, 'message' => 'Invalid item type.'];
        }
        $slug = trim(preg_replace('/[^a-z0-9-]/i', '-', strtolower($slug)), '-');
        if (empty($slug)) {
            return ['success' => false, 'message' => 'A valid URL slug is required.'];
        }

        $content = self::getDraftContent();
        if (isset($content[$type][$slug])) {
            return ['success' => false, 'message' => "An item with slug '{$slug}' already exists."];
        }

        $data['id'] = $slug;
        $data['last_updated'] = date('Y-m-d');
        if (empty($data['created_at'])) $data['created_at'] = date('Y-m-d');

        $saved = self::saveDraft($type, $slug, $data, $bodyHtml);
        return [
            'success' => $saved,
            'slug' => $slug,
            'message' => $saved ? ucfirst($type) . ' item created in draft.' : 'Failed to create item.'
        ];
    }

    /**
     * Delete a service or guide from draft
     */
    public static function deleteItem(string $type, string $slug): array {
        if (!in_array($type, ['services', 'guides'], true)) {
            return ['success' => false, 'message' => 'Invalid item type.'];
        }
        $slug = basename($slug);

        $storageDir = dirname(__DIR__) . '/storage/content';
        $draftDir = "{$storageDir}/draft";
        $draftContentFile = "{$draftDir}/site-content.json";

        if (!is_dir($draftDir)) @mkdir($draftDir, 0755, true);
        if (!file_exists($draftContentFile)) {
            copy(self::getContentFilePath(), $draftContentFile);
        }

        $draftJson = json_decode(file_get_contents($draftContentFile), true) ?: [];
        if (isset($draftJson[$type][$slug])) {
            unset($draftJson[$type][$slug]);
            file_put_contents($draftContentFile, json_encode($draftJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            
            // Remove draft body file if present
            $draftBodyFile = "{$draftDir}/bodies/{$type}/{$slug}.html";
            if (file_exists($draftBodyFile)) @unlink($draftBodyFile);

            return ['success' => true, 'message' => "Item '{$slug}' deleted from draft."];
        }

        return ['success' => false, 'message' => "Item '{$slug}' not found."];
    }

    /**
     * Save a 301 Permanent Redirect
     */
    public static function saveRedirect(string $from, string $to): bool {
        $from = '/' . trim(parse_url($from, PHP_URL_PATH) ?? '', '/');
        $to = '/' . trim(parse_url($to, PHP_URL_PATH) ?? '', '/');

        if ($from === '/' || empty($from) || empty($to) || $from === $to) {
            return false;
        }

        $file = self::getRedirectsFilePath();
        $redirects = file_exists($file) ? (json_decode(file_get_contents($file), true) ?: []) : [];
        $redirects[$from] = $to;

        $dir = dirname($file);
        if (!is_dir($dir)) @mkdir($dir, 0755, true);

        $saved = file_put_contents($file, json_encode($redirects, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        self::$redirects = null;
        return $saved !== false;
    }

    /**
     * Delete a redirect rule
     */
    public static function deleteRedirect(string $from): bool {
        $from = '/' . trim($from, '/');
        $file = self::getRedirectsFilePath();
        if (!file_exists($file)) return true;

        $redirects = json_decode(file_get_contents($file), true) ?: [];
        if (isset($redirects[$from])) {
            unset($redirects[$from]);
            file_put_contents($file, json_encode($redirects, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            self::$redirects = null;
            return true;
        }
        return false;
    }

    /**
     * Check if a media filename is in use across JSON data or HTML bodies
     */
    public static function isMediaInUse(string $filename): array {
        $baseName = basename($filename);
        $references = [];

        // Check site-content.json
        $contentRaw = file_exists(self::getContentFilePath()) ? file_get_contents(self::getContentFilePath()) : '';
        if (str_contains($contentRaw, $baseName)) {
            $references[] = 'site-content.json (Settings/Pages)';
        }

        // Check bodies
        $bodiesRoot = dirname(__DIR__) . '/storage/content/bodies';
        if (is_dir($bodiesRoot)) {
            foreach (['services', 'guides'] as $type) {
                $dir = "{$bodiesRoot}/{$type}";
                if (is_dir($dir)) {
                    foreach (scandir($dir) as $f) {
                        if (str_ends_with($f, '.html')) {
                            $html = file_get_contents("{$dir}/{$f}");
                            if (str_contains($html, $baseName)) {
                                $references[] = "{$type}/{$f}";
                            }
                        }
                    }
                }
            }
        }

        return $references;
    }

    /**
     * Get rich list of all media files in /assets/img with usage metrics
     */
    public static function getMediaList(): array {
        $imgDir = dirname(__DIR__) . '/assets/img';
        if (!is_dir($imgDir)) return [];

        $list = [];
        foreach (scandir($imgDir) as $f) {
            if ($f === '.' || $f === '..' || is_dir("{$imgDir}/{$f}")) continue;

            $fullPath = "{$imgDir}/{$f}";
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            $size = filesize($fullPath);
            $mtime = filemtime($fullPath);

            $dims = ['width' => 0, 'height' => 0];
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                $imgInfo = @getimagesize($fullPath);
                if ($imgInfo) {
                    $dims['width'] = $imgInfo[0];
                    $dims['height'] = $imgInfo[1];
                }
            }

            $refs = self::isMediaInUse($f);

            $list[] = [
                'filename' => $f,
                'url' => "/assets/img/{$f}",
                'ext' => $ext,
                'size' => $size,
                'size_formatted' => round($size / 1024, 1) . ' KB',
                'dimensions' => $dims,
                'modified_at' => date('Y-m-d H:i', $mtime),
                'in_use' => count($refs) > 0,
                'references' => $refs
            ];
        }

        usort($list, fn($a, $b) => strcmp($b['filename'], $a['filename']));
        return $list;
    }

    /**
     * Delete media file with safety check
     */
    public static function deleteMedia(string $filename, bool $force = false): array {
        $safeName = basename($filename);
        $filePath = dirname(__DIR__) . "/assets/img/{$safeName}";

        if (!file_exists($filePath)) {
            return ['success' => false, 'message' => 'File not found.'];
        }

        $refs = self::isMediaInUse($safeName);
        if (!empty($refs) && !$force) {
            return [
                'success' => false,
                'in_use' => true,
                'references' => $refs,
                'message' => "Warning: '{$safeName}' is currently referenced in " . count($refs) . " location(s)."
            ];
        }

        if (@unlink($filePath)) {
            return ['success' => true, 'message' => "File '{$safeName}' deleted successfully."];
        }

        return ['success' => false, 'message' => "Failed to delete file from disk."];
    }

    /**
     * Generate static sitemap.xml on publish
     */
    public static function generateSitemapFile(): bool {
        $baseUrl = rtrim(Config::get('site.base_url', 'http://localhost'), '/');
        $pages = self::getPages();
        $services = self::getServices();
        $guides = self::getGuides();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        $staticUrls = [
            '/' => 'daily',
            '/about' => 'monthly',
            '/services' => 'weekly',
            '/guides' => 'weekly',
            '/faqs' => 'monthly',
            '/contact' => 'monthly',
            '/umrah-package-lucky-draw' => 'daily'
        ];

        $today = date('Y-m-d');
        foreach ($staticUrls as $path => $freq) {
            $prio = ($path === '/' ? '1.0' : '0.8');
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars($baseUrl . $path, ENT_QUOTES, 'UTF-8') . "</loc>\n";
            $xml .= "    <lastmod>{$today}</lastmod>\n";
            $xml .= "    <changefreq>{$freq}</changefreq>\n";
            $xml .= "    <priority>{$prio}</priority>\n";
            $xml .= "  </url>\n";
        }

        foreach ($services as $slug => $s) {
            $mod = $s['last_updated'] ?? $today;
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars("{$baseUrl}/services/{$slug}", ENT_QUOTES, 'UTF-8') . "</loc>\n";
            $xml .= "    <lastmod>{$mod}</lastmod>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= "    <priority>0.7</priority>\n";
            $xml .= "  </url>\n";
        }

        foreach ($guides as $slug => $g) {
            $mod = $g['last_updated'] ?? $today;
            $xml .= "  <url>\n";
            $xml .= "    <loc>" . htmlspecialchars("{$baseUrl}/guides/{$slug}", ENT_QUOTES, 'UTF-8') . "</loc>\n";
            $xml .= "    <lastmod>{$mod}</lastmod>\n";
            $xml .= "    <changefreq>monthly</changefreq>\n";
            $xml .= "    <priority>0.6</priority>\n";
            $xml .= "  </url>\n";
        }

        $xml .= "</urlset>\n";

        $dest = dirname(__DIR__) . '/sitemap.xml';
        return file_put_contents($dest, $xml) !== false;
    }

    /**
     * Publish draft workspace to live website with automatic version snapshot
     */
    public static function publishDraft(?string $username = 'admin'): array {
        $storageDir = dirname(__DIR__) . '/storage/content';
        $draftDir = "{$storageDir}/draft";
        $draftContentFile = "{$draftDir}/site-content.json";
        $liveContentFile = self::getContentFilePath();

        if (!file_exists($draftContentFile)) {
            return ['success' => false, 'message' => 'No pending draft changes to publish.'];
        }

        // 1. Create timestamped version snapshot of the current LIVE site
        $versionsDir = dirname(__DIR__) . '/storage/versions';
        if (!is_dir($versionsDir)) {
            @mkdir($versionsDir, 0755, true);
        }
        $timestamp = date('Ymd_His');
        $versionFileName = "v_{$timestamp}_{$username}.json";
        @copy($liveContentFile, "{$versionsDir}/{$versionFileName}");

        // 2. Atomically publish draft site-content.json to live
        copy($draftContentFile, $liveContentFile);

        // 3. Copy any draft body files to live bodies/
        $draftBodies = "{$draftDir}/bodies";
        if (is_dir($draftBodies)) {
            $types = ['services', 'guides'];
            foreach ($types as $t) {
                $srcDir = "{$draftBodies}/{$t}";
                $destDir = "{$storageDir}/bodies/{$t}";
                if (is_dir($srcDir)) {
                    if (!is_dir($destDir)) @mkdir($destDir, 0755, true);
                    foreach (scandir($srcDir) as $file) {
                        if ($file !== '.' && $file !== '..') {
                            copy("{$srcDir}/{$file}", "{$destDir}/{$file}");
                        }
                    }
                }
            }
        }

        // 4. Remove draft folder
        self::discardDraft();

        // 5. Invalidate repository in-memory cache
        self::$data = null;

        // 6. Regenerate sitemap.xml
        self::generateSitemapFile();

        return [
            'success' => true,
            'message' => 'Draft published successfully to live website.',
            'version_snapshot' => $versionFileName
        ];
    }

    /**
     * Discard draft changes and clean draft directory
     */
    public static function discardDraft(): bool {
        $draftDir = dirname(__DIR__) . '/storage/content/draft';
        if (!is_dir($draftDir)) return true;

        $it = new RecursiveDirectoryIterator($draftDir, RecursiveDirectoryIterator::SKIP_DOTS);
        $files = new RecursiveIteratorIterator($it, RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            if ($file->isDir()) {
                @rmdir($file->getRealPath());
            } else {
                @unlink($file->getRealPath());
            }
        }
        @rmdir($draftDir);
        return true;
    }

    /**
     * Get list of historical versions
     */
    public static function getVersions(): array {
        $versionsDir = dirname(__DIR__) . '/storage/versions';
        if (!is_dir($versionsDir)) return [];

        $versions = [];
        foreach (glob("{$versionsDir}/v_*.json") as $file) {
            $base = basename($file);
            $versions[] = [
                'file' => $base,
                'timestamp' => filemtime($file),
                'date' => date('Y-m-d H:i:s', filemtime($file)),
                'size' => filesize($file)
            ];
        }
        usort($versions, fn($a, $b) => $b['timestamp'] <=> $a['timestamp']);
        return $versions;
    }

    /**
     * Revert live site to a previous version snapshot
     */
    public static function revertToVersion(string $versionFile, ?string $username = 'admin'): bool {
        $versionsDir = dirname(__DIR__) . '/storage/versions';
        $targetFile = "{$versionsDir}/" . basename($versionFile);
        if (!file_exists($targetFile)) return false;

        $liveContentFile = self::getContentFilePath();
        
        // Take safety backup of current live before revert
        $timestamp = date('Ymd_His');
        @copy($liveContentFile, "{$versionsDir}/v_{$timestamp}_before_revert_{$username}.json");

        // Copy snapshot over live
        $reverted = copy($targetFile, $liveContentFile);
        self::$data = null;
        return $reverted;
    }
}
