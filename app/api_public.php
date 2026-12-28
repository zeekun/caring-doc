<?php
/** Public JSON API (shared-hosting PHP port of the tested endpoints). */

require_once __DIR__ . '/availability.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/spam.php';
require_once __DIR__ . '/notifications.php';

function public_config_payload(array $config): array {
    return [
        'turnstileSiteKey' => $config['turnstile']['site_key'] ?: null,
        'analyticsEnabled' => (bool)$config['analytics']['enabled'],
        'booking' => [
            'timezone' => 'Asia/Dubai', 'displayDays' => (int)$config['booking']['display_days'],
            'leadMinutes' => (int)$config['booking']['lead_minutes'], 'windowDays' => (int)$config['booking']['window_days'],
        ],
        'clinic' => [
            'name' => $config['clinic']['name'] ?? 'Caring Doc',
            'phone' => $config['clinic']['phone'] ?? '',
            'whatsapp' => $config['clinic']['whatsapp'] ?? '',
            'email' => $config['clinic']['email'] ?? '',
            'address' => $config['clinic']['address'] ?? '',
            'emergencyPhone' => $config['clinic']['emergency_phone'] ?? '998',
            'showDoctors' => !empty($config['clinic']['show_doctors']),
        ],
    ];
}

function api_health(): void {
    json_response(['ok' => true, 'service' => 'caring-doc', 'time' => now_iso()]);
}

function api_public_config(PDO $pdo, array $config): void {
    enforce_rate_limit($pdo, 'api_max', 'api:config');
    json_response(public_config_payload($config));
}

function api_form_token(PDO $pdo, array $config): void {
    enforce_rate_limit($pdo, 'token_max', 'forms:token');
    $body = read_json_body();
    $purpose = in_array($body['purpose'] ?? '', ['contact', 'booking'], true) ? $body['purpose'] : 'form';
    json_response(['token' => create_form_token($purpose, $config), 'expiresInSeconds' => (int)$config['forms']['token_max_seconds']]);
}

function api_services_public(PDO $pdo, array $config): void {
    enforce_rate_limit($pdo, 'api_max', 'api:services');
    $featured = (string)query_param('featured', '') === '1';
    json_response(['services' => list_services($pdo, $featured)]);
}

function api_service_public(PDO $pdo, array $config, string $slug): void {
    $service = get_service_by_slug($pdo, $slug);
    if (!$service) { json_response(['error' => 'Service not found.'], 404); return; }
    if (empty($config['clinic']['show_doctors'])) {
        json_response(['service' => $service, 'doctors' => [], 'doctorsHidden' => true]);
        return;
    }
    $stmt = $pdo->prepare('SELECT DISTINCT d.* FROM doctors d JOIN doctor_services ds ON ds.doctor_id = d.id WHERE ds.service_id = ? AND d.is_active = 1 ORDER BY d.sort_order ASC, d.id ASC');
    $stmt->execute([$service['id']]);
    json_response(['service' => $service, 'doctors' => array_map('map_doctor', $stmt->fetchAll())]);
}

