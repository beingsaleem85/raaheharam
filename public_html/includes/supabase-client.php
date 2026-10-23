<?php
/**
 * Marvelous Travel Services — Supabase PostgREST Client (Stub)
 * 
 * Tables will be created in Phase 7 upon explicit user confirmation.
 * During Phase 1-6, the application operates on the local ContentRepository layer.
 */

class SupabaseClient {
    private static ?string $url = null;
    private static ?string $key = null;
    private static bool $useFallback = true;

    public static function init(): void {
        self::$url = Config::get('supabase.url');
        self::$key = Config::get('supabase.service_key');
        self::$useFallback = (bool) Config::get('supabase.use_fallback', true);
    }

    public static function isConfigured(): bool {
        self::init();
        return !empty(self::$url) && !empty(self::$key) && strpos(self::$url, 'placeholder') === false;
    }

    public static function insertEntry(array $data): array {
        // Stub implementation for Phase 1
        return [
            'success' => false,
            'message' => 'Supabase storage is not configured yet (Phase 1 stub). Local fallback active.',
            'fallback_used' => true
        ];
    }

    public static function insertContact(array $data): array {
        // Stub implementation for Phase 1
        return [
            'success' => false,
            'message' => 'Supabase storage is not configured yet (Phase 1 stub). Local fallback active.',
            'fallback_used' => true
        ];
    }
}
