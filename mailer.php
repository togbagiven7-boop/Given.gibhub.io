<?php
/**
 * SkillSphere Academy - Minimal SMTP Mailer
 *
 * A small, dependency-free SMTP client so the project doesn't require
 * Composer/PHPMailer just to send a few transactional emails. Talks raw
 * SMTP over a socket, with optional STARTTLS/SSL.
 *
 * This is intentionally minimal (no attachments, no HTML multipart beyond
 * a simple HTML body) — enough for booking confirmations, certificate
 * alerts, and membership receipts.
 *
 * If SMTP is not configured (see config/mail.php), send() simply returns
 * false and logs the failure — it NEVER throws or breaks the calling page.
 */

require_once __DIR__ . '/../config/mail.php';

class SimpleSmtpMailer
{
    private string $lastError = '';

    public function send(string $toEmail, string $toName, string $subject, string $htmlBody): bool
    {
        if (!defined('SMTP_ENABLED') || !SMTP_ENABLED) {
            $this->lastError = 'SMTP is not enabled in config/mail.php';
            return false;
        }

        $socket = null;
        try {
            $transport = (SMTP_SECURE === 'ssl') ? 'ssl://' : '';
            $socket = @fsockopen($transport . SMTP_HOST, SMTP_PORT, $errno, $errstr, 10);
            if (!$socket) {
                $this->lastError = "Could not connect to SMTP host: {$errstr} ({$errno})";
                return false;
            }
            stream_set_timeout($socket, 15);

            $this->expect($socket, '220');
            $this->command($socket, 'EHLO ' . SMTP_EHLO_DOMAIN, '250');

            if (SMTP_SECURE === 'tls') {
                $this->command($socket, 'STARTTLS', '220');
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    $this->lastError = 'STARTTLS negotiation failed';
                    return false;
                }
                $this->command($socket, 'EHLO ' . SMTP_EHLO_DOMAIN, '250');
            }

            if (SMTP_USERNAME !== '') {
                $this->command($socket, 'AUTH LOGIN', '334');
                $this->command($socket, base64_encode(SMTP_USERNAME), '334');
                $this->command($socket, base64_encode(SMTP_PASSWORD), '235');
            }

            $this->command($socket, 'MAIL FROM:<' . SMTP_FROM_EMAIL . '>', '250');
            $this->command($socket, 'RCPT TO:<' . $toEmail . '>', '250');
            $this->command($socket, 'DATA', '354');

            $boundary = md5((string)microtime());
            $headers = [];
            $headers[] = 'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM_EMAIL . '>';
            $headers[] = 'To: ' . $toName . ' <' . $toEmail . '>';
            $headers[] = 'Subject: ' . $this->encodeHeader($subject);
            $headers[] = 'MIME-Version: 1.0';
            $headers[] = 'Content-Type: text/html; charset=UTF-8';
            $headers[] = 'Date: ' . date('r');

            $message = implode("\r\n", $headers) . "\r\n\r\n" . $this->escapeBody($htmlBody) . "\r\n.";
            $this->command($socket, $message, '250');

            $this->command($socket, 'QUIT', '221');
            return true;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return false;
        } finally {
            if ($socket) {
                fclose($socket);
            }
        }
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }

    private function expect($socket, string $expectedCode): string
    {
        $response = '';
        while ($line = fgets($socket, 515)) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') {
                break;
            }
        }
        if (strpos($response, $expectedCode) !== 0) {
            throw new Exception("Unexpected SMTP response (expected {$expectedCode}): {$response}");
        }
        return $response;
    }

    private function command($socket, string $cmd, string $expectedCode): string
    {
        fwrite($socket, $cmd . "\r\n");
        return $this->expect($socket, $expectedCode);
    }

    private function encodeHeader(string $value): string
    {
        // Basic UTF-8 header encoding for non-ASCII subjects
        if (preg_match('/[^\x20-\x7E]/', $value)) {
            return '=?UTF-8?B?' . base64_encode($value) . '?=';
        }
        return $value;
    }

    private function escapeBody(string $body): string
    {
        // Per RFC 5321: lines starting with "." must be escaped with an extra "."
        $lines = explode("\n", str_replace("\r\n", "\n", $body));
        foreach ($lines as &$line) {
            if (isset($line[0]) && $line[0] === '.') {
                $line = '.' . $line;
            }
        }
        return implode("\r\n", $lines);
    }
}

/**
 * Fire-and-forget helper used throughout the app. Always safe to call —
 * failures are logged via error_log and never interrupt the request.
 */
function sendAppEmail(string $toEmail, string $toName, string $subject, string $htmlBody): bool
{
    try {
        $mailer = new SimpleSmtpMailer();
        $ok = $mailer->send($toEmail, $toName, $subject, $htmlBody);
        if (!$ok) {
            error_log('SkillSphere mail failed to ' . $toEmail . ': ' . $mailer->getLastError());
        }
        return $ok;
    } catch (Throwable $e) {
        error_log('SkillSphere mail exception to ' . $toEmail . ': ' . $e->getMessage());
        return false;
    }
}

/**
 * Wraps a message body in a simple branded HTML email shell.
 */
function wrapEmailTemplate(string $title, string $bodyHtml): string
{
    return '
    <div style="font-family: Arial, sans-serif; background:#F7F4EC; padding:30px;">
      <div style="max-width:520px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #EEE8D8;">
        <div style="background:#1B2A4A;padding:24px 30px;">
          <span style="color:#fff;font-size:1.1rem;font-weight:bold;">SkillSphere <span style="color:#D4A24C;">Academy</span></span>
        </div>
        <div style="padding:30px;color:#23262B;">
          <h2 style="margin-top:0;color:#1B2A4A;">' . $title . '</h2>
          ' . $bodyHtml . '
        </div>
        <div style="padding:16px 30px;background:#F7F4EC;color:#6B7280;font-size:0.78rem;">
          SkillSphere Academy &middot; Learn. Connect. Grow.
        </div>
      </div>
    </div>';
}
