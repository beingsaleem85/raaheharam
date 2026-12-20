<?php
/**
 * Marvelous Travel Services — Supabase PostgREST & Local Fallback Client
 * Provides REST operations with atomic flock-protected local JSON storage fallback.
 */

class SupabaseClient {
    private static ?string $url = null;
    private static ?string $key = null;
    private static bool $useFallback = true;
    private static ?bool $isLive = null;

    public static function init(): void {
        if (self::$url === null) {
            self::$url = rtrim(Config::get('supabase.url', ''), '/');
            self::$key = Config::get('supabase.service_key', '');
            self::$useFallback = (bool) Config::get('supabase.use_fallback', true);
        }
    }

    public static function isConfigured(): bool {
        self::init();
        return !empty(self::$url) && !empty(self::$key) 
            && !str_contains(self::$url, 'placeholder') 
            && !str_contains(self::$url, 'YOUR_SUPABASE');
    }

    /**
     * Insert a record into a table
     */
    public static function insert(string $table, array $data): array {
        self::init();

        if (!isset($data['id'])) {
            $data['id'] = self::generateUuid();
        }
        if (!isset($data['created_at'])) {
            $data['created_at'] = date('c');
        }

        if (self::isConfigured()) {
            try {
                $response = self::request('POST', "/rest/v1/{$table}", $data, ['Prefer: return=representation']);
                if ($response['status'] >= 200 && $response['status'] < 300) {
                    $resData = json_decode($response['body'], true);
                    return [
                        'success' => true,
                        'data' => is_array($resData) && isset($resData[0]) ? $resData[0] : $data,
                        'fallback_used' => false
                    ];
                }
                self::logWarning("Supabase insert to '{$table}' returned HTTP {$response['status']}: {$response['body']}");
            } catch (\Throwable $e) {
                self::logWarning("Supabase connection exception: " . $e->getMessage());
            }
        }

        if (self::$useFallback) {
            return self::fallbackInsert($table, $data);
        }

        return ['success' => false, 'error' => 'Database unreachable and fallback disabled.'];
    }

    /**
     * Update the rows where $column equals $value (PATCH). Only used when Supabase is configured.
     */
    public static function update(string $table, string $column, string $value, array $data): array {
        self::init();
        if (!self::isConfigured()) {
            return ['success' => false, 'error' => 'Supabase is not configured.'];
        }
        try {
            $path = "/rest/v1/{$table}?" . http_build_query([$column => "eq.{$value}"]);
            $response = self::request('PATCH', $path, $data, ['Prefer: return=representation']);
            if ($response['status'] >= 200 && $response['status'] < 300) {
                return ['success' => true];
            }
            self::logWarning("Supabase update to '{$table}' returned HTTP {$response['status']}");
        } catch (\Throwable $e) {
            self::logWarning("Supabase update exception: " . $e->getMessage());
        }
        return ['success' => false, 'error' => 'Supabase update failed.'];
    }

    /**
     * Select records with basic filtering
     */
    public static function select(string $table, array $params = []): array {
        self::init();

        if (self::isConfigured()) {
            try {
                $queryString = !empty($params) ? '?' . http_build_query($params) : '';
                $response = self::request('GET', "/rest/v1/{$table}{$queryString}");
                if ($response['status'] >= 200 && $response['status'] < 300) {
                    return [
                        'success' => true,
                        'data' => json_decode($response['body'], true) ?: [],
                        'fallback_used' => false
                    ];
                }
            } catch (\Throwable $e) {
                self::logWarning("Supabase select exception on '{$table}': " . $e->getMessage());
            }
        }

        if (self::$useFallback) {
            return self::fallbackSelect($table, $params);
        }

        return ['success' => false, 'data' => []];
    }

    /**
     * Specific helper: Insert contact message
     */
    public static function insertContact(array $data): array {
        $table = Config::get('supabase.tables.contact', 'contact_messages');
        return self::insert($table, $data);
    }

    /**
     * Specific helper: Insert lucky draw entry
     */
    public static function insertLuckyDraw(array $data): array {
        $table = Config::get('supabase.tables.lucky_draw', 'lucky_draw_entries');
        return self::insert($table, $data);
    }

    /**
     * Check if duplicate exists by field and value
     */
    public static function checkDuplicate(string $table, string $field, string $value): bool {
        $res = self::select($table, [$field => "eq.{$value}", 'limit' => 1]);
        if (!empty($res['data'])) {
            return true;
        }
        return false;
    }

    /**
     * Local JSON fallback: Insert with flock
     */
    private static function fallbackInsert(string $table, array $row): array {
        $dir = STORAGE_ROOT . '/data';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $file = "{$dir}/{$table}.json";

        $fp = fopen($file, 'c+');
        if (!$fp) {
            return ['success' => false, 'error' => "Cannot open local storage table: {$table}"];
        }

        if (flock($fp, LOCK_EX)) {
            $size = filesize($file);
            $content = $size > 0 ? fread($fp, $size) : '';
            $rows = !empty($content) ? json_decode($content, true) : [];
            if (!is_array($rows)) $rows = [];

            $rows[] = $row;

            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            fflush($fp);
            flock($fp, LOCK_UN);
            fclose($fp);

            return [
                'success' => true,
                'data' => $row,
                'fallback_used' => true
            ];
        }

        fclose($fp);
        return ['success' => false, 'error' => 'Could not acquire file lock for local table.'];
    }

    /**
     * Local JSON fallback: Select with optional simple filters
     */
    private static function fallbackSelect(string $table, array $params = []): array {
        $file = STORAGE_ROOT . "/data/{$table}.json";
        if (!file_exists($file)) {
            return ['success' => true, 'data' => [], 'fallback_used' => true];
        }

        $content = file_get_contents($file);
        $rows = json_decode($content, true);
        if (!is_array($rows)) $rows = [];

        // Simple filtering
        foreach ($params as $k => $v) {
            if ($k === 'limit' || $k === 'order') continue;
            if (is_string($v) && str_starts_with($v, 'eq.')) {
                $targetVal = substr($v, 3);
                $rows = array_values(array_filter($rows, fn($r) => isset($r[$k]) && (string)$r[$k] === $targetVal));
            }
        }

        if (isset($params['limit']) && is_numeric($params['limit'])) {
            $rows = array_slice($rows, 0, (int)$params['limit']);
        }

        return ['success' => true, 'data' => $rows, 'fallback_used' => true];
    }

    /**
     * Execute HTTP request to PostgREST
     */
    private static function request(string $method, string $path, ?array $payload = null, array $extraHeaders = []): array {
        $url = self::$url . $path;
        $headers = array_merge([
            "apikey: " . self::$key,
            "Authorization: Bearer " . self::$key,
            "Content-Type: application/json"
        ], $extraHeaders);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => true
        ]);

        if ($payload !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        }

        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new \RuntimeException("cURL error: {$err}");
        }

        return ['status' => $status, 'body' => $body];
    }

    private static function generateUuid(): string {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40); // UUID version 4
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80); // RFC 4122 variant
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    private static function logWarning(string $message): void {
        $logDir = STORAGE_ROOT . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $line = "[" . date('Y-m-d H:i:s') . "] " . $message . "\n";
        @file_put_contents("{$logDir}/database.log", $line, FILE_APPEND);
    }
}
