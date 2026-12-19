<?php
/**
 * Marvelous Travel Services — Central Validation Rules & Engine
 */

class Validators {

    /**
     * Returns canonical definition of validation rules for forms
     * Can be exported to JSON for frontend validation sync
     */
    public static function getLuckyDrawRules(): array {
        return [
            'full_name' => [
                'required' => true,
                'min_length' => 3,
                'max_length' => 120,
                'pattern' => "^[a-zA-Z\\s\\.]+$",
                'message' => 'Full name must be at least 3 characters and contain only letters, spaces, or dots.'
            ],
            'phone' => [
                'required' => true,
                'pattern' => "^(03[0-9]{9}|\\+923[0-9]{9})$",
                'message' => 'Please enter a valid Pakistani mobile number (03XXXXXXXXX or +923XXXXXXXXX).'
            ],
            'email' => [
                'required' => true,
                'type' => 'email',
                'message' => 'Please enter a valid email address.'
            ],
            'cnic_or_passport' => [
                'required' => true,
                'pattern' => "^([0-9]{5}-?[0-9]{7}-?[0-9]|[A-Z0-9]{6,9})$",
                'message' => 'Please provide a valid 13-digit CNIC (with or without dashes) or Passport number (6-9 characters).'
            ],
            'mailing_address' => [
                'required' => true,
                'min_length' => 10,
                'max_length' => 500,
                'message' => 'Mailing address must be at least 10 characters long.'
            ],
            'payment_screenshot' => [
                'required' => true,
                'max_size_bytes' => 1048576, // 1 MB
                'allowed_types' => ['image/png', 'image/jpeg', 'image/jpg', 'application/pdf'],
                'message' => 'Payment receipt must be a PNG, JPG, or PDF file not exceeding 1 MB.'
            ]
        ];
    }

    public static function getContactRules(): array {
        return [
            'full_name' => [
                'required' => true,
                'min_length' => 3,
                'message' => 'Full name is required (min 3 characters).'
            ],
            'email' => [
                'required' => true,
                'type' => 'email',
                'message' => 'Valid email address is required.'
            ],
            'phone' => [
                'required' => false,
                'pattern' => "^(03[0-9]{9}|\\+923[0-9]{9})?$",
                'message' => 'Please enter a valid phone number or leave blank.'
            ],
            'subject' => [
                'required' => true,
                'min_length' => 3,
                'message' => 'Subject is required.'
            ],
            'message' => [
                'required' => true,
                'min_length' => 10,
                'message' => 'Message must be at least 10 characters long.'
            ]
        ];
    }

    public static function validateFullName(string $name): bool {
        $name = trim($name);
        return (strlen($name) >= 3 && preg_match('/^[a-zA-Z\s\.]+$/u', $name));
    }

    public static function validatePhone(string $phone): bool {
        $phone = preg_replace('/\s+/', '', $phone);
        return (bool) preg_match('/^(03\d{9}|\+923\d{9})$/', $phone);
    }

    public static function validateEmail(string $email): bool {
        return (bool) filter_var(trim($email), FILTER_VALIDATE_EMAIL);
    }

    public static function validateCnicOrPassport(string $value): bool {
        $clean = trim($value);
        // CNIC: 13 digits with or without dashes
        if (preg_match('/^\d{5}-?\d{7}-?\d$/', $clean)) {
            return true;
        }
        // Passport: 6 to 9 alphanumeric
        if (preg_match('/^[A-Za-z0-9]{6,9}$/', $clean)) {
            return true;
        }
        return false;
    }

    public static function validateMailingAddress(string $address): bool {
        return strlen(trim($address)) >= 10;
    }

    /**
     * Scheme allowlist for user/admin-supplied URLs (links, hrefs, src).
     * Browsers ignore ASCII tabs/newlines/spaces/control chars inside a scheme
     * ("java&#9;script:" is still javascript:), so strip them before checking.
     * Relative URLs and fragments are allowed; any other scheme is rejected.
     */
    public static function isSafeUrl(string $url): bool {
        $normalized = strtolower((string) preg_replace('/[\x00-\x20\x7F]+/', '', $url));
        if ($normalized === '') {
            return false;
        }
        // Anything with a colon before the first '/' or '?' is treated as a scheme,
        // so malformed schemes such as "java&#9;script:" are rejected rather than assumed relative.
        if (preg_match('/^([^\/?]*):/', $normalized, $m)) {
            return in_array($m[1], ['http', 'https', 'mailto', 'tel'], true);
        }
        return true; // relative path, fragment, or protocol-relative URL
    }

    /**
     * Escaped href value: unsafe schemes are replaced with '#'.
     */
    public static function safeHref(string $url): string {
        $clean = self::isSafeUrl($url) ? $url : '#';
        return htmlspecialchars($clean, ENT_QUOTES, 'UTF-8');
    }
}
