<?php
/**
 * Marvelous Travel Services — Front Controller Router
 */

class Router {
    public static function dispatch(): void {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $uri = '/' . trim($uri, '/');
        if ($uri === '//') {
            $uri = '/';
        }

        // 1. Trailing slash normalization (redirect /example/ -> /example)
        if ($uri !== '/' && substr($_SERVER['REQUEST_URI'] ?? '', -1) === '/') {
            $cleanUrl = rtrim($uri, '/');
            $query = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
            if (!empty($query)) {
                $cleanUrl .= '?' . $query;
            }
            header("HTTP/1.1 301 Moved Permanently");
            header("Location: " . $cleanUrl);
            exit;
        }

        // 2. Dynamic Redirect Store (301 Permanent Redirects)
        $redirects = ContentRepository::getRedirects();
        if (isset($redirects[$uri])) {
            header("HTTP/1.1 301 Moved Permanently");
            header("Location: " . $redirects[$uri]);
            exit;
        }

        // 3. Sitemap, Robots & Web App Manifest
        if ($uri === '/manifest.webmanifest') {
            self::renderManifest();
            exit;
        }
        if ($uri === '/sitemap.xml') {
            self::renderSitemap();
            exit;
        }
        if ($uri === '/robots.txt') {
            self::renderRobots();
            exit;
        }

        // 4. API v1 Routing
        if (str_starts_with($uri, '/api/v1/')) {
            self::dispatchApiV1(substr($uri, 8));
            exit;
        }

        // 5. Legacy API Stubs
        if (str_starts_with($uri, '/api/')) {
            self::dispatchLegacyApi(substr($uri, 5));
            exit;
        }

        // 6. Admin Editor Shell
        if ($uri === '/admin-editor') {
            require PUBLIC_ROOT . '/admin-editor/index.php';
            exit;
        }
        if ($uri === '/admin-editor/dashboard') {
            require PUBLIC_ROOT . '/admin-editor/dashboard.php';
            exit;
        }

        // 7. Core Frontend Pages
        $settings = ContentRepository::getSettings();

        if ($uri === '/') {
            $pageData = ContentRepository::getPage('home');
            self::renderPage('home', $pageData, $settings);
            exit;
        }

        if ($uri === '/about') {
            $pageData = ContentRepository::getPage('about');
            self::renderPage('about', $pageData, $settings);
            exit;
        }

        if ($uri === '/services') {
            $pageData = ContentRepository::getPage('services');
            $services = ContentRepository::getServices();
            self::renderPage('services', $pageData, $settings, ['services' => $services]);
            exit;
        }

        if (preg_match('#^/services/([a-zA-Z0-9_-]+)$#', $uri, $matches)) {
            $slug = $matches[1];
            $service = ContentRepository::getService($slug);
            if ($service) {
                self::renderPage('service-detail', $service, $settings, ['slug' => $slug]);
            } else {
                self::render404($settings);
            }
            exit;
        }

        if ($uri === '/guides') {
            $pageData = ContentRepository::getPage('guides');
            $guides = ContentRepository::getGuides();
            self::renderPage('guides', $pageData, $settings, ['guides' => $guides]);
            exit;
        }

        if (preg_match('#^/guides/([a-zA-Z0-9_-]+)$#', $uri, $matches)) {
            $slug = $matches[1];
            $guide = ContentRepository::getGuide($slug);
            if ($guide) {
                self::renderPage('guide-detail', $guide, $settings, ['slug' => $slug]);
            } else {
                self::render404($settings);
            }
            exit;
        }

        if ($uri === '/faqs') {
            $pageData = ContentRepository::getPage('faqs');
            self::renderPage('faqs', $pageData, $settings);
            exit;
        }

        if ($uri === '/contact') {
            $pageData = ContentRepository::getPage('contact');
            self::renderPage('contact', $pageData, $settings);
            exit;
        }

        if ($uri === '/umrah-package-lucky-draw') {
            $pageData = ContentRepository::getPage('lucky-draw');
            self::renderPage('lucky-draw', $pageData, $settings);
            exit;
        }

        if ($uri === '/privacy-policy') {
            $pageData = ContentRepository::getPage('privacy');
            self::renderPage('privacy', $pageData, $settings);
            exit;
        }

        if ($uri === '/terms') {
            $pageData = ContentRepository::getPage('terms');
            self::renderPage('terms', $pageData, $settings);
            exit;
        }

        // 8. Custom 404 Fallback
        self::render404($settings);
    }

