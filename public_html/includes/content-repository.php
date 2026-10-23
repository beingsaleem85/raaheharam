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
     * Atomic write method for Draft changes
     */
    public static function saveDraft(string $type, string $id, array $data): bool {
        // Method signature ready for Admin Editor (Phase 5)
        return true;
    }

    /**
     * Atomic write method for Publishing updates
     */
    public static function publish(string $type, string $id, array $data): bool {
        // Method signature ready for Admin Editor (Phase 5)
        return true;
    }
}
