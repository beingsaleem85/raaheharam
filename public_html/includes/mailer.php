<?php
/**
 * Marvelous Travel Services — Outbound Mailer Service
 * Supports 'log' driver (storage/mail-outbox/) and direct socket 'smtp' driver.
 */

class Mailer {
    /**
     * Send an email with HTML & plain text parts, plus optional attachment.
     *
     * @param string $to Recipient email address
     * @param string $subject Subject line
     * @param string $htmlContent HTML body
     * @param string $textContent Plain text fallback
     * @param string|null $attachmentPath Absolute filesystem path of attachment (optional)
     * @param string|null $attachmentName Display name of attachment
     * @return array ['success' => bool, 'message' => string, 'file' => string|null]
     */
    public static function send(
        string $to,
        string $subject,
        string $htmlContent,
        string $textContent = '',
        ?string $attachmentPath = null,
        ?string $attachmentName = null
    ): array {
        $driver = Config::get('mail.driver', 'log');
        $fromEmail = Config::get('mail.from_email', 'no-reply@marveloustravelservices.com');
        $fromName = Config::get('mail.from_name', 'Marvelous Travel Services');
        $prefix = Config::get('mail.subject_prefix', '[MTS]');

        $fullSubject = trim("{$prefix} {$subject}");

        if (empty($textContent)) {
            $textContent = strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $htmlContent));
        }

        // If driver is log or in local dev without real smtp credentials
        $smtpHost = Config::get('smtp.host', '');
        $isPlaceholderHost = empty($smtpHost) || str_contains($smtpHost, 'example.com') || str_contains($smtpHost, 'placeholder');

        if ($driver === 'log' || $isPlaceholderHost) {
            return self::writeToOutbox($to, $fullSubject, $htmlContent, $textContent, $fromEmail, $fromName, $attachmentPath, $attachmentName);
        }

        // Attempt SMTP delivery
        try {
            $result = self::sendViaSmtp($to, $fullSubject, $htmlContent, $textContent, $fromEmail, $fromName, $attachmentPath, $attachmentName);
            return $result;
        } catch (\Throwable $e) {
            // Log error and fallback to outbox
            error_log("Mailer SMTP Exception: " . $e->getMessage());
            $outbox = self::writeToOutbox($to, $fullSubject, $htmlContent, $textContent, $fromEmail, $fromName, $attachmentPath, $attachmentName);
            return [
                'success' => true,
                'message' => 'SMTP failed; message archived to mail-outbox: ' . $e->getMessage(),
                'file' => $outbox['file'] ?? null
            ];
        }
    }

    /**
     * Send Contact Inquiry Notification to Admin and Confirmation to User
     */
    public static function sendContactNotification(array $contactData): array {
        $adminEmail = Config::get('mail.to_email', 'inquiries@marveloustravelservices.com');
        $siteName = Config::get('site.site_name', 'Marvelous Travel Services');

        $name = htmlspecialchars($contactData['full_name'] ?? 'Visitor', ENT_QUOTES, 'UTF-8');
        $email = htmlspecialchars($contactData['email'] ?? '', ENT_QUOTES, 'UTF-8');
        $phone = htmlspecialchars($contactData['phone'] ?? 'Not provided', ENT_QUOTES, 'UTF-8');
        $subject = htmlspecialchars($contactData['subject'] ?? 'New Inquiry', ENT_QUOTES, 'UTF-8');
        $message = nl2br(htmlspecialchars($contactData['message'] ?? '', ENT_QUOTES, 'UTF-8'));
        $date = date('Y-m-d H:i:s T');

        $html = <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #1E293B; background: #F8FAFC; margin: 0; padding: 20px;">
  <div style="max-width: 600px; margin: 0 auto; background: #FFFFFF; border-radius: 8px; border: 1px solid #E2E8F0; overflow: hidden;">
    <div style="background: #061D2F; padding: 20px; text-align: center; color: #FFFFFF;">
      <h2 style="margin: 0; color: #FFFFFF; font-size: 20px;">{$siteName}</h2>
      <p style="margin: 5px 0 0 0; color: #94A3B8; font-size: 13px;">New Contact Form Inquiry</p>
    </div>
    <div style="padding: 24px;">
      <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
        <tr><td style="padding: 8px 0; color: #64748B; width: 120px;"><strong>From:</strong></td><td style="padding: 8px 0;">{$name}</td></tr>
        <tr><td style="padding: 8px 0; color: #64748B;"><strong>Email:</strong></td><td style="padding: 8px 0;"><a href="mailto:{$email}">{$email}</a></td></tr>
        <tr><td style="padding: 8px 0; color: #64748B;"><strong>Phone:</strong></td><td style="padding: 8px 0;">{$phone}</td></tr>
        <tr><td style="padding: 8px 0; color: #64748B;"><strong>Subject:</strong></td><td style="padding: 8px 0;">{$subject}</td></tr>
        <tr><td style="padding: 8px 0; color: #64748B;"><strong>Date:</strong></td><td style="padding: 8px 0;">{$date}</td></tr>
      </table>
      <div style="background: #F1F5F9; border-left: 4px solid #0284C7; padding: 16px; border-radius: 4px;">
        <h4 style="margin: 0 0 8px 0; color: #0F172A;">Inquiry Message:</h4>
        <p style="margin: 0; white-space: pre-wrap; font-size: 14px;">{$message}</p>
      </div>
    </div>
    <div style="background: #F8FAFC; padding: 14px 24px; text-align: center; border-top: 1px solid #E2E8F0; font-size: 12px; color: #64748B;">
      This message was submitted via {$siteName} Contact Form.
    </div>
  </div>
</body>
</html>
HTML;

        return self::send($adminEmail, "New Inquiry: {$subject}", $html);
    }

    /**
     * Send Lucky Draw Entry Confirmation and Admin Alert with Screenshot attachment
     */
    public static function sendLuckyDrawNotification(array $entryData, ?string $attachmentTempPath = null): array {
        $adminEmail = Config::get('mail.to_email', 'inquiries@marveloustravelservices.com');
        $siteName = Config::get('site.site_name', 'Marvelous Travel Services');

        $entryCode = htmlspecialchars($entryData['entry_code'] ?? 'PENDING', ENT_QUOTES, 'UTF-8');
        $name = htmlspecialchars($entryData['full_name'] ?? '', ENT_QUOTES, 'UTF-8');
        $email = htmlspecialchars($entryData['email'] ?? '', ENT_QUOTES, 'UTF-8');
        $phone = htmlspecialchars($entryData['phone'] ?? '', ENT_QUOTES, 'UTF-8');
        $cnic = htmlspecialchars($entryData['cnic_or_passport'] ?? '', ENT_QUOTES, 'UTF-8');
        $address = htmlspecialchars($entryData['mailing_address'] ?? '', ENT_QUOTES, 'UTF-8');
        $date = date('Y-m-d H:i:s T');

        $html = <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #1E293B; background: #F8FAFC; margin: 0; padding: 20px;">
  <div style="max-width: 600px; margin: 0 auto; background: #FFFFFF; border-radius: 8px; border: 1px solid #E2E8F0; overflow: hidden;">
    <div style="background: #061D2F; padding: 20px; text-align: center; color: #FFFFFF;">
      <h2 style="margin: 0; color: #FFFFFF; font-size: 20px;">{$siteName}</h2>
      <p style="margin: 5px 0 0 0; color: #F59E0B; font-weight: bold; font-size: 14px;">Umrah Lucky Draw Entry: {$entryCode}</p>
    </div>
    <div style="padding: 24px;">
      <p style="margin: 0 0 16px 0; font-size: 15px;">A new Lucky Draw participant submission has been received and logged.</p>
      <table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
        <tr><td style="padding: 8px 0; color: #64748B; width: 140px;"><strong>Entry Code:</strong></td><td style="padding: 8px 0;"><span style="background: #FEF3C7; color: #92400E; padding: 2px 8px; border-radius: 4px; font-weight: bold;">{$entryCode}</span></td></tr>
        <tr><td style="padding: 8px 0; color: #64748B;"><strong>Participant:</strong></td><td style="padding: 8px 0;">{$name}</td></tr>
        <tr><td style="padding: 8px 0; color: #64748B;"><strong>Phone:</strong></td><td style="padding: 8px 0;">{$phone}</td></tr>
        <tr><td style="padding: 8px 0; color: #64748B;"><strong>Email:</strong></td><td style="padding: 8px 0;">{$email}</td></tr>
        <tr><td style="padding: 8px 0; color: #64748B;"><strong>CNIC/Passport:</strong></td><td style="padding: 8px 0;">{$cnic}</td></tr>
        <tr><td style="padding: 8px 0; color: #64748B;"><strong>Mailing Address:</strong></td><td style="padding: 8px 0;">{$address}</td></tr>
        <tr><td style="padding: 8px 0; color: #64748B;"><strong>Submission Date:</strong></td><td style="padding: 8px 0;">{$date}</td></tr>
      </table>
      <p style="font-size: 13px; color: #64748B; margin: 0;">Payment receipt screenshot is attached to this email. It has been immediately purged from server storage.</p>
    </div>
    <div style="background: #F8FAFC; padding: 14px 24px; text-align: center; border-top: 1px solid #E2E8F0; font-size: 12px; color: #64748B;">
      MTS Verification Engine &bull; Automated Entry Receipt
    </div>
  </div>
</body>
</html>
HTML;

        $attachName = $attachmentTempPath ? "payment-receipt-{$entryCode}." . pathinfo($attachmentTempPath, PATHINFO_EXTENSION) : null;
        return self::send($adminEmail, "Lucky Draw Entry: {$entryCode} - {$name}", $html, '', $attachmentTempPath, $attachName);
    }

    /**
     * Write email to storage/mail-outbox for audit, debugging, and offline dev
     */
    private static function writeToOutbox(
        string $to,
        string $subject,
        string $html,
        string $text,
        string $fromEmail,
        string $fromName,
        ?string $attachmentPath = null,
        ?string $attachmentName = null
    ): array {
        $outboxDir = dirname(__DIR__) . '/storage/mail-outbox';
        if (!is_dir($outboxDir)) {
            @mkdir($outboxDir, 0755, true);
        }

        $timestamp = date('Ymd_His');
        $slug = preg_replace('/[^a-z0-9_-]/i', '-', substr($subject, 0, 30));
        $baseName = "{$timestamp}_{$slug}_" . uniqid();

        $meta = [
            'to' => $to,
            'subject' => $subject,
            'from_email' => $fromEmail,
            'from_name' => $fromName,
            'sent_at' => date('c'),
            'has_attachment' => !empty($attachmentPath),
            'attachment_name' => $attachmentName,
            'attachment_size' => ($attachmentPath && file_exists($attachmentPath)) ? filesize($attachmentPath) : 0,
        ];

        file_put_contents("{$outboxDir}/{$baseName}.json", json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        file_put_contents("{$outboxDir}/{$baseName}.html", $html);

        return [
            'success' => true,
            'message' => 'Email delivered to local outbox.',
            'file' => "{$outboxDir}/{$baseName}.html"
        ];
    }

    /**
     * Send email directly via socket SMTP
     */
    private static function sendViaSmtp(
        string $to,
        string $subject,
        string $html,
        string $text,
        string $fromEmail,
        string $fromName,
        ?string $attachmentPath = null,
        ?string $attachmentName = null
    ): array {
        $host = Config::get('smtp.host');
        $port = (int)Config::get('smtp.port', 587);
        $user = Config::get('smtp.username');
        $pass = Config::get('smtp.password');
        $encryption = Config::get('smtp.encryption', 'tls');

        $socketHost = ($encryption === 'ssl') ? "ssl://{$host}" : $host;
        $timeout = 10;
        
        $socket = @fsockopen($socketHost, $port, $errno, $errstr, $timeout);
        if (!$socket) {
            throw new \RuntimeException("Could not connect to SMTP {$host}:{$port} - {$errstr} ({$errno})");
        }

        self::expectSmtpResponse($socket, [220]);
        self::writeSmtpCommand($socket, "EHLO " . gethostname());
        self::expectSmtpResponse($socket, [250]);

        if ($encryption === 'tls') {
            self::writeSmtpCommand($socket, "STARTTLS");
            self::expectSmtpResponse($socket, [220]);
            stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            self::writeSmtpCommand($socket, "EHLO " . gethostname());
            self::expectSmtpResponse($socket, [250]);
        }

        if (!empty($user) && !empty($pass)) {
            self::writeSmtpCommand($socket, "AUTH LOGIN");
            self::expectSmtpResponse($socket, [334]);
            self::writeSmtpCommand($socket, base64_encode($user));
            self::expectSmtpResponse($socket, [334]);
            self::writeSmtpCommand($socket, base64_encode($pass));
            self::expectSmtpResponse($socket, [235]);
        }

        self::writeSmtpCommand($socket, "MAIL FROM:<{$fromEmail}>");
        self::expectSmtpResponse($socket, [250]);

        self::writeSmtpCommand($socket, "RCPT TO:<{$to}>");
        self::expectSmtpResponse($socket, [250]);

        self::writeSmtpCommand($socket, "DATA");
        self::expectSmtpResponse($socket, [354]);

        $boundary = "----=_Part_" . md5(uniqid()) . "_" . time();
        $altBoundary = "----=_Alt_" . md5(uniqid()) . "_" . time();

        $headers = [];
        $headers[] = "Date: " . date('r');
        $headers[] = "From: {$fromName} <{$fromEmail}>";
        $headers[] = "To: <{$to}>";
        $headers[] = "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=";
        $headers[] = "MIME-Version: 1.0";

        if ($attachmentPath && file_exists($attachmentPath)) {
            $headers[] = "Content-Type: multipart/mixed; boundary=\"{$boundary}\"";
            $body = "--{$boundary}\r\n";
            $body .= "Content-Type: multipart/alternative; boundary=\"{$altBoundary}\"\r\n\r\n";
            
            $body .= "--{$altBoundary}\r\n";
            $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $body .= chunk_split(base64_encode($text)) . "\r\n";

            $body .= "--{$altBoundary}\r\n";
            $body .= "Content-Type: text/html; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $body .= chunk_split(base64_encode($html)) . "\r\n";
            $body .= "--{$altBoundary}--\r\n\r\n";

            // Attachment part
            $mime = mime_content_type($attachmentPath) ?: 'application/octet-stream';
            $fileName = $attachmentName ?: basename($attachmentPath);
            $fileData = chunk_split(base64_encode(file_get_contents($attachmentPath)));

            $body .= "--{$boundary}\r\n";
            $body .= "Content-Type: {$mime}; name=\"{$fileName}\"\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n";
            $body .= "Content-Disposition: attachment; filename=\"{$fileName}\"\r\n\r\n";
            $body .= $fileData . "\r\n";
            $body .= "--{$boundary}--\r\n";
        } else {
            $headers[] = "Content-Type: multipart/alternative; boundary=\"{$altBoundary}\"";
            $body = "--{$altBoundary}\r\n";
            $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $body .= chunk_split(base64_encode($text)) . "\r\n";

            $body .= "--{$altBoundary}\r\n";
            $body .= "Content-Type: text/html; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $body .= chunk_split(base64_encode($html)) . "\r\n";
            $body .= "--{$altBoundary}--\r\n";
        }

        $rawMessage = implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.\r\n";
        fwrite($socket, $rawMessage);
        self::expectSmtpResponse($socket, [250]);

        self::writeSmtpCommand($socket, "QUIT");
        fclose($socket);

        return [
            'success' => true,
            'message' => 'Email sent successfully via SMTP.'
        ];
    }

    private static function writeSmtpCommand($socket, string $cmd): void {
        fwrite($socket, $cmd . "\r\n");
    }

    private static function expectSmtpResponse($socket, array $expectedCodes): string {
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        $code = (int)substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new \RuntimeException("SMTP error ({$code}): {$response}");
        }
        return $response;
    }
}
