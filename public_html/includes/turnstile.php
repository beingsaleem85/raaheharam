<?php
/**
 * Marvelous Travel Services — Cloudflare Turnstile hook (Phase 4, spec item 5).
 *
 * Off by default. It turns on only when security.captcha_enabled is true AND both
 * keys are set in config/config.php. The secret key is used on the server only
 * and is never sent to the browser or written to logs.
 */
class Turnstile {

    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public static function siteKey(): string {
        return (string)Config::get('security.turnstile_site_key', '');
    }

    private static function secretKey(): string {
        return (string)Config::get('security.turnstile_secret_key', '');
    }

    public static function enabled(): bool {
        return (bool)Config::get('security.captcha_enabled', false)
            && self::siteKey() !== ''
            && self::secretKey() !== '';
    }

    /**
     * Verifies a token with Cloudflare. Fails closed: any error means "not verified".
     */
    public static function verify(string $token, string $clientIp): bool {
        if ($token === '' || !self::enabled() || !function_exists('curl_init')) {
            return false;
        }

        $ch = curl_init(self::VERIFY_URL);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => [
                'secret'   => self::secretKey(),
                'response' => $token,
                'remoteip' => $clientIp,
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
        ]);
        $body = curl_exec($ch);
        curl_close($ch);

        if (!is_string($body)) {
            return false;
        }
        $data = json_decode($body, true);
        return is_array($data) && !empty($data['success']);
    }
}
