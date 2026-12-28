<?php
/** Email/webhook notifications + outbox delivery queue. */

require_once __DIR__ . '/mailer.php';

const CD_MODE_LABELS = ['in_clinic' => 'In-clinic visit', 'telehealth' => 'Telehealth video consultation'];
const CD_PATIENT_LABELS = ['new' => 'New patient', 'existing' => 'Existing patient'];
const CD_CONTACT_LABELS = ['whatsapp' => 'WhatsApp', 'email' => 'Email', 'phone' => 'Phone call'];
const CD_SUBJECT_LABELS = [
    'general' => 'General enquiry', 'appointments' => 'Appointments & services', 'billing' => 'Fees & insurance',
    'follow-up' => 'Existing patient follow-up', 'feedback' => 'Feedback or compliment', 'other' => 'Something else',
];

/* -------------------------------------------------------------------------- */
/* Outbox enqueue helpers                                                     */
/* -------------------------------------------------------------------------- */

function enqueue_email(PDO $pdo, array $opts): int {
    $headers = $opts['headers'] ?? [];
    if (!empty($opts['replyTo'])) $headers['Reply-To'] = $opts['replyTo'];
    $stmt = $pdo->prepare("INSERT INTO outbox (channel, type, recipient, subject, body_text, body_html, headers_json, attachments_json, status, attempts, related_type, related_id, created_at) VALUES ('email', ?, ?, ?, ?, ?, ?, ?, 'pending', 0, ?, ?, ?)");
    $stmt->execute([
        $opts['type'], $opts['to'], $opts['subject'], $opts['text'] ?? null, $opts['html'] ?? null,
        $headers ? json_encode($headers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        !empty($opts['attachments']) ? json_encode($opts['attachments'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
        $opts['relatedType'] ?? null, $opts['relatedId'] ?? null, now_iso(),
    ]);
    return (int)$pdo->lastInsertId();
}

function enqueue_webhook(PDO $pdo, array $opts): ?int {
    if (empty($opts['url'])) return null;
    $stmt = $pdo->prepare("INSERT INTO outbox (channel, type, recipient, subject, body_text, status, attempts, related_type, related_id, created_at) VALUES ('webhook', ?, ?, ?, ?, 'pending', 0, ?, ?, ?)");
    $stmt->execute([
        $opts['type'], $opts['url'], $opts['type'], json_encode($opts['payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        $opts['relatedType'] ?? null, $opts['relatedId'] ?? null, now_iso(),
    ]);
    return (int)$pdo->lastInsertId();
}

/* -------------------------------------------------------------------------- */
/* Email templates                                                            */
/* -------------------------------------------------------------------------- */

function email_layout(array $o, ?array $config = null): string {
    $clinic = ($config['clinic'] ?? []);
    $clinicName = (string)($clinic['name'] ?? 'Caring Doc');
    $clinicAddress = cd_clinic_address_inline($clinic);
    $rows = '';
    foreach (($o['rows'] ?? []) as [$label, $value]) {
        $rows .= '<tr><td style="padding:8px 12px 8px 0;color:#5d6e69;white-space:nowrap;vertical-align:top;">' . e($label) . '</td><td style="padding:8px 0;font-weight:700;vertical-align:top;color:#142f2a;">' . e($value) . '</td></tr>';
    }
    $rowsHtml = $rows !== '' ? '<table role="presentation" style="width:100%;border-collapse:collapse;margin:18px 0 22px;font-size:14px;line-height:1.6;color:#142f2a;">' . $rows . '</table>' : '';
    $paragraphsHtml = '';
    foreach (($o['paragraphs'] ?? []) as $p) {
        $paragraphsHtml .= '<p style="margin:0 0 12px;font-size:15px;line-height:1.7;color:#2f4640;">' . $p . '</p>';
    }
    $ctaHtml = '';
    if (!empty($o['cta'])) {
        $ctaHtml = '<p style="margin:22px 0 6px;"><a href="' . e($o['cta']['href']) . '" style="display:inline-block;background:#174c45;color:#ffffff;text-decoration:none;font-weight:700;font-size:14px;padding:13px 22px;border-radius:999px;">' . e($o['cta']['label']) . '</a></p>';
    }
    $footer = !empty($o['footerNote']) ? '<p style="margin:22px 0 0;padding-top:16px;border-top:1px solid #eee7dd;font-size:12px;line-height:1.6;color:#6a7a75;">' . $o['footerNote'] . '</p>' : '';
    $intro = !empty($o['intro']) ? '<p style="margin:0 0 8px;font-size:15px;line-height:1.7;color:#2f4640;">' . $o['intro'] . '</p>' : '';
    return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($o['heading']) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#f5efe6;font-family:\'Helvetica Neue\',Arial,sans-serif;color:#142f2a;">'
        . '<div style="max-width:600px;margin:0 auto;padding:28px 16px;">'
        . '<div style="background:#0e3631;border-radius:22px 22px 0 0;padding:22px 28px;color:#fbf8f3;"><div style="font-size:12px;font-weight:700;letter-spacing:2.4px;text-transform:uppercase;color:#e8ad97;">' . e($clinicName) . ' · Women\'s Health</div></div>'
        . '<div style="background:#ffffff;border-radius:0 0 22px 22px;padding:30px 28px 26px;border:1px solid #e8e2d9;border-top:0;">'
        . '<h1 style="margin:0 0 14px;font-family:Georgia,\'Times New Roman\',serif;font-weight:500;font-size:26px;line-height:1.25;color:#142f2a;">' . e($o['heading']) . '</h1>'
        . $intro . $rowsHtml . $paragraphsHtml . $ctaHtml . $footer
        . '</div><p style="margin:14px 4px 0;font-size:11px;line-height:1.6;color:#7b8a86;text-align:center;">' . e($clinicName) . ($clinicAddress !== '' ? ' · ' . e($clinicAddress) : '') . '<br>This email may contain confidential information intended only for the named recipient.</p>'
        . '</div></body></html>';
}

function text_to_html_paragraphs(string $text): array {
    $blocks = preg_split('/\n{2,}/', trim($text)) ?: [];
    return array_map(static fn($b) => nl2br(e($b)), $blocks);
}

/* -------------------------------------------------------------------------- */
/* Calendar invite (.ics)                                                     */
/* -------------------------------------------------------------------------- */

function ics_escape(string $value): string {
    return str_replace(["\\", "\r\n", "\n", ',', ';'], ['\\\\', '\\n', '\\n', '\\,', '\\;'], $value);
}

function ics_fold(string $line): string {
    if (strlen($line) <= 73) return $line;
    $parts = [substr($line, 0, 73)];
    $rest = substr($line, 73);
    while ($rest !== '') { $parts[] = ' ' . substr($rest, 0, 72); $rest = substr($rest, 72); }
    return implode("\r\n", $parts);
}

function ics_utc(string $iso): string {
    return gmdate('Ymd\THis\Z', strtotime($iso));
}

function build_booking_ics(array $booking, array $service, array $doctor, array $config): string {
    $endIso = to_utc_iso($booking['date'], $booking['endTime']);
    $modeLabel = CD_MODE_LABELS[$booking['mode']] ?? $booking['mode'];
    $location = $booking['mode'] === 'telehealth' ? 'Telehealth — secure video link sent separately' : $config['clinic']['address'];
    $description = implode("\n", array_filter([
        'Caring Doc appointment — ' . $service['title'],
        'Reference: ' . $booking['reference'],
        'Doctor: ' . $doctor['name'],
        'Visit type: ' . $modeLabel,
        !empty($booking['notes']) ? 'Notes: ' . $booking['notes'] : '',
        'Questions? Call ' . $config['clinic']['phone'] . ' or email ' . $config['clinic']['email'] . '.',
    ]));
    $lines = [
        'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Caring Doc//Appointments//EN', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
        'BEGIN:VEVENT', 'UID:' . $booking['reference'] . '@caringdoc.ae', 'DTSTAMP:' . ics_utc(now_iso()),
        'DTSTART:' . ics_utc($booking['startsAtUtc']), 'DTEND:' . ics_utc($endIso),
        'SUMMARY:' . ics_escape($service['title'] . ' — Caring Doc'), 'LOCATION:' . ics_escape($location),
        'DESCRIPTION:' . ics_escape($description), 'STATUS:CONFIRMED',
        'BEGIN:VALARM', 'TRIGGER:-PT2H', 'ACTION:DISPLAY', 'DESCRIPTION:Caring Doc appointment reminder', 'END:VALARM',
        'END:VEVENT', 'END:VCALENDAR',
    ];
    return implode("\r\n", array_map('ics_fold', $lines)) . "\r\n";
}

/* -------------------------------------------------------------------------- */
/* Booking + contact notification builders                                    */
/* -------------------------------------------------------------------------- */

function booking_fields(array $booking, array $service, array $doctor): array {
    return [
        ['Reference', $booking['reference']],
        ['Service', $service['title']],
        ['Doctor', $doctor['name']],
        ['Visit type', CD_MODE_LABELS[$booking['mode']] ?? $booking['mode']],
        ['Date', format_date_long($booking['date'])],
        ['Time', format_time_12($booking['startTime']) . ' – ' . format_time_12($booking['endTime']) . ' (Dubai time, GMT+4)'],
    ];
}

function enqueue_booking_notifications(PDO $pdo, array $config, array $booking, array $service, array $doctor): array {
    $showDoctors = !empty($config['clinic']['show_doctors']);
    $patientDoctor = $showDoctors ? $doctor : ['slug' => 'clinic-team', 'name' => 'Assigned by clinic', 'img' => ''];
    $clinicRowsBase = booking_fields($booking, $service, $doctor);
    // Patient-facing messages never include individual doctor names when doctors are hidden.
    $rows = $showDoctors ? $clinicRowsBase : booking_fields($booking, $service, $patientDoctor);
    $dateLabel = format_date_long($booking['date']);
    $timeLabel = format_time_12($booking['startTime']);
    $first = preg_split('/\s+/', trim((string)$booking['patientName']))[0] ?? 'there';
    $ids = [];

    $patientParagraphs = [
        $booking['mode'] === 'telehealth'
            ? 'We will send a secure video link before your appointment. Please join from a quiet, private place with a stable connection.'
            : 'Please arrive about 10 minutes early at ' . e($config['clinic']['address']) . '. If you are running late, call us and we will do our best to help.',
        'Need to change or cancel? Contact our care team and quote your reference. Please do not reply with sensitive medical details by ordinary email.',
    ];
    $textLines = array_merge(["Hi {$first},", '', 'Your appointment at Caring Doc is confirmed.', ''], array_map(static fn($r) => $r[0] . ': ' . $r[1], $rows), ['', strip_tags($patientParagraphs[0]), '', 'Need to change or cancel? Contact us on ' . $config['clinic']['phone'] . ' or ' . $config['clinic']['email'] . ' and quote ' . $booking['reference'] . '.', '', 'A calendar invitation is attached.', '', "Caring Doc · Women's Health"]);
    $ids['patientEmail'] = enqueue_email($pdo, [
        'type' => 'booking_confirmation', 'to' => $booking['email'],
        'subject' => "Appointment confirmed — {$service['title']} on {$dateLabel} at {$timeLabel} ({$booking['reference']})",
        'text' => implode("\n", $textLines),
        'html' => email_layout([
            'heading' => 'Your appointment is confirmed',
            'intro' => 'Hi ' . e($first) . ', your appointment at Caring Doc is confirmed. Please keep your reference handy if you need to contact us.',
            'rows' => $rows, 'paragraphs' => $patientParagraphs,
            'footerNote' => 'Need help? Call ' . e($config['clinic']['phone']) . ' or email ' . e($config['clinic']['email']) . ' and quote ' . e($booking['reference']) . '.',
        ], $config),
        'replyTo' => $config['clinic_inbox'],
        'attachments' => [[
            'filename' => 'caring-doc-' . $booking['reference'] . '.ics',
            'content' => build_booking_ics($booking, $service, $patientDoctor, $config),
            'contentType' => 'text/calendar; charset=utf-8; method=PUBLISH',
        ]],
        'relatedType' => 'appointment', 'relatedId' => $booking['id'],
    ]);

    $clinicRows = array_merge($clinicRowsBase, [
        ['Patient', $booking['patientName']], ['Email', $booking['email']], ['Phone', $booking['phone']],
        ['Patient type', CD_PATIENT_LABELS[$booking['patientType']] ?? $booking['patientType']],
        ['Preferred contact', CD_CONTACT_LABELS[$booking['contactMethod']] ?? $booking['contactMethod']],
        ['Notes', $booking['notes'] ?: '—'],
    ]);
    $ids['clinicEmail'] = enqueue_email($pdo, [
        'type' => 'clinic_booking_notice', 'to' => $config['clinic_inbox'],
        'subject' => "New confirmed booking — {$booking['patientName']} · {$service['title']} · {$dateLabel} {$timeLabel}",
        'text' => implode("\n", array_merge(['A new appointment has been confirmed through the website.', ''], array_map(static fn($r) => $r[0] . ': ' . $r[1], $clinicRows))),
        'html' => email_layout([
            'heading' => 'New confirmed appointment',
            'intro' => 'A patient has booked and been confirmed automatically through the Caring Doc website.',
            'rows' => $clinicRows, 'footerNote' => 'Manage this appointment in the Caring Doc admin panel.',
        ], $config),
        'replyTo' => $booking['email'], 'headers' => ['X-CaringDoc-Reference' => $booking['reference']],
        'relatedType' => 'appointment', 'relatedId' => $booking['id'],
    ]);

    if (!empty($config['webhook']['url'])) {
        $ids['webhook'] = enqueue_webhook($pdo, [
            'type' => 'appointment.created', 'url' => $config['webhook']['url'],
            'payload' => [
                'event' => 'appointment.created', 'createdAt' => now_iso(),
                'appointment' => [
                    'reference' => $booking['reference'], 'status' => $booking['status'], 'date' => $booking['date'],
                    'startTime' => $booking['startTime'], 'endTime' => $booking['endTime'], 'startsAtUtc' => $booking['startsAtUtc'],
                    'mode' => $booking['mode'], 'patientType' => $booking['patientType'],
                    'service' => ['slug' => $service['slug'], 'title' => $service['title'], 'durationMin' => $service['durationMin'] ?? 0],
                    'doctor' => ['slug' => $doctor['slug'], 'name' => $doctor['name']],
                    'patient' => ['name' => $booking['patientName'], 'email' => $booking['email'], 'phone' => $booking['phone'], 'contactMethod' => $booking['contactMethod'], 'notes' => $booking['notes'] ?: ''],
                ],
            ],
            'relatedType' => 'appointment', 'relatedId' => $booking['id'],
        ]);
    }
    return $ids;
}

function enqueue_cancellation_notifications(PDO $pdo, array $config, array $booking, array $service, array $doctor, string $reason): array {
    $showDoctors = !empty($config['clinic']['show_doctors']);
    $patientDoctor = $showDoctors ? $doctor : ['slug' => 'clinic-team', 'name' => 'Assigned by clinic', 'img' => ''];
    $clinicRows = array_merge(booking_fields($booking, $service, $doctor), [['Reason', $reason ?: 'Cancelled by the clinic']]);
    $patientRows = array_merge(booking_fields($booking, $service, $patientDoctor), [['Reason', $reason ?: 'Cancelled by the clinic']]);
    $ids = [];
    $ids['patientEmail'] = enqueue_email($pdo, [
        'type' => 'booking_cancelled', 'to' => $booking['email'],
        'subject' => "Appointment update — {$booking['reference']} has been cancelled",
        'text' => implode("\n", array_merge(['Hello,', '', "Your Caring Doc appointment ({$booking['reference']}) has been cancelled.", ''], array_map(static fn($r) => $r[0] . ': ' . $r[1], $patientRows), ['', 'To arrange a new time, book online or contact us on ' . $config['clinic']['phone'] . ' or ' . $config['clinic']['email'] . '.', '', "Caring Doc · Women's Health"])),
        'html' => email_layout([
            'heading' => 'Your appointment has been cancelled',
            'intro' => "We're writing to let you know that your appointment <strong>" . e($booking['reference']) . '</strong> has been cancelled.',
            'rows' => $patientRows,
            'paragraphs' => ['If you would like to arrange another time, you can book online or contact our care team on ' . e($config['clinic']['phone']) . '.'],
            'footerNote' => 'We are sorry for any inconvenience this may cause.',
        ], $config),
        'replyTo' => $config['clinic_inbox'], 'relatedType' => 'appointment', 'relatedId' => $booking['id'],
    ]);
    $ids['clinicEmail'] = enqueue_email($pdo, [
        'type' => 'clinic_cancellation_notice', 'to' => $config['clinic_inbox'],
        'subject' => "Appointment cancelled — {$booking['reference']} · {$booking['patientName']}",
        'text' => implode("\n", array_merge(['An appointment was cancelled in the admin panel.', ''], array_map(static fn($r) => $r[0] . ': ' . $r[1], $clinicRows))),
        'html' => email_layout(['heading' => 'Appointment cancelled', 'rows' => $clinicRows], $config),
        'relatedType' => 'appointment', 'relatedId' => $booking['id'],
    ]);
    if (!empty($config['webhook']['url'])) {
        $ids['webhook'] = enqueue_webhook($pdo, [
            'type' => 'appointment.cancelled', 'url' => $config['webhook']['url'],
            'payload' => [
                'event' => 'appointment.cancelled', 'createdAt' => now_iso(),
                'appointment' => [
                    'reference' => $booking['reference'], 'status' => 'cancelled', 'reason' => $reason ?: 'Cancelled by the clinic',
                    'date' => $booking['date'], 'startTime' => $booking['startTime'], 'endTime' => $booking['endTime'],
                    'service' => ['slug' => $service['slug'], 'title' => $service['title']],
                    'doctor' => ['slug' => $doctor['slug'], 'name' => $doctor['name']],
                ],
            ],
            'relatedType' => 'appointment', 'relatedId' => $booking['id'],
        ]);
    }
    return $ids;
}

function enqueue_contact_notifications(PDO $pdo, array $config, array $message): array {
    $subjectLabel = CD_SUBJECT_LABELS[$message['subject']] ?? $message['subject'];
    $contactLabel = CD_CONTACT_LABELS[$message['contactMethod']] ?? $message['contactMethod'];
    $rows = [
        ['Reference', $message['reference']], ['Name', $message['name']], ['Email', $message['email']],
        ['Phone', $message['phone'] ?: '—'], ['Preferred reply', $contactLabel], ['Subject', $subjectLabel],
    ];
    $ids = [];
    $ids['clinicEmail'] = enqueue_email($pdo, [
        'type' => 'contact_notice', 'to' => $config['clinic_inbox'],
        'subject' => "Website message — {$subjectLabel} — {$message['name']} ({$message['reference']})",
        'text' => implode("\n", array_merge(['A new message was submitted through the Caring Doc website.', ''], array_map(static fn($r) => $r[0] . ': ' . $r[1], $rows), ['', 'Message:', $message['message']])),
        'html' => email_layout([
            'heading' => 'New website message', 'intro' => 'A visitor has sent a message through the contact form.',
            'rows' => $rows, 'paragraphs' => text_to_html_paragraphs($message['message']),
            'footerNote' => 'Reply directly to this email to respond to the sender.',
        ], $config),
        'replyTo' => $message['email'], 'headers' => ['X-CaringDoc-Reference' => $message['reference']],
        'relatedType' => 'contact_message', 'relatedId' => $message['id'],
    ]);
    $first = preg_split('/\s+/', trim((string)$message['name']))[0] ?? 'there';
    $ids['ackEmail'] = enqueue_email($pdo, [
        'type' => 'contact_acknowledgement', 'to' => $message['email'],
        'subject' => "We've received your message — {$message['reference']}",
        'text' => implode("\n", [
            "Hi {$first},", '', 'Thank you for contacting Caring Doc. Your message has been received and a member of our care team will reply by ' . strtolower($contactLabel) . ' within one working day.', '',
            'Reference: ' . $message['reference'], 'Subject: ' . $subjectLabel, '',
            'For your privacy, please do not send sensitive medical details by ordinary email. If your matter is urgent, call us on ' . $config['clinic']['phone'] . '.',
            'For a medical emergency, call ' . ($config['clinic']['emergency_phone'] ?? '998') . ' for an ambulance.', '', "Caring Doc · Women's Health",
        ]),
        'html' => email_layout([
            'heading' => "We've received your message",
            'intro' => 'Hi ' . e($first) . ', thank you for getting in touch. Our care team will reply by <strong>' . e(strtolower($contactLabel)) . '</strong> within one working day.',
            'rows' => [['Reference', $message['reference']], ['Subject', $subjectLabel]],
            'paragraphs' => [
                'For your privacy, please do not send sensitive medical details by ordinary email. If your matter is urgent, call us on ' . e($config['clinic']['phone']) . '.',
                '<strong>For a medical emergency, call ' . e($config['clinic']['emergency_phone'] ?? '998') . ' for an ambulance or go to your nearest emergency department.</strong>',
            ],
        ], $config),
        'replyTo' => $config['clinic_inbox'], 'relatedType' => 'contact_message', 'relatedId' => $message['id'],
    ]);
    if (!empty($config['webhook']['url'])) {
        $ids['webhook'] = enqueue_webhook($pdo, [
            'type' => 'message.created', 'url' => $config['webhook']['url'],
            'payload' => [
                'event' => 'message.created', 'createdAt' => now_iso(),
                'message' => [
                    'reference' => $message['reference'], 'name' => $message['name'], 'email' => $message['email'], 'phone' => $message['phone'] ?: '',
                    'subject' => $message['subject'], 'subjectLabel' => $subjectLabel, 'contactMethod' => $message['contactMethod'], 'message' => $message['message'],
                ],
            ],
            'relatedType' => 'contact_message', 'relatedId' => $message['id'],
        ]);
    }
    return $ids;
}

/* -------------------------------------------------------------------------- */
/* Webhook sender + outbox worker                                             */
/* -------------------------------------------------------------------------- */

function sign_webhook(string $secret, string $body): ?string {
    if ($secret === '') return null;
    return 'sha256=' . hash_hmac('sha256', $body, $secret);
}

function default_webhook_sender(array $config, string $url, string $body, string $event): array {
    $headers = [
        'Content-Type: application/json', 'User-Agent: CaringDoc-Outbox/1.0', 'X-CaringDoc-Event: ' . $event,
    ];
    $signature = sign_webhook((string)($config['webhook']['secret'] ?? ''), $body);
    if ($signature) $headers[] = 'X-CaringDoc-Signature: ' . $signature;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => (int)($config['outbox']['webhook_timeout_seconds'] ?? 10),
        CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_HTTPHEADER => $headers,
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($raw === false) throw new RuntimeException('Webhook request failed: ' . $err);
    if ($status < 200 || $status >= 300) throw new RuntimeException('Webhook responded ' . $status . ($raw ? ': ' . substr((string)$raw, 0, 160) : ''));
    return ['status' => $status];
}

/** Process pending email + webhook deliveries. Safe to call repeatedly. */
function process_outbox(PDO $pdo, array $config, int $limit = 25): array {
    $stmt = $pdo->prepare("SELECT * FROM outbox WHERE status = 'pending' ORDER BY id ASC LIMIT {$limit}");
    $stmt->execute();
    $rows = $stmt->fetchAll();
    $summary = ['processed' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0];

    foreach ($rows as $row) {
        $summary['processed']++;
        try {
            if ($row['channel'] === 'email') {
                if (!mailer_configured($config)) {
                    $pdo->prepare('UPDATE outbox SET last_error = ? WHERE id = ?')->execute(['Waiting for SMTP configuration — email not sent yet.', $row['id']]);
                    $summary['skipped']++;
                    continue;
                }
                $headers = $row['headers_json'] ? (json_decode($row['headers_json'], true) ?: []) : [];
                $attachments = $row['attachments_json'] ? (json_decode($row['attachments_json'], true) ?: []) : [];
                send_email($config, [
                    'to' => $row['recipient'], 'subject' => $row['subject'], 'text' => $row['body_text'] ?? '',
                    'html' => $row['body_html'] ?? '', 'headers' => $headers, 'attachments' => $attachments,
                ]);
            } elseif ($row['channel'] === 'webhook') {
                default_webhook_sender($config, $row['recipient'], $row['body_text'] ?? '{}', $row['type']);
            } else {
                throw new RuntimeException('Unknown outbox channel: ' . $row['channel']);
            }
            $pdo->prepare("UPDATE outbox SET status = 'sent', sent_at = ?, attempts = attempts + 1, last_error = NULL WHERE id = ?")->execute([now_iso(), $row['id']]);
            $summary['sent']++;
        } catch (Throwable $e) {
            $attempts = (int)$row['attempts'] + 1;
            $max = (int)($config['outbox']['max_attempts'] ?? 5);
            $status = $attempts >= $max ? 'failed' : 'pending';
            $msg = substr($e->getMessage(), 0, 500);
            $pdo->prepare('UPDATE outbox SET attempts = ?, status = ?, last_error = ? WHERE id = ?')->execute([$attempts, $status, $msg, $row['id']]);
            if ($status === 'failed') $summary['failed']++;
        }
    }
    return $summary;
}

function retry_outbox_item(PDO $pdo, int $id): bool {
    $stmt = $pdo->prepare("UPDATE outbox SET status = 'pending', attempts = 0, last_error = NULL WHERE id = ? AND status != 'sent'");
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

function get_delivery_status(PDO $pdo, string $relatedType, int $relatedId, string $type): ?array {
    $stmt = $pdo->prepare('SELECT status, attempts, last_error, sent_at FROM outbox WHERE related_type = ? AND related_id = ? AND type = ? ORDER BY id DESC LIMIT 1');
    $stmt->execute([$relatedType, $relatedId, $type]);
    $row = $stmt->fetch();
    if (!$row) return null;
    return ['status' => $row['status'], 'attempts' => (int)$row['attempts'], 'lastError' => $row['last_error'] ?: null, 'sentAt' => $row['sent_at'] ?: null];
}
