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