function api_doctors_public(PDO $pdo, array $config): void {
    enforce_rate_limit($pdo, 'api_max', 'api:doctors');
    $showDoctors = !empty($config['clinic']['show_doctors']);
    $serviceSlug = trim((string)query_param('service', ''));
    $mode = trim((string)query_param('mode', ''));
    if ($serviceSlug !== '') {
        if ($mode !== '' && !in_array($mode, ['in_clinic', 'telehealth'], true)) { json_response(['error' => 'Invalid visit type.'], 400); return; }
        $service = get_service_by_slug($pdo, $serviceSlug);
        if (!$service) { json_response(['error' => 'Service not found.'], 404); return; }
        if (!$showDoctors) {
            $availableModes = [
                'in_clinic' => count(list_eligible_doctors($pdo, $service['id'], 'in_clinic')) > 0,
                'telehealth' => count(list_eligible_doctors($pdo, $service['id'], 'telehealth')) > 0,
            ];
            json_response([
                'service' => ['id' => $service['id'], 'slug' => $service['slug'], 'title' => $service['title'], 'durationMin' => $service['durationMin']],
                'doctors' => [],
                'doctorsHidden' => true,
                'availableModes' => $availableModes,
            ]);
            return;
        }
        $result = get_doctors_for_service($pdo, $serviceSlug, $mode !== '' ? $mode : null);
        if (!$result) { json_response(['error' => 'Service not found.'], 404); return; }
        $doctors = array_map(static fn($d) => [
            'id' => $d['id'], 'slug' => $d['slug'], 'name' => $d['name'], 'role' => $d['role'], 'focus' => $d['focus'],
            'credentials' => $d['credentials'], 'languages' => $d['languages'], 'bio' => $d['bio'], 'img' => $d['img'],
        ], $result['doctors']);
        json_response(['service' => ['id' => $result['service']['id'], 'slug' => $result['service']['slug'], 'title' => $result['service']['title'], 'durationMin' => $result['service']['durationMin']], 'doctors' => $doctors]);
        return;
    }
    if (!$showDoctors) {
        json_response(['doctors' => [], 'doctorsHidden' => true, 'availableModes' => ['in_clinic' => true, 'telehealth' => true]]);
        return;
    }
    $doctors = array_map(static fn($d) => [
        'id' => $d['id'], 'slug' => $d['slug'], 'name' => $d['name'], 'role' => $d['role'], 'focus' => $d['focus'],
        'credentials' => $d['credentials'], 'languages' => $d['languages'], 'bio' => $d['bio'], 'img' => $d['img'],
        'services' => get_doctor_services($pdo, $d['id']),
    ], list_doctors($pdo));
    json_response(['doctors' => $doctors]);
}