    private static function renderPage(string $templateName, array $pageData, array $settings, array $extra = []): void {
        extract($extra);
        $templateFile = TEMPLATES_ROOT . "/pages/{$templateName}.php";
        if (file_exists($templateFile)) {
            require $templateFile;
        } else {
            self::render404($settings);
        }
    }

    public static function render404(array $settings): void {
        http_response_code(404);
        $pageData = [
            'title' => 'Page Not Found',
            'seo' => [
                'seo_title' => 'Page Not Found (404) | ' . ($settings['site_name'] ?? 'MTS'),
                'meta_description' => 'The requested page could not be located.',
                'canonical_url' => '/404',
                'robots' => 'noindex, nofollow'
            ]
        ];
        require TEMPLATES_ROOT . '/pages/404.php';
        exit;
    }

    private static function renderSitemap(): void {
        header('Content-Type: application/xml; charset=utf-8');
        $baseUrl = Config::getBaseUrl();
        $pages = ContentRepository::getPages();
        $services = ContentRepository::getServices();
        $guides = ContentRepository::getGuides();

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        // Core Pages
        $staticUrls = [
            '/' => 'daily',
            '/about' => 'monthly',
            '/services' => 'weekly',
            '/guides' => 'weekly',
            '/faqs' => 'monthly',
            '/contact' => 'monthly',
            '/umrah-package-lucky-draw' => 'daily'
        ];

        foreach ($staticUrls as $path => $freq) {
            echo "  <url>\n";
            echo "    <loc>" . htmlspecialchars($baseUrl . $path) . "</loc>\n";
            echo "    <changefreq>{$freq}</changefreq>\n";
            echo "    <priority>" . ($path === '/' ? '1.0' : '0.8') . "</priority>\n";
            echo "  </url>\n";
        }

        // Services
        foreach ($services as $slug => $service) {
            $lastmod = !empty($service['last_updated']) ? $service['last_updated'] : date('Y-m-d');
            echo "  <url>\n";
            echo "    <loc>" . htmlspecialchars($baseUrl . '/services/' . $slug) . "</loc>\n";
            echo "    <lastmod>{$lastmod}</lastmod>\n";
            echo "    <changefreq>weekly</changefreq>\n";
            echo "    <priority>0.9</priority>\n";
            echo "  </url>\n";
        }

        // Guides
        foreach ($guides as $slug => $guide) {
            $lastmod = !empty($guide['last_updated']) ? $guide['last_updated'] : date('Y-m-d');
            echo "  <url>\n";
            echo "    <loc>" . htmlspecialchars($baseUrl . '/guides/' . $slug) . "</loc>\n";
            echo "    <lastmod>{$lastmod}</lastmod>\n";
            echo "    <changefreq>weekly</changefreq>\n";
            echo "    <priority>0.8</priority>\n";
            echo "  </url>\n";
        }

        echo '</urlset>';
        exit;
    }

