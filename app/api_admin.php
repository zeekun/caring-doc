<?php
/** Admin JSON API (PHP port; same contract as admin/admin.js expects). */

require_once __DIR__ . '/availability.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/spam.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/markdown.php';

const APPOINTMENT_SELECT = "SELECT a.*, s.title AS service_title, s.slug AS service_slug, d.name AS doctor_name, d.slug AS doctor_slug FROM appointments a JOIN services s ON s.id = a.service_id JOIN doctors d ON d.id = a.doctor_id";

function map_appointment(?array $r): ?array {
    if (!$r) return null;
    return [
        'id' => (int)$r['id'], 'reference' => $r['reference'], 'serviceId' => (int)$r['service_id'], 'doctorId' => (int)$r['doctor_id'],
        'service' => !empty($r['service_title']) ? ['id' => (int)$r['service_id'], 'slug' => $r['service_slug'], 'title' => $r['service_title']] : null,
        'doctor' => !empty($r['doctor_name']) ? ['id' => (int)$r['doctor_id'], 'slug' => $r['doctor_slug'], 'name' => $r['doctor_name']] : null,
        'mode' => $r['mode'], 'modeLabel' => CD_MODE_LABELS[$r['mode']] ?? $r['mode'],
        'patientType' => $r['patient_type'], 'patientTypeLabel' => CD_PATIENT_LABELS[$r['patient_type']] ?? $r['patient_type'],
        'date' => $r['date'], 'startTime' => $r['start_time'], 'endTime' => $r['end_time'],
        'dateLabel' => format_date_long($r['date']), 'timeLabel' => format_time_12($r['start_time']) . ' – ' . format_time_12($r['end_time']),
        'startsAtUtc' => $r['starts_at_utc'], 'status' => $r['status'], 'patientName' => $r['patient_name'], 'email' => $r['email'],
        'phone' => $r['phone'], 'contactMethod' => $r['contact_method'], 'contactLabel' => CD_CONTACT_LABELS[$r['contact_method']] ?? $r['contact_method'],
        'notes' => $r['notes'] ?? '', 'source' => $r['source'], 'cancelledAt' => $r['cancelled_at'] ?: null, 'cancelledReason' => $r['cancelled_reason'] ?? '',
        'createdAt' => $r['created_at'], 'updatedAt' => $r['updated_at'],
    ];
}

function get_appointment_admin(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare(APPOINTMENT_SELECT . ' WHERE a.id = ?');
    $stmt->execute([$id]);
    return map_appointment($stmt->fetch() ?: null);
}

function map_message(?array $r): ?array {
    if (!$r) return null;
    return [
        'id' => (int)$r['id'], 'reference' => $r['reference'], 'name' => $r['name'], 'email' => $r['email'], 'phone' => $r['phone'] ?? '',
        'subject' => $r['subject'], 'subjectLabel' => CD_SUBJECT_LABELS[$r['subject']] ?? $r['subject'],
        'contactMethod' => $r['contact_method'], 'contactLabel' => CD_CONTACT_LABELS[$r['contact_method']] ?? $r['contact_method'],
        'message' => $r['message'], 'status' => $r['status'], 'createdAt' => $r['created_at'],
    ];
}

function map_testimonial(array $r): array {
    return [
        'id' => (int)$r['id'], 'initial' => $r['initial'], 'patientLabel' => $r['patient_label'], 'serviceLabel' => $r['service_label'] ?? '',
        'quote' => $r['quote'], 'isVerified' => (bool)$r['is_verified'], 'consentReference' => $r['consent_reference'] ?? '',
        'sortOrder' => (int)$r['sort_order'], 'createdAt' => $r['created_at'], 'updatedAt' => $r['updated_at'],
    ];
}

function map_article_admin(array $r): array {
    return [
        'id' => (int)$r['id'], 'slug' => $r['slug'], 'title' => $r['title'], 'category' => $r['category'], 'excerpt' => $r['excerpt'],
        'coverImage' => $r['cover_image'] ?? '', 'author' => $r['author'], 'status' => $r['status'], 'publishedAt' => $r['published_at'] ?: null,
        'seoTitle' => $r['seo_title'] ?? '', 'seoDescription' => $r['seo_description'] ?? '',
        'createdAt' => $r['created_at'], 'updatedAt' => $r['updated_at'], 'contentMd' => $r['content_md'], 'contentHtml' => $r['content_html'],
    ];
}

function slug_taken(PDO $pdo, string $table, string $slug, ?int $excludeId = null): bool {
    if (!in_array($table, ['services', 'doctors', 'articles'], true)) throw new InvalidArgumentException('Invalid table');
    if ($excludeId) { $stmt = $pdo->prepare("SELECT id FROM {$table} WHERE slug = ? AND id != ?"); $stmt->execute([$slug, $excludeId]); }
    else { $stmt = $pdo->prepare("SELECT id FROM {$table} WHERE slug = ?"); $stmt->execute([$slug]); }
    return (bool)$stmt->fetchColumn();
}

function admin_validation_error(array $parsed): void {
    json_response(['error' => $parsed['message'], 'code' => 'VALIDATION_ERROR', 'fields' => $parsed['fields']], 400);
}

function admin_not_found(string $label = 'Record'): void {
    json_response(['error' => $label . ' not found.'], 404);
}

function admin_doctor_full(PDO $pdo, int $id): ?array {
    $d = get_doctor_by_id($pdo, $id);
    if (!$d) return null;
    $d['services'] = get_doctor_services($pdo, $id);
    $d['schedule'] = get_schedule_rows($pdo, $id);
    $d['timeOff'] = get_time_off_rows($pdo, $id);
    return $d;
}

function admin_path_segments(string $path): array {
    $rel = substr($path, strlen('/api/admin'));
    $rel = trim($rel, '/');
    return $rel === '' ? [] : explode('/', $rel);
}

