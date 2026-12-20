<?php
/**
 * Marvelous Travel Services — Lucky Draw duplicate detection (Phase 4, spec item 5).
 *
 * An entry is a possible duplicate when its CNIC/passport matches an earlier entry,
 * or when its phone AND email both match one. Values are normalised first, so
 * "03001234567", "+92 300 1234567" and "0300-1234567" are treated as the same number.
 *
 * Policy (Config lucky_draw.duplicate_policy):
 *   warn  (default) allow the entry and flag it for the admin team
 *   block reject the entry with a 409 response
 *   allow no check at all
 */
class LuckyDrawDuplicates {

    public static function normalizeCnic(string $value): string {
        return strtoupper((string)preg_replace('/[\s\-]/', '', $value));
    }

    public static function normalizePhone(string $value): string {
        $digits = (string)preg_replace('/\D/', '', $value);
        // Convert +92 / 0092 country-code form to the local 0XXXXXXXXXX form.
        if (strlen($digits) === 12 && strpos($digits, '92') === 0) {
            $digits = '0' . substr($digits, 2);
        }
        return $digits;
    }

    public static function normalizeEmail(string $value): string {
        return strtolower(trim($value));
    }

    /**
     * Returns the entry codes of earlier entries that match the candidate.
     *
     * @param array $candidate Entry fields: cnic_or_passport, phone, email
     * @param array $existing  Earlier entry rows
     * @return string[]
     */
    public static function find(array $candidate, array $existing): array {
        $cnic  = self::normalizeCnic((string)($candidate['cnic_or_passport'] ?? ''));
        $phone = self::normalizePhone((string)($candidate['phone'] ?? ''));
        $email = self::normalizeEmail((string)($candidate['email'] ?? ''));

        $matches = [];
        foreach ($existing as $row) {
            if (!is_array($row)) {
                continue;
            }
            $sameCnic = $cnic !== ''
                && self::normalizeCnic((string)($row['cnic_or_passport'] ?? '')) === $cnic;
            $samePhoneAndEmail = $phone !== '' && $email !== ''
                && self::normalizePhone((string)($row['phone'] ?? '')) === $phone
                && self::normalizeEmail((string)($row['email'] ?? '')) === $email;

            if (($sameCnic || $samePhoneAndEmail) && !empty($row['entry_code'])) {
                $matches[] = (string)$row['entry_code'];
            }
        }
        return array_values(array_unique($matches));
    }

    /**
     * Earlier entries from Supabase when it is configured, otherwise the local JSON fallback.
     */
    public static function loadExisting(): array {
        if (SupabaseClient::isConfigured()) {
            $table = Config::get('supabase.tables.lucky_draw', 'lucky_draw_entries');
            $res = SupabaseClient::select($table, ['limit' => 5000]);
            return is_array($res['data'] ?? null) ? $res['data'] : [];
        }

        $file = STORAGE_ROOT . '/data/lucky_draw_entries.json';
        if (!is_file($file)) {
            return [];
        }
        $rows = json_decode((string)@file_get_contents($file), true);
        return is_array($rows) ? $rows : [];
    }

    public static function policy(): string {
        $policy = strtolower((string)Config::get('lucky_draw.duplicate_policy', 'warn'));
        return in_array($policy, ['warn', 'block', 'allow'], true) ? $policy : 'warn';
    }
}
