<?php
/**
 * Marvelous Travel Services — Transactional Mailer (Stub)
 * 
 * Outbound SMTP integration (PHPMailer) will be connected in Phase 3 & 4.
 */

class Mailer {
    public static function sendLuckyDrawNotification(array $entryData, ?string $attachmentTempPath = null): array {
        // Stub implementation for Phase 1
        return [
            'success' => false,
            'message' => 'Mailer not implemented yet (Phase 1 stub).'
        ];
    }

    public static function sendContactNotification(array $contactData): array {
        // Stub implementation for Phase 1
        return [
            'success' => false,
            'message' => 'Mailer not implemented yet (Phase 1 stub).'
        ];
    }
}
