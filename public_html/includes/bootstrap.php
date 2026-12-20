<?php
/**
 * Marvelous Travel Services — Core Bootstrap
 */

// Define directory constants
define('PUBLIC_ROOT', dirname(__DIR__));
define('APP_ROOT', dirname(PUBLIC_ROOT));

// Support storage directory above web root (for maximum security on cPanel) or within public_html
if (is_dir(APP_ROOT . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'content')) {
    define('STORAGE_ROOT', APP_ROOT . DIRECTORY_SEPARATOR . 'storage');
} else {
    define('STORAGE_ROOT', PUBLIC_ROOT . DIRECTORY_SEPARATOR . 'storage');
}

// Vercel (and other serverless hosts) run from a read-only filesystem. Only the temp dir is writable.
define('IS_VERCEL', getenv('VERCEL') !== false && getenv('VERCEL') !== '');
define('TMP_ROOT', IS_VERCEL ? sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mts' : STORAGE_ROOT . DIRECTORY_SEPARATOR . 'tmp');
if (!is_dir(TMP_ROOT)) {
    @mkdir(TMP_ROOT, 0755, true);
}

define('INCLUDES_ROOT', PUBLIC_ROOT . DIRECTORY_SEPARATOR . 'includes');
define('TEMPLATES_ROOT', PUBLIC_ROOT . DIRECTORY_SEPARATOR . 'templates');

// Timezone and error reporting settings
date_default_timezone_set('Asia/Karachi');
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

/**
 * Configuration Registry
 */
class Config {
    private static ?array $config = null;

    public static function load(): void {
        if (self::$config !== null) {
            return;
        }

        $configPath = APP_ROOT . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
        $examplePath = APP_ROOT . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.example.php';

        if (!file_exists($configPath) && file_exists(PUBLIC_ROOT . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php')) {
            $configPath = PUBLIC_ROOT . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.php';
        }
        if (!file_exists($examplePath) && file_exists(PUBLIC_ROOT . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.example.php')) {
            $examplePath = PUBLIC_ROOT . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.example.php';
        }

        if (file_exists($configPath)) {
            self::$config = require $configPath;
        } elseif (file_exists($examplePath)) {
            self::$config = require $examplePath;
        } else {
            self::$config = [];
        }

        self::applyEnvOverrides();
    }

    /**
     * Secrets can come from environment variables (Vercel project settings), so they
     * never need to be committed. Any variable that is set wins over the config file.
     */
    private static function applyEnvOverrides(): void {
        $map = [
            'MTS_CSRF_SECRET'         => ['security', 'csrf_secret'],
            'MTS_SUPABASE_URL'        => ['supabase', 'url'],
            'MTS_SUPABASE_SERVICE_KEY'=> ['supabase', 'service_key'],
            'MTS_SMTP_HOST'           => ['smtp', 'host'],
            'MTS_SMTP_PORT'           => ['smtp', 'port'],
            'MTS_SMTP_ENCRYPTION'     => ['smtp', 'encryption'],
            'MTS_SMTP_USERNAME'       => ['smtp', 'username'],
            'MTS_SMTP_PASSWORD'       => ['smtp', 'password'],
            'MTS_MAIL_FROM_EMAIL'     => ['mail', 'from_email'],
            'MTS_MAIL_TO_EMAIL'       => ['mail', 'to_email'],
            'MTS_TURNSTILE_SITE_KEY'  => ['security', 'turnstile_site_key'],
            'MTS_TURNSTILE_SECRET_KEY'=> ['security', 'turnstile_secret_key'],
        ];
        foreach ($map as $envName => [$section, $key]) {
            $value = getenv($envName);
            if ($value !== false && $value !== '') {
                self::$config[$section][$key] = $key === 'port' ? (int)$value : $value;
            }
        }
    }

    public static function get(string $key, mixed $default = null): mixed {
        self::load();
        $segments = explode('.', $key);
        $current = self::$config;

        foreach ($segments as $segment) {
            if (is_array($current) && array_key_exists($segment, $current)) {
                $current = $current[$segment];
            } else {
                return $default;
            }
        }

        return $current;
    }

    public static function all(): array {
        self::load();
        return self::$config ?? [];
    }

    public static function getBaseUrl(): string {
        $configured = self::get('site.base_url');
        if (!empty($configured) && !str_contains($configured, 'localhost') && !str_contains($configured, '127.0.0.1')) {
            return rtrim($configured, '/');
        }
        // Host is client-controlled: only use it when it is a plain hostname[:port].
        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host !== '' && preg_match('/^[a-z0-9.-]+(:\d{1,5})?$/i', $host)) {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            return $scheme . '://' . $host;
        }
        return rtrim($configured ?: 'https://marveloustravelservices.com', '/');
    }
}

// Initialize config & timezone
Config::load();
$timezone = Config::get('site.timezone', 'Asia/Karachi');
date_default_timezone_set($timezone);

// Global Security Response Headers
if (!headers_sent() && php_sapi_name() !== 'cli') {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// Secure Session Initialization
if (session_status() === PHP_SESSION_NONE) {
    $lifetime = (int) Config::get('security.session_lifetime', 86400);
    session_set_cookie_params([
        'lifetime' => $lifetime,
        'path'     => '/',
        'domain'   => '',
        'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Load core modules
require_once INCLUDES_ROOT . DIRECTORY_SEPARATOR . 'csrf.php';
require_once INCLUDES_ROOT . DIRECTORY_SEPARATOR . 'validators.php';
require_once INCLUDES_ROOT . DIRECTORY_SEPARATOR . 'content-repository.php';
require_once INCLUDES_ROOT . DIRECTORY_SEPARATOR . 'supabase-client.php';
require_once INCLUDES_ROOT . DIRECTORY_SEPARATOR . 'mailer.php';
require_once INCLUDES_ROOT . DIRECTORY_SEPARATOR . 'lucky-draw-duplicates.php';
require_once INCLUDES_ROOT . DIRECTORY_SEPARATOR . 'turnstile.php';
require_once INCLUDES_ROOT . DIRECTORY_SEPARATOR . 'admin-auth.php';
require_once INCLUDES_ROOT . DIRECTORY_SEPARATOR . 'router.php';
