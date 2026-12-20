<?php
/**
 * Marvelous Travel Services — Administrator Authentication & Security Engine
 */

class AdminAuth {
    private const SESSION_USER_KEY = 'mts_admin_user';
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 900; // 15 minutes

    public static function check(): bool {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        return !empty($_SESSION[self::SESSION_USER_KEY]);
    }

    public static function user(): ?array {
        if (!self::check()) return null;
        return $_SESSION[self::SESSION_USER_KEY];
    }

    public static function requireAuth(): void {
        if (!self::check()) {
            header('Location: /admin-editor');
            exit;
        }
    }

    /**
     * Authenticate an admin user
     */
    public static function login(string $username, string $password): array {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ipHash = md5($clientIp . '_' . strtolower($username));
        $lockFile = TMP_ROOT . '/admin_lock_' . $ipHash . '.json';
        $now = time();

        // 1. Check brute-force lockout
        $lockData = self::getLockData($lockFile);
        if ($lockData['locked_until'] > $now) {
            $remaining = ceil(($lockData['locked_until'] - $now) / 60);
            return [
                'success' => false,
                'status' => 429,
                'message' => "Account is temporarily locked due to multiple failed login attempts. Please try again in {$remaining} minutes."
            ];
        }

        // 2. Load user records from storage/data/admin_users.json
        $users = self::getUsers();
        $matchedUser = null;
        foreach ($users as $u) {
            if (strcasecmp($u['username'], $username) === 0) {
                $matchedUser = $u;
                break;
            }
        }

        // 3. Verify user and password hash. The hash check runs even when the
        // username is unknown, so response timing does not reveal valid usernames.
        $hashToCheck = $matchedUser['password_hash'] ?? self::dummyHash();
        $passwordOk = password_verify($password, (string)$hashToCheck);
        if (!$matchedUser || !$passwordOk) {
            // Record failure
            $lockData['attempts']++;
            if ($lockData['attempts'] >= self::MAX_ATTEMPTS) {
                $lockData['locked_until'] = $now + self::LOCKOUT_SECONDS;
                $lockData['attempts'] = 0;
            }
            @file_put_contents($lockFile, json_encode($lockData));

            return [
                'success' => false,
                'status' => 401,
                'message' => 'Invalid username or password credentials.'
            ];
        }

        // 4. Success: clear lockout data, regenerate session
        if (file_exists($lockFile)) {
            @unlink($lockFile);
        }

        session_regenerate_id(true);
        $_SESSION[self::SESSION_USER_KEY] = [
            'id' => $matchedUser['id'],
            'username' => $matchedUser['username'],
            'email' => $matchedUser['email'] ?? '',
            'role' => $matchedUser['role'] ?? 'editor',
            'login_time' => date('c')
        ];

        return [
            'success' => true,
            'status' => 200,
            'message' => 'Login successful.',
            'user' => $_SESSION[self::SESSION_USER_KEY]
        ];
    }

    public static function logout(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        unset($_SESSION[self::SESSION_USER_KEY]);
        session_destroy();
    }

    /**
     * Create or update an admin user in storage/data/admin_users.json
     */
    public static function createAdmin(string $username, string $email, string $password, string $role = 'super_admin'): array {
        $dir = STORAGE_ROOT . '/data';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $file = "{$dir}/admin_users.json";
        $table = Config::get('supabase.tables.admin_users', 'admin_users');

        $users = self::getUsers();
        foreach ($users as $k => $u) {
            if (strcasecmp($u['username'], $username) === 0) {
                if (SupabaseClient::isConfigured()) {
                    $patch = [
                        'email' => trim($email),
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        'role' => $role,
                        'updated_at' => date('c'),
                    ];
                    $res = SupabaseClient::update($table, 'username', (string)$u['username'], $patch);
                    if (empty($res['success'])) {
                        return ['success' => false, 'message' => 'Could not update the admin user in Supabase.'];
                    }
                    return ['success' => true, 'action' => 'updated', 'user' => array_merge($u, $patch)];
                }
                // Update existing user
                $users[$k]['email'] = $email;
                $users[$k]['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                $users[$k]['role'] = $role;
                $users[$k]['updated_at'] = date('c');
                file_put_contents($file, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                return ['success' => true, 'action' => 'updated', 'user' => $users[$k]];
            }
        }

        // Create new user
        $newUser = [
            'username' => trim($username),
            'email' => trim($email),
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'created_at' => date('c')
        ];
        if (SupabaseClient::isConfigured()) {
            // Supabase generates the uuid id itself.
            $res = SupabaseClient::insert($table, $newUser);
            if (empty($res['success'])) {
                return ['success' => false, 'message' => 'Could not create the admin user in Supabase.'];
            }
            return ['success' => true, 'action' => 'created', 'user' => $res['data'] ?? $newUser];
        }
        $newUser['id'] = uniqid('usr_', true);
        $users[] = $newUser;
        file_put_contents($file, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return ['success' => true, 'action' => 'created', 'user' => $newUser];
    }

    public static function getUsers(): array {
        // Supabase is the source of truth when configured (needed on Vercel, where local files are read-only).
        if (SupabaseClient::isConfigured()) {
            $table = Config::get('supabase.tables.admin_users', 'admin_users');
            $res = SupabaseClient::select($table, ['select' => '*', 'limit' => 100]);
            return is_array($res['data'] ?? null) ? $res['data'] : [];
        }

        $file = STORAGE_ROOT . '/data/admin_users.json';
        if (!file_exists($file)) return [];
        $content = @file_get_contents($file);
        $data = json_decode($content, true);
        return is_array($data) ? $data : [];
    }

    /**
     * A valid bcrypt hash of a random value, used so unknown usernames cost the same time.
     */
    private static function dummyHash(): string {
        static $hash = null;
        if ($hash === null) {
            $hash = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        }
        return $hash;
    }

    private static function getLockData(string $file): array {
        if (!file_exists($file)) {
            return ['attempts' => 0, 'locked_until' => 0];
        }
        $data = json_decode(@file_get_contents($file), true);
        return is_array($data) ? $data : ['attempts' => 0, 'locked_until' => 0];
    }
}
