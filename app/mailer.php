<?php
/** SMTP mail delivery via bundled PHPMailer (no Composer required). */

require_once dirname(__DIR__) . '/lib/PHPMailer/Exception.php';
require_once dirname(__DIR__) . '/lib/PHPMailer/PHPMailer.php';
require_once dirname(__DIR__) . '/lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

function mailer_configured(array $config): bool {
    return trim((string)($config['smtp']['host'] ?? '')) !== '';
}

/**
 * Send one email through SMTP. Throws on failure.
 * $message keys: to, subject, text, html, headers (assoc), attachments ([filename, content, contentType]).
 */
function send_email(array $config, array $message): void {
    if (!mailer_configured($config)) throw new RuntimeException('SMTP is not configured');
    $smtp = $config['smtp'];
    $mail = new PHPMailer(true);
    try {
        $mail->CharSet = 'UTF-8';
        $mail->isSMTP();
        $mail->Host = (string)$smtp['host'];
        $mail->Port = (int)$smtp['port'];
        $mail->Timeout = (int)($smtp['timeout'] ?? 15);
        $secure = strtolower((string)($smtp['secure'] ?? 'tls'));
        if ($secure === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($secure === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }
        if (!empty($smtp['user'])) {
            $mail->SMTPAuth = true;
            $mail->Username = (string)$smtp['user'];
            $mail->Password = (string)$smtp['pass'];
        } else {
            $mail->SMTPAuth = false;
        }
        $fromEmail = (string)($smtp['from_email'] ?? 'no-reply@caringdoc.ae');
        $fromName = (string)($smtp['from_name'] ?? ($config['clinic']['name'] ?? 'Caring Doc'));
        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress((string)$message['to']);
        $headers = $message['headers'] ?? [];
        if (!empty($headers['Reply-To'])) {
            $reply = (string)$headers['Reply-To'];
            $mail->addReplyTo($reply);
            unset($headers['Reply-To']);
        }
        foreach ($headers as $name => $value) {
            if ($value !== '' && $value !== null && preg_match('/^[A-Za-z0-9-]+$/', (string)$name)) {
                $mail->addCustomHeader((string)$name, (string)$value);
            }
        }
        $mail->Subject = (string)$message['subject'];
        $html = $message['html'] ?? '';
        $mail->isHTML($html !== '');
        if ($html !== '') $mail->Body = $html;
        $mail->AltBody = (string)($message['text'] ?? strip_tags((string)$html));
        foreach (($message['attachments'] ?? []) as $att) {
            if (!empty($att['filename']) && isset($att['content'])) {
                $mail->addStringAttachment($att['content'], $att['filename'], PHPMailer::ENCODING_BASE64, $att['contentType'] ?? 'application/octet-stream');
            }
        }
        $mail->send();
    } catch (PHPMailerException $e) {
        throw new RuntimeException($mail->ErrorInfo ?: $e->getMessage());
    }
}
