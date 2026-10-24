<?php
/**
 * Marvelous Travel Services — Front Controller
 */

// CLI-server routing handler (emulating Apache rewrite & security rules locally)
if (php_sapi_name() === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $realFile = __DIR__ . $path;

    // Block protected directories and file extensions (mirroring .htaccess)
    if (preg_match('#^/(storage|includes|templates|config|tools|docs|backups|\.git)#i', $path) || preg_match('#\.(json|md|sql|log|bak|env)$#i', $path)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo "403 Forbidden: Direct access to this resource is prohibited.";
        exit;
    }

    // If static file exists, let built-in server serve it directly
    if ($path !== '/' && is_file($realFile)) {
        return false;
    }
}

require_once __DIR__ . '/includes/bootstrap.php';

// Dispatch current request through router
Router::dispatch();