    /**
     * Web app manifest built from settings, so a brand or logo change updates the PWA too.
     */
    private static function renderManifest(): void {
        header('Content-Type: application/manifest+json; charset=utf-8');
        $settings = ContentRepository::getSettings();
        $version = rawurlencode((string)($settings['assets_version'] ?? ''));
        $withVersion = static function (string $path) use ($version): string {
            if ($path === '') return '';
            return $version !== '' ? $path . '?v=' . $version : $path;
        };
        $logo = $withVersion((string)($settings['logo_header'] ?? ''));
        $favicon = $withVersion((string)($settings['favicon'] ?? ''));

        $manifest = [
            'name' => $settings['site_name'] ?? '',
            'short_name' => $settings['short_name'] ?? '',
            'description' => $settings['tagline'] ?? '',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'background_color' => $settings['background_color'] ?? '#FFFFFF',
            'theme_color' => $settings['theme_color'] ?? '#061D2F',
            'icons' => array_values(array_filter([
                $favicon !== '' ? ['src' => $favicon, 'sizes' => 'any', 'type' => 'image/svg+xml', 'purpose' => 'any maskable'] : null,
                $logo !== '' ? ['src' => $logo, 'sizes' => '192x192', 'type' => 'image/svg+xml', 'purpose' => 'any'] : null,
                $logo !== '' ? ['src' => $logo, 'sizes' => '512x512', 'type' => 'image/svg+xml', 'purpose' => 'any'] : null,
            ])),
            'shortcuts' => [
                ['name' => 'Umrah Packages', 'url' => '/services/umrah-packages', 'description' => 'Browse economy to 5-star Umrah packages'],
                ['name' => 'Lucky Draw', 'url' => '/umrah-package-lucky-draw', 'description' => 'Enter the Umrah package lucky draw'],
                ['name' => 'Contact Us', 'url' => '/contact', 'description' => 'Reach our pilgrimage consultants'],
            ],
        ];
        echo json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private static function renderRobots(): void {
        header('Content-Type: text/plain; charset=utf-8');
        $baseUrl = Config::getBaseUrl();
        echo "User-agent: *\n";
        echo "Disallow: /admin-editor/\n";
        echo "Disallow: /api/\n";
        echo "Disallow: /storage/\n";
        echo "Disallow: /includes/\n\n";
        echo "Sitemap: " . $baseUrl . "/sitemap.xml\n";
        exit;
    }

    /**
     * Versioned API v1 Handler
     */
    private static function dispatchApiV1(string $path): void {
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        
        // CORS: never reflect an arbitrary Origin. A wildcard config sends a literal '*';
        // otherwise only exact-match origins from the allowlist are echoed back.
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        $allowed = Config::get('security.allowed_origins', []);
        if (!is_array($allowed)) {
            $allowed = [];
        }
        if (in_array('*', $allowed, true)) {
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
        } elseif ($origin !== '' && in_array($origin, $allowed, true)) {
            header('Vary: Origin');
            header("Access-Control-Allow-Origin: {$origin}");
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit;
        }

        $method = $_SERVER['REQUEST_METHOD'];
        $cleanPath = trim($path, '/');

        // Envelope helper
        $response = function(bool $success, mixed $data, ?string $error = null, int $statusCode = 200) {
            http_response_code($statusCode);
            echo json_encode([
                'success' => $success,
                'data' => $data,
                'error' => $error,
                'api_version' => 'v1'
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            exit;
        };

        if ($method === 'GET') {
            if ($cleanPath === 'config') {
                $settings = ContentRepository::getSettings();
                $response(true, [
                    'brand' => [
                        'site_name' => $settings['site_name'] ?? '',
                        'short_name' => $settings['short_name'] ?? '',
                        'tagline' => $settings['tagline'] ?? '',
                        'logo_header' => $settings['logo_header'] ?? '',
                        'logo_footer' => $settings['logo_footer'] ?? '',
                        'favicon' => $settings['favicon'] ?? '',
                        'og_image' => $settings['og_image'] ?? ''
                    ],
                    'theme' => [
                        'theme_color' => $settings['theme_color'] ?? '#061D2F',
                        'background_color' => $settings['background_color'] ?? '#FFFFFF'
                    ],
                    'feature_flags' => $settings['feature_flags'] ?? ['lucky_draw_enabled' => true],
                    'app_download' => [
                        'enabled' => $settings['app_download_enabled'] ?? false,
                        'title' => $settings['app_download_title'] ?? '',
                        'url' => $settings['app_download_url'] ?? '',
                        'qr_image' => $settings['app_qr_image'] ?? '',
                        'play_store_url' => $settings['app_play_store_url'] ?? '',
                        'app_store_url' => $settings['app_app_store_url'] ?? ''
                    ],
                    'min_app_version' => '1.0.0'
                ]);
            }

            if ($cleanPath === 'settings') {
                $settings = ContentRepository::getSettings();
                $response(true, [
                    'phone' => $settings['phone'] ?? '',
                    'email' => $settings['email'] ?? '',
                    'address' => $settings['address'] ?? '',
                    'working_hours' => $settings['working_hours'] ?? '',
                    'whatsapp_number' => $settings['whatsapp_number'] ?? '',
                    'social_links' => $settings['social_links'] ?? [],
                    'navigation_menu' => $settings['navigation_menu'] ?? []
                ]);
            }

            if (preg_match('#^pages/([a-zA-Z0-9_-]+)$#', $cleanPath, $matches)) {
                $page = ContentRepository::getPage($matches[1]);
                if ($page) {
                    $response(true, $page);
                } else {
                    $response(false, null, 'Page not found', 404);
                }
            }

            if ($cleanPath === 'services') {
                $response(true, array_values(ContentRepository::getServices()));
            }

            if (preg_match('#^services/([a-zA-Z0-9_-]+)$#', $cleanPath, $matches)) {
                $service = ContentRepository::getService($matches[1]);
                if ($service) {
                    $response(true, $service);
                } else {
                    $response(false, null, 'Service not found', 404);
                }
            }

            if ($cleanPath === 'guides') {
                $response(true, array_values(ContentRepository::getGuides()));
            }

            if (preg_match('#^guides/([a-zA-Z0-9_-]+)$#', $cleanPath, $matches)) {
                $guide = ContentRepository::getGuide($matches[1]);
                if ($guide) {
                    $response(true, $guide);
                } else {
                    $response(false, null, 'Guide not found', 404);
                }
            }

            if ($cleanPath === 'faqs') {
                $response(true, ContentRepository::getFaqs());
            }

            if ($cleanPath === 'lucky-draw/config') {
                $ld = ContentRepository::getPage('lucky-draw');
                $response(true, [
                    'title' => $ld['title'] ?? '',
                    'description' => $ld['description'] ?? '',
                    'entry_fee_text' => $ld['entry_fee_text'] ?? '',
                    'bank_details' => [
                        'bank_name' => $ld['bank_name'] ?? '',
                        'account_title' => $ld['account_title'] ?? '',
                        'account_number' => $ld['account_number'] ?? '',
                        'iban' => $ld['iban'] ?? '',
                        'qr_image' => $ld['qr_image'] ?? ''
                    ],
                    'payment_instruction' => $ld['payment_instruction'] ?? '',
                    'form_labels' => $ld['labels'] ?? [],
                    'validation_rules' => Validators::getLuckyDrawRules()
                ]);
            }
        }

        if ($method === 'POST') {
            if ($cleanPath === 'lucky-draw/submit') {
                require PUBLIC_ROOT . '/api/lucky-draw-submit.php';
                exit;
            }
            if ($cleanPath === 'contact/submit') {
                require PUBLIC_ROOT . '/api/contact-submit.php';
                exit;
            }
        }

        $response(false, null, 'Endpoint not found', 404);
    }

    private static function dispatchLegacyApi(string $path): void {
        header('Content-Type: application/json; charset=utf-8');
        $script = PUBLIC_ROOT . '/api/' . basename($path);
        if (!str_ends_with($script, '.php')) {
            $script .= '.php';
        }

        if (file_exists($script)) {
            require $script;
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'API route not found']);
        }
        exit;
    }
}