function api_admin_dispatch(PDO $pdo, array $config, string $method, string $path): void {
    $seg = admin_path_segments($path);
    $r0 = $seg[0] ?? '';
    $r1 = $seg[1] ?? null;
    $r2 = $seg[2] ?? null;
    $r3 = $seg[3] ?? null;
    $body = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true) ? read_json_body() : [];

    /* ---------------------------- Public auth routes ---------------------------- */
    if ($method === 'GET' && $r0 === 'session') {
        $s = get_admin_session($pdo);
        if (!$s) { json_response(['authenticated' => false]); return; }
        json_response(['authenticated' => true, 'admin' => ['id' => $s['adminId'], 'email' => $s['email'], 'name' => $s['name']], 'csrfToken' => $s['csrfToken'], 'expiresAt' => $s['expiresAt']]);
        return;
    }
    if ($method === 'POST' && $r0 === 'login') {
        if (!rate_limit_hit($pdo, 'login:' . client_ip(), (int)$config['rate_limits']['login_max'])) {
            json_response(['error' => 'Too many sign-in attempts. Please wait a few minutes and try again.', 'code' => 'RATE_LIMITED'], 429);
            return;
        }
        $parsed = validate_login($body);
        if (!$parsed['ok']) { json_response(['error' => 'Please enter your email and password.'], 400); return; }
        $admin = attempt_login($pdo, $parsed['data']['email'], $parsed['data']['password']);
        if (!$admin) { json_response(['error' => 'Invalid email or password.'], 401); return; }
        $session = create_admin_session($pdo, $admin['id'], $config);
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            setcookie(CD_SESSION_COOKIE, $session['token'], session_cookie_options($config, time() + (int)$config['security']['session_ttl_hours'] * 3600));
        }
        json_response(['admin' => $admin, 'csrfToken' => $session['csrfToken'], 'expiresAt' => $session['expiresAt']]);
        return;
    }

    /* --------------------------- Everything else is guarded --------------------- */
    $session = require_admin($pdo, $config);
    $admin = ['id' => $session['adminId'], 'email' => $session['email'], 'name' => $session['name']];

    if ($method === 'POST' && $r0 === 'logout') {
        destroy_admin_session($pdo, $config);
        json_response(['ok' => true]);
        return;
    }

    /* --------------------------------- Image upload ----------------------------- */
    if ($method === 'POST' && $r0 === 'upload' && $r1 === null) {
        $file = $_FILES['image'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            json_response(['error' => 'Choose an image file to upload.'], 400);
            return;
        }
        if ((int)$file['error'] !== UPLOAD_ERR_OK) {
            $reason = in_array((int)$file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'The image is larger than the server upload limit.'
                : 'The upload did not complete. Please try again.';
            json_response(['error' => $reason], 400);
            return;
        }
        if ((int)$file['size'] <= 0 || (int)$file['size'] > 5 * 1024 * 1024) {
            json_response(['error' => 'Images must be 5 MB or smaller.'], 400);
            return;
        }
        $tmp = (string)$file['tmp_name'];
        if (!is_uploaded_file($tmp)) { json_response(['error' => 'Upload failed. Please try again.'], 400); return; }
        $info = @getimagesize($tmp);
        $mime = is_array($info) ? (string)($info['mime'] ?? '') : '';
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($allowed[$mime])) { json_response(['error' => 'Please upload a JPG, PNG, WebP or GIF image.'], 400); return; }
        $dir = $config['root'] . '/assets/uploads/home';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            json_response(['error' => 'The upload folder could not be created. Check permissions on assets/uploads or upload the file via cPanel and paste its path.'], 500);
            return;
        }
        $filename = 'home-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
        if (!@move_uploaded_file($tmp, $dir . '/' . $filename)) {
            json_response(['error' => 'The image could not be saved. Check permissions on assets/uploads.'], 500);
            return;
        }
        @chmod($dir . '/' . $filename, 0644);
        json_response(['ok' => true, 'url' => '/assets/uploads/home/' . $filename, 'filename' => $filename], 201);
        return;
    }

    /* ------------------------------ Clinic settings ----------------------------- */
    if ($r0 === 'settings' && $r1 === null) {
        if ($method === 'GET') {
            $settings = cd_clinic_settings($pdo, $config);
            $applied = cd_apply_clinic_settings($pdo, $config);
            json_response([
                'settings' => $settings,
                'meta' => cd_clinic_settings_meta($pdo),
                'derived' => [
                    'addressInline' => $applied['clinic']['address'],
                    'addressShort' => $applied['clinic']['address_short'],
                    'location' => $applied['clinic']['location'],
                    'hoursSummary' => $applied['clinic']['hours'],
                    'mapsUrl' => $applied['clinic']['maps_url'],
                ],
            ]);
            return;
        }
        if ($method === 'PUT') {
            $parsed = validate_clinic_settings($body);
            if (!$parsed['ok']) { admin_validation_error($parsed); return; }
            cd_save_clinic_settings($pdo, $parsed['data'], (string)$admin['email']);
            $applied = cd_apply_clinic_settings($pdo, $config);
            json_response([
                'saved' => true,
                'message' => 'Clinic details saved. The public website has been updated.',
                'settings' => cd_clinic_settings($pdo, $config),
                'meta' => cd_clinic_settings_meta($pdo),
                'derived' => [
                    'addressInline' => $applied['clinic']['address'],
                    'addressShort' => $applied['clinic']['address_short'],
                    'location' => $applied['clinic']['location'],
                    'hoursSummary' => $applied['clinic']['hours'],
                    'mapsUrl' => $applied['clinic']['maps_url'],
                ],
            ]);
            return;
        }
    }

    /* ------------------------------ Home page layout ---------------------------- */
    if ($r0 === 'home' && $r1 === null) {
        if ($method === 'GET') {
            json_response([
                'sections' => cd_home_sections($pdo),
                'schema' => cd_home_section_schema(),
                'library' => cd_home_section_library(),
                'defaultSections' => cd_default_home_sections(),
                'doctorsVisible' => !empty($config['clinic']['show_doctors']),
                'meta' => cd_home_sections_meta($pdo),
            ]);
            return;
        }
        if ($method === 'PUT') {
            $parsed = validate_home_sections($body);
            if (!$parsed['ok']) { admin_validation_error($parsed); return; }
            cd_save_home_sections($pdo, $parsed['data']['sections'], (string)$admin['email']);
            $response = [
                'saved' => true,
                'message' => 'Home page layout saved. The public home page has been updated.',
                'sections' => cd_home_sections($pdo),
                'schema' => cd_home_section_schema(),
                'library' => cd_home_section_library(),
                'defaultSections' => cd_default_home_sections(),
                'doctorsVisible' => !empty($config['clinic']['show_doctors']),
                'meta' => cd_home_sections_meta($pdo),
            ];
            json_response($response);
            return;
        }
    }

    /* --------------------------------- Dashboard -------------------------------- */
    if ($method === 'GET' && $r0 === 'dashboard') {
        $today = today_dubai();
        $weekAgo = gmdate('Y-m-d\TH:i:s\Z', time() - 7 * 86400);
        $count = static function (string $sql, array $params = []) use ($pdo): int {
            $stmt = $pdo->prepare($sql); $stmt->execute($params); return (int)$stmt->fetchColumn();
        };
        $stmt = $pdo->prepare(APPOINTMENT_SELECT . " WHERE a.date = ? AND a.status IN ('confirmed','completed') ORDER BY a.start_time ASC");
        $stmt->execute([$today]);
        $todaySchedule = array_map('map_appointment', $stmt->fetchAll());
        $recentAppointments = array_map('map_appointment', $pdo->query(APPOINTMENT_SELECT . ' ORDER BY a.created_at DESC, a.id DESC LIMIT 5')->fetchAll());
        $recentMessages = array_map('map_message', $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC, id DESC LIMIT 5')->fetchAll());
        $outbox = ['pending' => 0, 'sent' => 0, 'failed' => 0];
        foreach ($pdo->query('SELECT status, COUNT(*) AS c FROM outbox GROUP BY status')->fetchAll() as $r) $outbox[$r['status']] = (int)$r['c'];
        $sampleDoctors = $count('SELECT COUNT(*) FROM doctors WHERE is_sample = 1 AND is_active = 1');
        $smtpConfigured = mailer_configured($config);
        $webhookConfigured = !empty($config['webhook']['url']);
        $turnstileConfigured = !empty($config['turnstile']['site_key']) && !empty($config['turnstile']['secret_key']);

        json_response([
            'today' => $today,
            'metrics' => [
                'todayAppointments' => count($todaySchedule),
                'upcomingAppointments' => $count("SELECT COUNT(*) FROM appointments WHERE status = 'confirmed' AND date >= ?", [$today]),
                'unreadMessages' => $count("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'"),
                'messagesLast7Days' => $count('SELECT COUNT(*) FROM contact_messages WHERE created_at >= ?', [$weekAgo]),
                'activeServices' => $count('SELECT COUNT(*) FROM services WHERE is_active = 1'),
                'activeDoctors' => $count('SELECT COUNT(*) FROM doctors WHERE is_active = 1'),
                'publishedArticles' => $count("SELECT COUNT(*) FROM articles WHERE status = 'published'"),
                'draftArticles' => $count("SELECT COUNT(*) FROM articles WHERE status = 'draft'"),
                'verifiedStories' => $count('SELECT COUNT(*) FROM testimonials WHERE is_verified = 1'),
                'pendingStories' => $count('SELECT COUNT(*) FROM testimonials WHERE is_verified = 0'),
            ],
            'todaySchedule' => $todaySchedule, 'recentAppointments' => $recentAppointments, 'recentMessages' => $recentMessages, 'outbox' => $outbox,
            'integrations' => [
                'smtp' => ['configured' => $smtpConfigured, 'transport' => $smtpConfigured ? 'smtp:' . $config['smtp']['host'] : 'unconfigured', 'host' => $config['smtp']['host'] ?: null, 'inbox' => $config['clinic_inbox']],
                'webhook' => ['configured' => $webhookConfigured, 'url' => $webhookConfigured ? $config['webhook']['url'] : null],
                'turnstile' => ['configured' => $turnstileConfigured],
                'analytics' => ['enabled' => (bool)$config['analytics']['enabled']],
            ],
            'checklist' => [
                ['key' => 'smtp', 'label' => 'Connect clinic SMTP so confirmations and alerts are emailed', 'done' => $smtpConfigured],
                ['key' => 'webhook', 'label' => 'Connect practice-management webhook (optional)', 'done' => $webhookConfigured],
                ['key' => 'turnstile', 'label' => 'Enable Cloudflare Turnstile for public forms', 'done' => $turnstileConfigured],
                ['key' => 'team', 'label' => 'Replace sample doctor profiles and verify credentials', 'done' => $sampleDoctors === 0],
                ['key' => 'stories', 'label' => 'Publish only consent-verified patient stories', 'done' => true],
                ['key' => 'legal', 'label' => 'Obtain legal/clinical sign-off (external review required)', 'done' => false],
            ],
            'serverTime' => now_iso(),
        ]);
        return;
    }

    /* -------------------------------- Appointments ------------------------------ */
    if ($r0 === 'appointments') {
        if ($method === 'GET' && $r1 === null) {
            $where = []; $params = [];
            $status = trim((string)query_param('status', ''));
            if (in_array($status, ['confirmed', 'cancelled', 'completed', 'no_show'], true)) { $where[] = 'a.status = ?'; $params[] = $status; }
            $from = trim((string)query_param('from', '')); $to = trim((string)query_param('to', ''));
            if (is_valid_date($from)) { $where[] = 'a.date >= ?'; $params[] = $from; }
            if (is_valid_date($to)) { $where[] = 'a.date <= ?'; $params[] = $to; }
            $q = trim((string)query_param('q', ''));
            if ($q !== '') { $where[] = '(a.reference LIKE ? OR a.patient_name LIKE ? OR a.email LIKE ? OR a.phone LIKE ?)'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like, $like); }
            $sql = APPOINTMENT_SELECT . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY a.date DESC, a.start_time DESC, a.id DESC LIMIT 300';
            $stmt = $pdo->prepare($sql); $stmt->execute($params);
            json_response(['appointments' => array_map('map_appointment', $stmt->fetchAll())]);
            return;
        }
        if ($method === 'PATCH' && $r1 !== null && $r2 === null) {
            $id = (int)$r1; if ($id <= 0) { json_response(['error' => 'Invalid appointment id.'], 400); return; }
            $parsed = validate_appointment_status($body); if (!$parsed['ok']) { admin_validation_error($parsed); return; }
            $existing = get_appointment_admin($pdo, $id); if (!$existing) { admin_not_found('Appointment'); return; }
            $newStatus = $parsed['data']['status'];
            if ($existing['status'] === $newStatus) { json_response(['appointment' => $existing]); return; }
            if ($newStatus === 'cancelled') {
                if ($existing['status'] !== 'confirmed') { json_response(['error' => 'Only confirmed appointments can be cancelled.'], 409); return; }
                $stamp = now_iso(); $reason = $parsed['data']['reason'] ?: 'Cancelled by the clinic';
                $pdo->prepare("UPDATE appointments SET status = 'cancelled', cancelled_at = ?, cancelled_reason = ?, updated_at = ? WHERE id = ?")->execute([$stamp, $reason, $stamp, $id]);
                $updated = get_appointment_admin($pdo, $id);
                enqueue_cancellation_notifications($pdo, $config, $updated, ['slug' => $existing['service']['slug'], 'title' => $existing['service']['title'], 'durationMin' => 0], ['slug' => $existing['doctor']['slug'], 'name' => $existing['doctor']['name']], $reason);
                process_outbox($pdo, $config);
                json_response(['appointment' => $updated, 'freedSlot' => true]);
                return;
            }
            if ($existing['status'] !== 'confirmed') { json_response(['error' => 'Only confirmed appointments can be marked completed or no-show.'], 409); return; }
            $pdo->prepare('UPDATE appointments SET status = ?, updated_at = ? WHERE id = ?')->execute([$newStatus, now_iso(), $id]);
            json_response(['appointment' => get_appointment_admin($pdo, $id)]);
            return;
        }
    }

    /* ---------------------------------- Messages -------------------------------- */
    if ($r0 === 'messages') {
        if ($method === 'GET' && $r1 === null) {
            $where = []; $params = [];
            $status = trim((string)query_param('status', ''));
            if (in_array($status, ['new', 'read', 'archived'], true)) { $where[] = 'status = ?'; $params[] = $status; }
            $q = trim((string)query_param('q', ''));
            if ($q !== '') { $where[] = '(reference LIKE ? OR name LIKE ? OR email LIKE ? OR message LIKE ?)'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like, $like); }
            $stmt = $pdo->prepare('SELECT * FROM contact_messages' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY created_at DESC, id DESC LIMIT 300');
            $stmt->execute($params);
            json_response(['messages' => array_map('map_message', $stmt->fetchAll())]);
            return;
        }
        if ($method === 'PATCH' && $r1 !== null && $r2 === null) {
            $id = (int)$r1; if ($id <= 0) { json_response(['error' => 'Invalid message id.'], 400); return; }
            $parsed = validate_message_status($body); if (!$parsed['ok']) { admin_validation_error($parsed); return; }
            $stmt = $pdo->prepare('UPDATE contact_messages SET status = ? WHERE id = ?'); $stmt->execute([$parsed['data']['status'], $id]);
            if ($stmt->rowCount() === 0) {
                $check = $pdo->prepare('SELECT id FROM contact_messages WHERE id = ?'); $check->execute([$id]);
                if (!$check->fetchColumn()) { admin_not_found('Message'); return; }
            }
            $stmt = $pdo->prepare('SELECT * FROM contact_messages WHERE id = ?'); $stmt->execute([$id]);
            json_response(['message' => map_message($stmt->fetch())]);
            return;
        }
    }

    /* ----------------------------------- Outbox --------------------------------- */
    if ($r0 === 'outbox') {
        if ($method === 'GET' && $r1 === null) {
            $status = trim((string)query_param('status', ''));
            $cols = 'id, channel, type, recipient, subject, status, attempts, last_error, related_type, related_id, created_at, sent_at';
            if (in_array($status, ['pending', 'sent', 'failed'], true)) { $stmt = $pdo->prepare("SELECT {$cols} FROM outbox WHERE status = ? ORDER BY id DESC LIMIT 150"); $stmt->execute([$status]); }
            else { $stmt = $pdo->query("SELECT {$cols} FROM outbox ORDER BY id DESC LIMIT 150"); }
            $items = array_map(static fn($r) => ['id' => (int)$r['id'], 'channel' => $r['channel'], 'type' => $r['type'], 'recipient' => $r['recipient'], 'subject' => $r['subject'], 'status' => $r['status'], 'attempts' => (int)$r['attempts'], 'lastError' => $r['last_error'] ?? '', 'relatedType' => $r['related_type'], 'relatedId' => $r['related_id'] ? (int)$r['related_id'] : null, 'createdAt' => $r['created_at'], 'sentAt' => $r['sent_at'] ?: null], $stmt->fetchAll());
            json_response(['items' => $items]);
            return;
        }
        if ($method === 'POST' && $r1 === 'process' && $r2 === null) {
            json_response(['ok' => true, 'summary' => process_outbox($pdo, $config)]);
            return;
        }
        if ($method === 'POST' && $r1 !== null && $r2 === 'retry') {
            $id = (int)$r1; if ($id <= 0) { json_response(['error' => 'Invalid notification id.'], 400); return; }
            $check = $pdo->prepare('SELECT id FROM outbox WHERE id = ?'); $check->execute([$id]); if (!$check->fetchColumn()) { admin_not_found('Notification'); return; }
            retry_outbox_item($pdo, $id);
            process_outbox($pdo, $config);
            $stmt = $pdo->prepare('SELECT id, channel, type, recipient, subject, status, attempts, last_error, created_at, sent_at FROM outbox WHERE id = ?'); $stmt->execute([$id]); $r = $stmt->fetch();
            json_response(['item' => ['id' => (int)$r['id'], 'channel' => $r['channel'], 'type' => $r['type'], 'recipient' => $r['recipient'], 'subject' => $r['subject'], 'status' => $r['status'], 'attempts' => (int)$r['attempts'], 'lastError' => $r['last_error'] ?? '', 'createdAt' => $r['created_at'], 'sentAt' => $r['sent_at'] ?: null]]);
            return;
        }
    }

    /* ---------------------------------- Services -------------------------------- */
    if ($r0 === 'services') {
        if ($method === 'GET' && $r1 === null) { json_response(['services' => list_services($pdo, false, true)]); return; }
        if ($method === 'POST' && $r1 === null) {
            $parsed = validate_service($body); if (!$parsed['ok']) { admin_validation_error($parsed); return; }
            $s = $parsed['data'];
            if (slug_taken($pdo, 'services', $s['slug'])) { json_response(['error' => 'A service with that slug already exists.', 'fields' => ['slug' => 'Already in use.']], 409); return; }
            $stamp = now_iso();
            $pdo->prepare('INSERT INTO services (slug, title, category, cat_label, icon, tint, duration_min, summary, description, includes_json, note, featured, is_active, sort_order, seo_title, seo_description, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$s['slug'], $s['title'], $s['category'], $s['catLabel'], $s['icon'], $s['tint'], $s['durationMin'], $s['summary'], $s['description'], json_encode($s['includes'], JSON_UNESCAPED_UNICODE), $s['note'] ?: null, $s['featured'] ? 1 : 0, $s['isActive'] ? 1 : 0, $s['sortOrder'], $s['seoTitle'] ?: null, $s['seoDescription'] ?: null, $stamp, $stamp]);
            json_response(['service' => get_service_by_id($pdo, (int)$pdo->lastInsertId())], 201);
            return;
        }
        if ($method === 'PUT' && $r1 !== null && $r2 === null) {
            $id = (int)$r1; if ($id <= 0) { json_response(['error' => 'Invalid service id.'], 400); return; }
            if (!get_service_by_id($pdo, $id)) { admin_not_found('Service'); return; }
            $parsed = validate_service($body); if (!$parsed['ok']) { admin_validation_error($parsed); return; }
            $s = $parsed['data'];
            if (slug_taken($pdo, 'services', $s['slug'], $id)) { json_response(['error' => 'A service with that slug already exists.', 'fields' => ['slug' => 'Already in use.']], 409); return; }
            $pdo->prepare('UPDATE services SET slug = ?, title = ?, category = ?, cat_label = ?, icon = ?, tint = ?, duration_min = ?, summary = ?, description = ?, includes_json = ?, note = ?, featured = ?, is_active = ?, sort_order = ?, seo_title = ?, seo_description = ?, updated_at = ? WHERE id = ?')
                ->execute([$s['slug'], $s['title'], $s['category'], $s['catLabel'], $s['icon'], $s['tint'], $s['durationMin'], $s['summary'], $s['description'], json_encode($s['includes'], JSON_UNESCAPED_UNICODE), $s['note'] ?: null, $s['featured'] ? 1 : 0, $s['isActive'] ? 1 : 0, $s['sortOrder'], $s['seoTitle'] ?: null, $s['seoDescription'] ?: null, now_iso(), $id]);
            json_response(['service' => get_service_by_id($pdo, $id)]);
            return;
        }
        if ($method === 'DELETE' && $r1 !== null && $r2 === null) {
            $id = (int)$r1; if ($id <= 0) { json_response(['error' => 'Invalid service id.'], 400); return; }
            if (!get_service_by_id($pdo, $id)) { admin_not_found('Service'); return; }
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE service_id = ?'); $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() > 0) { json_response(['error' => 'This service has appointments and cannot be deleted. Deactivate it instead.'], 409); return; }
            $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([$id]);
            json_response(['deleted' => true]);
            return;
        }
    }

    /* ---------------------------------- Doctors --------------------------------- */
    if ($r0 === 'doctors') {
        if ($method === 'GET' && $r1 === null) {
            json_response(['doctors' => array_map(static fn($d) => admin_doctor_full($pdo, $d['id']), list_doctors($pdo, true))]);
            return;
        }
        $saveServices = static function (int $doctorId, array $services) use ($pdo): void {
            $pdo->prepare('DELETE FROM doctor_services WHERE doctor_id = ?')->execute([$doctorId]);
            $ins = $pdo->prepare('INSERT INTO doctor_services (doctor_id, service_id, in_clinic, telehealth) VALUES (?, ?, ?, ?)');
            foreach ($services as $item) {
                $check = $pdo->prepare('SELECT id FROM services WHERE id = ?'); $check->execute([$item['serviceId']]);
                if (!$check->fetchColumn()) throw new InvalidArgumentException('One of the selected services no longer exists.');
                $ins->execute([$doctorId, $item['serviceId'], $item['inClinic'] ? 1 : 0, $item['telehealth'] ? 1 : 0]);
            }
        };
        if ($method === 'POST' && $r1 === null) {
            $parsed = validate_doctor($body); if (!$parsed['ok']) { admin_validation_error($parsed); return; }
            $d = $parsed['data'];
            if (slug_taken($pdo, 'doctors', $d['slug'])) { json_response(['error' => 'A doctor with that slug already exists.', 'fields' => ['slug' => 'Already in use.']], 409); return; }
            try {
                db_tx_begin($pdo);
                $stamp = now_iso();
                $pdo->prepare('INSERT INTO doctors (slug, name, role, focus, credentials, languages, bio, img, is_active, is_sample, sort_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$d['slug'], $d['name'], $d['role'], $d['focus'] ?: null, $d['credentials'] ?: null, $d['languages'] ?: null, $d['bio'] ?: null, $d['img'] ?: null, $d['isActive'] ? 1 : 0, $d['isSample'] ? 1 : 0, $d['sortOrder'], $stamp, $stamp]);
                $doctorId = (int)$pdo->lastInsertId();
                $saveServices($doctorId, $d['services']);
                db_tx_commit($pdo);
            } catch (InvalidArgumentException $e) {
                db_tx_rollback($pdo); json_response(['error' => $e->getMessage()], 400); return;
            } catch (Throwable $e) { db_tx_rollback($pdo); throw $e; }
            json_response(['doctor' => admin_doctor_full($pdo, $doctorId)], 201);
            return;
        }
        if ($method === 'PUT' && $r1 !== null && $r2 === null) {
            $id = (int)$r1; if ($id <= 0) { json_response(['error' => 'Invalid doctor id.'], 400); return; }
            $existingDoctor = get_doctor_by_id($pdo, $id);
            if (!$existingDoctor) { admin_not_found('Doctor'); return; }
            if (($existingDoctor['slug'] ?? '') === CD_CLINIC_DOCTOR_SLUG) { json_response(['error' => 'This system placeholder cannot be edited.'], 400); return; }
            $parsed = validate_doctor($body); if (!$parsed['ok']) { admin_validation_error($parsed); return; }
            $d = $parsed['data'];
            if (slug_taken($pdo, 'doctors', $d['slug'], $id)) { json_response(['error' => 'A doctor with that slug already exists.', 'fields' => ['slug' => 'Already in use.']], 409); return; }
            try {
                db_tx_begin($pdo);
                $pdo->prepare('UPDATE doctors SET slug = ?, name = ?, role = ?, focus = ?, credentials = ?, languages = ?, bio = ?, img = ?, is_active = ?, is_sample = ?, sort_order = ?, updated_at = ? WHERE id = ?')
                    ->execute([$d['slug'], $d['name'], $d['role'], $d['focus'] ?: null, $d['credentials'] ?: null, $d['languages'] ?: null, $d['bio'] ?: null, $d['img'] ?: null, $d['isActive'] ? 1 : 0, $d['isSample'] ? 1 : 0, $d['sortOrder'], now_iso(), $id]);
                $saveServices($id, $d['services']);
                db_tx_commit($pdo);
            } catch (InvalidArgumentException $e) {
                db_tx_rollback($pdo); json_response(['error' => $e->getMessage()], 400); return;
            } catch (Throwable $e) { db_tx_rollback($pdo); throw $e; }
            json_response(['doctor' => admin_doctor_full($pdo, $id)]);
            return;
        }
        if ($method === 'DELETE' && $r1 !== null && $r2 === null) {
            $id = (int)$r1; if ($id <= 0) { json_response(['error' => 'Invalid doctor id.'], 400); return; }
            $existingDoctor = get_doctor_by_id($pdo, $id);
            if (!$existingDoctor) { admin_not_found('Doctor'); return; }
            if (($existingDoctor['slug'] ?? '') === CD_CLINIC_DOCTOR_SLUG) { json_response(['error' => 'This system placeholder cannot be deleted.'], 400); return; }
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE doctor_id = ?'); $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() > 0) { json_response(['error' => 'This doctor has appointments and cannot be deleted. Deactivate the profile instead.'], 409); return; }
            $pdo->prepare('DELETE FROM doctors WHERE id = ?')->execute([$id]);
            json_response(['deleted' => true]);
            return;
        }
        if ($method === 'PUT' && $r1 !== null && $r2 === 'schedule' && $r3 === null) {
            $id = (int)$r1; if ($id <= 0) { json_response(['error' => 'Invalid doctor id.'], 400); return; }
            if (!get_doctor_by_id($pdo, $id)) { admin_not_found('Doctor'); return; }
            $parsed = validate_schedule($body); if (!$parsed['ok']) { admin_validation_error($parsed); return; }
            db_tx_begin($pdo);
            try {
                $pdo->prepare('DELETE FROM schedules WHERE doctor_id = ?')->execute([$id]);
                $ins = $pdo->prepare('INSERT INTO schedules (doctor_id, weekday, start_time, end_time, created_at) VALUES (?, ?, ?, ?, ?)');
                $stamp = now_iso();
                foreach ($parsed['data']['rules'] as $rule) $ins->execute([$id, $rule['weekday'], $rule['startTime'], $rule['endTime'], $stamp]);
                db_tx_commit($pdo);
            } catch (Throwable $e) { db_tx_rollback($pdo); throw $e; }
            json_response(['schedule' => get_schedule_rows($pdo, $id)]);
            return;
        }
        if ($method === 'POST' && $r1 !== null && $r2 === 'time-off' && $r3 === null) {
            $id = (int)$r1; if ($id <= 0) { json_response(['error' => 'Invalid doctor id.'], 400); return; }
            if (!get_doctor_by_id($pdo, $id)) { admin_not_found('Doctor'); return; }
            $parsed = validate_time_off($body); if (!$parsed['ok']) { admin_validation_error($parsed); return; }
            $pdo->prepare('INSERT INTO time_off (doctor_id, start_date, end_date, reason, created_at) VALUES (?, ?, ?, ?, ?)')->execute([$id, $parsed['data']['startDate'], $parsed['data']['endDate'], $parsed['data']['reason'] ?: null, now_iso()]);
            $newId = (int)$pdo->lastInsertId();
            $found = null; foreach (get_time_off_rows($pdo, $id) as $t) if ($t['id'] === $newId) $found = $t;
            json_response(['timeOff' => $found], 201);
            return;
        }
    }
    if ($method === 'DELETE' && $r0 === 'time-off' && $r1 !== null) {
        $id = (int)$r1; if ($id <= 0) { json_response(['error' => 'Invalid time-off id.'], 400); return; }
        $stmt = $pdo->prepare('DELETE FROM time_off WHERE id = ?'); $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) { admin_not_found('Time-off block'); return; }
        json_response(['deleted' => true]);
        return;
    }

    /* -------------------------------- Testimonials ------------------------------ */
    if ($r0 === 'testimonials') {
        if ($method === 'GET' && $r1 === null) { json_response(['testimonials' => array_map('map_testimonial', $pdo->query('SELECT * FROM testimonials ORDER BY sort_order ASC, id ASC')->fetchAll())]); return; }
        if ($method === 'POST' && $r1 === null) {
            $parsed = validate_testimonial($body); if (!$parsed['ok']) { admin_validation_error($parsed); return; }
            $t = $parsed['data']; $stamp = now_iso();
            $pdo->prepare('INSERT INTO testimonials (initial, patient_label, service_label, quote, is_verified, consent_reference, sort_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$t['initial'], $t['patientLabel'], $t['serviceLabel'] ?: null, $t['quote'], $t['isVerified'] ? 1 : 0, $t['consentReference'] ?: null, $t['sortOrder'], $stamp, $stamp]);
            $stmt = $pdo->prepare('SELECT * FROM testimonials WHERE id = ?'); $stmt->execute([(int)$pdo->lastInsertId()]);
            json_response(['testimonial' => map_testimonial($stmt->fetch())], 201);
            return;
        }
        if ($method === 'PUT' && $r1 !== null && $r2 === null) {
            $id = (int)$r1; if ($id <= 0) { json_response(['error' => 'Invalid testimonial id.'], 400); return; }
            $check = $pdo->prepare('SELECT id FROM testimonials WHERE id = ?'); $check->execute([$id]); if (!$check->fetchColumn()) { admin_not_found('Testimonial'); return; }
            $parsed = validate_testimonial($body); if (!$parsed['ok']) { admin_validation_error($parsed); return; }
            $t = $parsed['data'];
            $pdo->prepare('UPDATE testimonials SET initial = ?, patient_label = ?, service_label = ?, quote = ?, is_verified = ?, consent_reference = ?, sort_order = ?, updated_at = ? WHERE id = ?')
                ->execute([$t['initial'], $t['patientLabel'], $t['serviceLabel'] ?: null, $t['quote'], $t['isVerified'] ? 1 : 0, $t['consentReference'] ?: null, $t['sortOrder'], now_iso(), $id]);
            $stmt = $pdo->prepare('SELECT * FROM testimonials WHERE id = ?'); $stmt->execute([$id]);
            json_response(['testimonial' => map_testimonial($stmt->fetch())]);
            return;
        }
        if ($method === 'DELETE' && $r1 !== null && $r2 === null) {
            $id = (int)$r1; if ($id <= 0) { json_response(['error' => 'Invalid testimonial id.'], 400); return; }
            $stmt = $pdo->prepare('DELETE FROM testimonials WHERE id = ?'); $stmt->execute([$id]);
            if ($stmt->rowCount() === 0) { admin_not_found('Testimonial'); return; }
            json_response(['deleted' => true]);
            return;
        }
    }

    if ($method === 'POST' && $r0 === 'preview' && $r1 === null) {
        json_response(['html' => render_markdown(substr((string)($body['contentMd'] ?? ''), 0, 60000))]);
        return;
    }

    /* ---------------------------------- Articles -------------------------------- */
    if ($r0 === 'articles') {
        $resolvePublishedAt = static function (array $a, ?array $existing): ?string {
            $publishedAt = $existing ? $existing['published_at'] : null;
            if (!empty($a['publishedAt'])) { $ts = strtotime($a['publishedAt']); if ($ts !== false) $publishedAt = gmdate('Y-m-d\TH:i:s\Z', $ts); }
            if ($a['status'] === 'published' && !$publishedAt) $publishedAt = now_iso();
            return $publishedAt;
        };
        if ($method === 'GET' && $r1 === null) { json_response(['articles' => array_map('map_article_admin', $pdo->query('SELECT * FROM articles ORDER BY updated_at DESC, id DESC')->fetchAll())]); return; }
        if ($method === 'POST' && $r1 === 'preview' && $r2 === null) {
            json_response(['html' => render_markdown(substr((string)($body['contentMd'] ?? ''), 0, 60000))]);
            return;
        }
        if ($method === 'POST' && $r1 === null) {
            $parsed = validate_article($body); if (!$parsed['ok']) { admin_validation_error($parsed); return; }
            $a = $parsed['data'];
            if (slug_taken($pdo, 'articles', $a['slug'])) { json_response(['error' => 'An article with that slug already exists.', 'fields' => ['slug' => 'Already in use.']], 409); return; }
            $stamp = now_iso();
            $pdo->prepare('INSERT INTO articles (slug, title, category, excerpt, cover_image, author, content_md, content_html, status, published_at, seo_title, seo_description, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$a['slug'], $a['title'], $a['category'], $a['excerpt'], $a['coverImage'] ?: null, $a['author'], $a['contentMd'], render_markdown($a['contentMd']), $a['status'], $resolvePublishedAt($a, null), $a['seoTitle'] ?: null, $a['seoDescription'] ?: null, $stamp, $stamp]);
            $stmt = $pdo->prepare('SELECT * FROM articles WHERE id = ?'); $stmt->execute([(int)$pdo->lastInsertId()]);
            json_response(['article' => map_article_admin($stmt->fetch())], 201);
            return;
        }
        if ($method === 'PUT' && $r1 !== null && $r2 === null) {
            $id = (int)$r1; if ($id <= 0) { json_response(['error' => 'Invalid article id.'], 400); return; }
            $stmt = $pdo->prepare('SELECT * FROM articles WHERE id = ?'); $stmt->execute([$id]); $existing = $stmt->fetch();
            if (!$existing) { admin_not_found('Article'); return; }
            $parsed = validate_article($body); if (!$parsed['ok']) { admin_validation_error($parsed); return; }
            $a = $parsed['data'];
            if (slug_taken($pdo, 'articles', $a['slug'], $id)) { json_response(['error' => 'An article with that slug already exists.', 'fields' => ['slug' => 'Already in use.']], 409); return; }
            $pdo->prepare('UPDATE articles SET slug = ?, title = ?, category = ?, excerpt = ?, cover_image = ?, author = ?, content_md = ?, content_html = ?, status = ?, published_at = ?, seo_title = ?, seo_description = ?, updated_at = ? WHERE id = ?')
                ->execute([$a['slug'], $a['title'], $a['category'], $a['excerpt'], $a['coverImage'] ?: null, $a['author'], $a['contentMd'], render_markdown($a['contentMd']), $a['status'], $resolvePublishedAt($a, $existing), $a['seoTitle'] ?: null, $a['seoDescription'] ?: null, now_iso(), $id]);
            $stmt = $pdo->prepare('SELECT * FROM articles WHERE id = ?'); $stmt->execute([$id]);
            json_response(['article' => map_article_admin($stmt->fetch())]);
            return;
        }
        if ($method === 'DELETE' && $r1 !== null && $r2 === null) {
            $id = (int)$r1; if ($id <= 0) { json_response(['error' => 'Invalid article id.'], 400); return; }
            $stmt = $pdo->prepare('DELETE FROM articles WHERE id = ?'); $stmt->execute([$id]);
            if ($stmt->rowCount() === 0) { admin_not_found('Article'); return; }
            json_response(['deleted' => true]);
            return;
        }
    }

    /* --------------------------------- Analytics -------------------------------- */
    if ($method === 'GET' && $r0 === 'analytics' && $r1 === null) {
        $days = max(7, min(90, (int)query_param('days', 30)));
        $since = gmdate('Y-m-d\TH:i:s\Z', time() - $days * 86400);
        $totals = [];
        $stmt = $pdo->prepare('SELECT event, COUNT(*) AS c FROM analytics_events WHERE created_at >= ? GROUP BY event'); $stmt->execute([$since]);
        foreach ($stmt->fetchAll() as $r) $totals[$r['event']] = (int)$r['c'];
        $stmt = $pdo->prepare('SELECT COUNT(DISTINCT session_id) FROM analytics_events WHERE created_at >= ? AND session_id IS NOT NULL'); $stmt->execute([$since]);
        $uniqueSessions = (int)$stmt->fetchColumn();
        $stmt = $pdo->prepare("SELECT path, COUNT(*) AS views FROM analytics_events WHERE event = 'page_view' AND created_at >= ? GROUP BY path ORDER BY views DESC LIMIT 10"); $stmt->execute([$since]);
        $topPages = array_map(static fn($r) => ['path' => $r['path'] ?: '/', 'views' => (int)$r['views']], $stmt->fetchAll());
        $dailyMap = [];
        $stmt = $pdo->prepare("SELECT substr(created_at, 1, 10) AS day, event, COUNT(*) AS c FROM analytics_events WHERE created_at >= ? GROUP BY substr(created_at, 1, 10), event"); $stmt->execute([$since]);
        foreach ($stmt->fetchAll() as $r) {
            $day = $r['day'];
            if (!isset($dailyMap[$day])) $dailyMap[$day] = ['views' => 0, 'bookings' => 0, 'contacts' => 0];
            if ($r['event'] === 'page_view') $dailyMap[$day]['views'] += (int)$r['c'];
            if ($r['event'] === 'booking_confirmed') $dailyMap[$day]['bookings'] += (int)$r['c'];
            if ($r['event'] === 'contact_submitted') $dailyMap[$day]['contacts'] += (int)$r['c'];
        }
        $chartDays = min($days, 30);
        $daily = [];
        for ($i = $chartDays - 1; $i >= 0; $i--) {
            $key = gmdate('Y-m-d', time() - $i * 86400);
            $daily[] = ['date' => $key] + ($dailyMap[$key] ?? ['views' => 0, 'bookings' => 0, 'contacts' => 0]);
        }
        json_response([
            'days' => $days, 'totals' => $totals, 'uniqueSessions' => $uniqueSessions, 'topPages' => $topPages, 'daily' => $daily,
            'conversion' => [
                'pageViews' => $totals['page_view'] ?? 0, 'bookingStarts' => $totals['booking_started'] ?? 0,
                'bookingsConfirmed' => $totals['booking_confirmed'] ?? 0, 'contactSubmissions' => $totals['contact_submitted'] ?? 0,
            ],
        ]);
        return;
    }

    /* ------------------------------ Integration tests --------------------------- */
    if ($method === 'POST' && $r0 === 'integrations' && $r1 === 'test-email' && $r2 === null) {
        if (!mailer_configured($config)) { json_response(['error' => 'SMTP is not configured yet. Add SMTP details in config.php, then try again.'], 400); return; }
        try {
            send_email($config, ['to' => $admin['email'], 'subject' => 'Caring Doc — test email', 'text' => 'This is a test email from your Caring Doc admin panel. If you received it, SMTP delivery is working.', 'html' => '<p>This is a test email from your <strong>Caring Doc</strong> admin panel.</p><p>If you received it, SMTP delivery is working.</p>']);
            json_response(['ok' => true, 'to' => $admin['email']]);
        } catch (Throwable $e) { json_response(['error' => 'Test email failed: ' . substr($e->getMessage(), 0, 200)], 502); }
        return;
    }
    if ($method === 'POST' && $r0 === 'integrations' && $r1 === 'test-webhook' && $r2 === null) {
        if (empty($config['webhook']['url'])) { json_response(['error' => 'Practice webhook URL is not configured.'], 400); return; }
        try {
            $result = default_webhook_sender($config, $config['webhook']['url'], json_encode(['event' => 'integration.test', 'createdAt' => now_iso(), 'message' => 'Test event from Caring Doc admin.']), 'integration.test');
            json_response(['ok' => true, 'status' => $result['status']]);
        } catch (Throwable $e) { json_response(['error' => 'Test webhook failed: ' . substr($e->getMessage(), 0, 200)], 502); }
        return;
    }

    json_response(['error' => 'Admin API endpoint not found.'], 404);
}