function api_testimonials_public(PDO $pdo, array $config): void {
    enforce_rate_limit($pdo, 'api_max', 'api:testimonials');
    $rows = $pdo->query('SELECT initial, patient_label, service_label, quote FROM testimonials WHERE is_verified = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();
    json_response(['testimonials' => array_map(static fn($r) => ['initial' => $r['initial'], 'patientLabel' => $r['patient_label'], 'serviceLabel' => $r['service_label'], 'quote' => $r['quote']], $rows)]);
}

function api_availability_public(PDO $pdo, array $config): void {
    enforce_rate_limit($pdo, 'api_max', 'api:availability');
    try {
        $days = min(31, max(1, (int)query_param('days', $config['booking']['display_days'])));
        $data = build_availability($pdo, $config, [
            'service' => (string)query_param('service', ''), 'doctor' => (string)query_param('doctor', 'first'),
            'mode' => (string)query_param('mode', 'in_clinic'), 'from' => (string)query_param('from', ''), 'days' => $days,
        ]);
        json_response($data);
    } catch (AvailabilityError $e) {
        json_response(['error' => $e->getMessage(), 'code' => $e->errorCode], $e->status);
    }
}

function api_create_booking(PDO $pdo, array $config): void {
    enforce_rate_limit($pdo, 'forms_max', 'forms:bookings', 'Too many requests. Please wait a few minutes before trying again, or call our care team.');
    $in = read_json_body();
    $parsed = validate_booking($in);
    if (!$parsed['ok']) { json_response(['error' => $parsed['message'], 'code' => 'VALIDATION_ERROR', 'fields' => $parsed['fields']], 400); return; }
    $data = $parsed['data'];

    if (honeypot_filled($in)) {
        $fakeDoctorName = ((int)$data['doctorId'] === 0) ? CD_CLINIC_DOCTOR_NAME : 'Caring Doc';
        json_response([
            'reference' => generate_reference($pdo, 'appointments'), 'status' => 'confirmed', 'confirmationEmail' => 'sent',
            'service' => ['slug' => $data['service'], 'title' => 'Appointment'], 'doctor' => ['id' => (int)$data['doctorId'], 'name' => $fakeDoctorName],
            'date' => $data['date'], 'startTime' => $data['start'], 'dateLabel' => '', 'timeLabel' => '', 'mode' => $data['mode'],
            'patientName' => $data['name'], 'email' => $data['email'],
        ], 201);
        return;
    }

    $tokenCheck = verify_form_token($data['formToken'], 'booking', $config);
    if (!$tokenCheck['ok']) { json_response(['error' => $tokenCheck['message'], 'code' => $tokenCheck['code'], 'fields' => ['_form' => $tokenCheck['message']]], 400); return; }

    $turnstile = verify_turnstile($config, $data['turnstileToken']);
    if (!$turnstile['ok']) { json_response(['error' => $turnstile['message'], 'code' => $turnstile['code'], 'fields' => ['turnstileToken' => $turnstile['message']]], 400); return; }

    $service = get_service_by_slug($pdo, $data['service']);
    if (!$service) { json_response(['error' => 'The selected service is not available.', 'code' => 'SERVICE_NOT_FOUND', 'fields' => ['service' => 'Please choose an available service.']], 400); return; }

    $showDoctors = !empty($config['clinic']['show_doctors']);
    $doctorId = (int)$data['doctorId'];
    $autoAssignRequested = !empty($data['autoAssign']);
    $doctor = null;
    $unassigned = false;
    $autoAssignMode = false;
    $eligible = [];
    if ($doctorId > 0) {
        if (!$showDoctors) {
            json_response(['error' => 'Please book a service and time; the clinic will assign your doctor.', 'code' => 'DOCTOR_UNAVAILABLE', 'fields' => ['doctorId' => 'Doctor selection is not available.']], 400);
            return;
        }
        $doctor = get_doctor_by_id($pdo, $doctorId, false);
        if (!$doctor) { json_response(['error' => 'The selected doctor is not available.', 'code' => 'DOCTOR_UNAVAILABLE', 'fields' => ['doctorId' => 'Please choose another doctor.']], 400); return; }
        $eligible = array_filter(list_eligible_doctors($pdo, $service['id'], $data['mode']), static fn($d) => $d['id'] === $doctor['id']);
        if (!$eligible) { json_response(['error' => 'That doctor does not offer this service in the selected visit type.', 'code' => 'DOCTOR_UNAVAILABLE', 'fields' => ['doctorId' => 'Please choose another doctor or visit type.']], 400); return; }
    } else {
        $eligible = list_eligible_doctors($pdo, $service['id'], $data['mode']);
        if ($autoAssignRequested && $eligible) {
            // No doctor chosen in the public UI: auto-assign an available eligible doctor at confirm time.
            $autoAssignMode = true;
        } else {
            // Booking without a doctor: use the hidden clinic-assignment placeholder.
            $unassigned = true;
            $placeholder = get_clinic_assignment_doctor($pdo);
            $doctor = ['id' => (int)$placeholder['id'], 'slug' => CD_CLINIC_DOCTOR_SLUG, 'name' => CD_CLINIC_DOCTOR_NAME, 'img' => ''];
        }
    }

    $nowTs = time();
    $today = today_dubai($nowTs);
    $diff = diff_days($today, $data['date']);
    if ($diff === null || $diff < 0) { json_response(['error' => 'Please choose today or a future date.', 'code' => 'DATE_INVALID', 'fields' => ['date' => 'Please choose a future date.']], 400); return; }
    if ($diff > (int)$config['booking']['window_days']) { json_response(['error' => 'That date is too far ahead. Please choose an earlier date.', 'code' => 'DATE_OUT_OF_RANGE', 'fields' => ['date' => 'Please choose an earlier date.']], 400); return; }
    if (is_email_throttled($pdo, 'appointments', $data['email'], 10, 5)) { json_response(['error' => 'You have submitted several booking requests recently. Please contact our care team if you need help.', 'code' => 'EMAIL_THROTTLED'], 429); return; }

    $booking = null;
    $assignedDoctor = null;

    if ($autoAssignMode) {
        // Find every eligible doctor who still has this start time, then lock one at a time.
        $candidateIds = [];
        foreach ($eligible as $candidate) {
            $candidateSlots = compute_doctor_slots($pdo, $config, (int)$candidate['id'], $service, $data['mode'], $data['date'], $nowTs);
            foreach ($candidateSlots as $slot) if ($slot['start'] === $data['start']) { $candidateIds[] = (int)$candidate['id']; break; }
        }
        if (!$candidateIds) { json_response(['error' => 'That time is no longer available. Please choose another time.', 'code' => 'SLOT_UNAVAILABLE'], 409); return; }
        foreach ($candidateIds as $cid) {
            try {
                db_tx_begin($pdo, $cid);
                $freshSlots = compute_doctor_slots($pdo, $config, $cid, $service, $data['mode'], $data['date'], time());
                $chosen = null;
                foreach ($freshSlots as $slot) if ($slot['start'] === $data['start']) { $chosen = $slot; break; }
                if (!$chosen) { db_tx_rollback($pdo); continue; }
                $stmt = $pdo->prepare("SELECT id FROM appointments WHERE doctor_id = ? AND date = ? AND status IN ('confirmed','completed') AND start_time < ? AND end_time > ? LIMIT 1");
                $stmt->execute([$cid, $data['date'], $chosen['end'], $chosen['start']]);
                if ($stmt->fetchColumn()) { db_tx_rollback($pdo); continue; }
                $reference = generate_reference($pdo, 'appointments');
                $stamp = now_iso();
                $name = clean_text($data['name'], 100);
                $phone = clean_text($data['phone'], 30);
                $notes = $data['notes'] !== '' ? clean_text($data['notes'], 1000) : '';
                $startsAtUtc = to_utc_iso($data['date'], $chosen['start']);
                $pdo->prepare("INSERT INTO appointments (reference, service_id, doctor_id, mode, patient_type, date, start_time, end_time, starts_at_utc, status, patient_name, email, phone, contact_method, notes, source, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', ?, ?, ?, ?, ?, 'website', ?, ?)")
                    ->execute([$reference, $service['id'], $cid, $data['mode'], $data['patientType'], $data['date'], $chosen['start'], $chosen['end'], $startsAtUtc, $name, $data['email'], $phone, $data['contactMethod'], $notes !== '' ? $notes : null, $stamp, $stamp]);
                $booking = [
                    'id' => (int)$pdo->lastInsertId(), 'reference' => $reference, 'serviceId' => $service['id'], 'doctorId' => $cid,
                    'mode' => $data['mode'], 'patientType' => $data['patientType'], 'date' => $data['date'], 'startTime' => $chosen['start'],
                    'endTime' => $chosen['end'], 'startsAtUtc' => $startsAtUtc, 'status' => 'confirmed', 'patientName' => $name, 'email' => $data['email'],
                    'phone' => $phone, 'contactMethod' => $data['contactMethod'], 'notes' => $notes, 'createdAt' => $stamp,
                ];
                $assignedDoctor = get_doctor_by_id($pdo, $cid, true);
                db_tx_commit($pdo);
                break;
            } catch (Throwable $e) {
                db_tx_rollback($pdo);
                throw $e;
            }
        }
        if (!$booking || !$assignedDoctor) { json_response(['error' => 'That time is no longer available. Please choose another time.', 'code' => 'SLOT_UNAVAILABLE'], 409); return; }
    } else {
        $slots = $unassigned
            ? compute_clinic_slots($pdo, $config, $service, $data['mode'], $data['date'], $nowTs)
            : compute_doctor_slots($pdo, $config, (int)$doctor['id'], $service, $data['mode'], $data['date'], $nowTs);
        $chosen = null;
        foreach ($slots as $slot) if ($slot['start'] === $data['start']) $chosen = $slot;
        if (!$chosen) { json_response(['error' => 'That time is no longer available. Please choose another time.', 'code' => 'SLOT_UNAVAILABLE'], 409); return; }

        try {
            db_tx_begin($pdo, $unassigned ? 0 : (int)$doctor['id']);
            $stmt = $pdo->prepare("SELECT id FROM appointments WHERE doctor_id = ? AND date = ? AND status IN ('confirmed','completed') AND start_time < ? AND end_time > ? LIMIT 1");
            $stmt->execute([(int)$doctor['id'], $data['date'], $chosen['end'], $chosen['start']]);
            if ($stmt->fetchColumn()) throw new AvailabilityError('SLOT_UNAVAILABLE', 'That time is no longer available. Please choose another time.', 409);
            $reference = generate_reference($pdo, 'appointments');
            $stamp = now_iso();
            $name = clean_text($data['name'], 100);
            $phone = clean_text($data['phone'], 30);
            $notes = $data['notes'] !== '' ? clean_text($data['notes'], 1000) : '';
            $startsAtUtc = to_utc_iso($data['date'], $chosen['start']);
            $pdo->prepare("INSERT INTO appointments (reference, service_id, doctor_id, mode, patient_type, date, start_time, end_time, starts_at_utc, status, patient_name, email, phone, contact_method, notes, source, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', ?, ?, ?, ?, ?, 'website', ?, ?)")
                ->execute([$reference, $service['id'], (int)$doctor['id'], $data['mode'], $data['patientType'], $data['date'], $chosen['start'], $chosen['end'], $startsAtUtc, $name, $data['email'], $phone, $data['contactMethod'], $notes !== '' ? $notes : null, $stamp, $stamp]);
            $booking = [
                'id' => (int)$pdo->lastInsertId(), 'reference' => $reference, 'serviceId' => $service['id'], 'doctorId' => $unassigned ? 0 : (int)$doctor['id'],
                'mode' => $data['mode'], 'patientType' => $data['patientType'], 'date' => $data['date'], 'startTime' => $chosen['start'],
                'endTime' => $chosen['end'], 'startsAtUtc' => $startsAtUtc, 'status' => 'confirmed', 'patientName' => $name, 'email' => $data['email'],
                'phone' => $phone, 'contactMethod' => $data['contactMethod'], 'notes' => $notes, 'createdAt' => $stamp,
            ];
            $assignedDoctor = $doctor;
            db_tx_commit($pdo);
        } catch (AvailabilityError $e) {
            db_tx_rollback($pdo);
            json_response(['error' => $e->getMessage(), 'code' => $e->errorCode, 'fields' => ['start' => $e->getMessage()]], $e->status);
            return;
        } catch (Throwable $e) {
            db_tx_rollback($pdo);
            throw $e;
        }
    }

    enqueue_booking_notifications($pdo, $config, $booking, $service, $assignedDoctor);
    process_outbox($pdo, $config);
    $emailStatus = get_delivery_status($pdo, 'appointment', $booking['id'], 'booking_confirmation');

    if ($unassigned) {
        $publicDoctor = ['id' => 0, 'slug' => CD_CLINIC_DOCTOR_SLUG, 'name' => CD_CLINIC_DOCTOR_NAME, 'img' => ''];
    } elseif (!$showDoctors) {
        $publicDoctor = ['id' => 0, 'slug' => '', 'name' => 'Assigned by clinic', 'img' => ''];
    } else {
        $publicDoctor = ['id' => (int)$assignedDoctor['id'], 'slug' => $assignedDoctor['slug'], 'name' => $assignedDoctor['name'], 'img' => $assignedDoctor['img'] ?? ''];
    }

    json_response([
        'reference' => $booking['reference'], 'status' => $booking['status'],
        'service' => ['slug' => $service['slug'], 'title' => $service['title'], 'durationMin' => $service['durationMin']],
        'doctor' => $publicDoctor,
        'mode' => $booking['mode'], 'modeLabel' => CD_MODE_LABELS[$booking['mode']],
        'patientType' => $booking['patientType'], 'patientTypeLabel' => CD_PATIENT_LABELS[$booking['patientType']],
        'date' => $booking['date'], 'startTime' => $booking['startTime'], 'endTime' => $booking['endTime'],
        'dateLabel' => format_date_long($booking['date']),
        'timeLabel' => format_time_12($booking['startTime']) . ' – ' . format_time_12($booking['endTime']),
        'patientName' => $booking['patientName'], 'email' => $booking['email'], 'contactMethod' => $booking['contactMethod'],
        'confirmationEmail' => ($emailStatus && $emailStatus['status'] === 'sent') ? 'sent' : 'pending',
    ], 201);
}

function api_create_contact(PDO $pdo, array $config): void {
    enforce_rate_limit($pdo, 'forms_max', 'forms:contact', 'Too many requests. Please wait a few minutes before trying again, or call our care team.');
    $in = read_json_body();
    $parsed = validate_contact($in);
    if (!$parsed['ok']) { json_response(['error' => $parsed['message'], 'code' => 'VALIDATION_ERROR', 'fields' => $parsed['fields']], 400); return; }
    $data = $parsed['data'];

    if (honeypot_filled($in)) {
        json_response(['reference' => generate_reference($pdo, 'contact_messages', 'CD-MSG-', 6), 'message' => 'Thank you for getting in touch. Our care team will reply within one working day.'], 201);
        return;
    }
    $tokenCheck = verify_form_token($data['formToken'], 'contact', $config);
    if (!$tokenCheck['ok']) { json_response(['error' => $tokenCheck['message'], 'code' => $tokenCheck['code'], 'fields' => ['_form' => $tokenCheck['message']]], 400); return; }
    $turnstile = verify_turnstile($config, $data['turnstileToken']);
    if (!$turnstile['ok']) { json_response(['error' => $turnstile['message'], 'code' => $turnstile['code'], 'fields' => ['turnstileToken' => $turnstile['message']]], 400); return; }
    if (looks_like_link_spam($data['message'])) { json_response(['error' => 'Your message looks like it contains too many links. Please remove them or contact us by phone or WhatsApp.', 'code' => 'SPAM_CONTENT', 'fields' => ['message' => 'Please remove links from your message.']], 400); return; }
    if (is_email_throttled($pdo, 'contact_messages', $data['email'], 10, 3)) { json_response(['error' => 'You have sent several messages recently. Please wait a little while or contact us by phone.', 'code' => 'EMAIL_THROTTLED'], 429); return; }

    $reference = generate_reference($pdo, 'contact_messages', 'CD-MSG-', 6);
    $stamp = now_iso();
    $name = clean_text($data['name'], 100); $phone = $data['phone'] !== '' ? clean_text($data['phone'], 30) : '';
    $messageText = clean_text($data['message'], 3000);
    $pdo->prepare("INSERT INTO contact_messages (reference, name, email, phone, subject, contact_method, message, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'new', ?)")
        ->execute([$reference, $name, $data['email'], $phone !== '' ? $phone : null, $data['subject'], $data['contactMethod'], $messageText, $stamp]);
    $message = ['id' => (int)$pdo->lastInsertId(), 'reference' => $reference, 'name' => $name, 'email' => $data['email'], 'phone' => $phone, 'subject' => $data['subject'], 'contactMethod' => $data['contactMethod'], 'message' => $messageText, 'createdAt' => $stamp];
    enqueue_contact_notifications($pdo, $config, $message);
    process_outbox($pdo, $config);

    json_response([
        'reference' => $reference, 'message' => 'Thank you for getting in touch. Our care team will reply within one working day.',
        'subjectLabel' => CD_SUBJECT_LABELS[$data['subject']], 'contactLabel' => CD_CONTACT_LABELS[$data['contactMethod']],
    ], 201);
}

function api_analytics_events(PDO $pdo, array $config): void {
    enforce_rate_limit($pdo, 'analytics_max', 'analytics:events');
    if (empty($config['analytics']['enabled'])) {
        if (PHP_SAPI !== 'cli') http_response_code(204);
        return;
    }
    $in = read_json_body();
    $input = (isset($in['events']) && is_array($in['events'])) ? array_slice($in['events'], 0, 12) : [$in];
    $allowedMeta = ['service', 'mode', 'category', 'slug', 'step', 'source'];
    $insert = $pdo->prepare('INSERT INTO analytics_events (event, path, referrer, session_id, meta_json, created_at) VALUES (?, ?, ?, ?, ?, ?)');
    $stored = 0;
    foreach ($input as $raw) {
        $e = validate_analytics_event($raw);
        if (!$e) continue;
        $path = substr(explode('?', explode('#', $e['path'])[0])[0], 0, 240);
        $ref = substr(explode('?', explode('#', $e['referrer'])[0])[0], 0, 300);
        $session = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $e['sessionId']), 0, 80);
        $meta = [];
        foreach ($allowedMeta as $key) {
            if (!array_key_exists($key, $e['meta'])) continue;
            $v = $e['meta'][$key];
            if (is_string($v)) $meta[$key] = substr($v, 0, 100);
            elseif (is_int($v) || is_float($v) || is_bool($v)) $meta[$key] = $v;
        }
        $insert->execute([$e['event'], $path, $ref !== '' ? $ref : null, $session !== '' ? $session : null, $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null, now_iso()]);
        $stored++;
    }
    json_response(['accepted' => $stored], 202);
}
