<?php
/** Request validation helpers (ported from the Zod schemas used in the Node version). */

function v_result(array $fields, ?array $data = null): array {
    $first = null;
    foreach ($fields as $msg) { if ($first === null && $msg !== '') $first = $msg; }
    return ['ok' => empty($fields), 'data' => $data ?? [], 'fields' => $fields, 'message' => $first ?? ''];
}

function v_extra_keys(array $data, array $allowed): ?string {
    foreach (array_keys($data) as $k) if (!in_array($k, $allowed, true)) return (string)$k;
    return null;
}
function v_int($v): ?int {
    if (is_int($v)) return $v;
    if (is_float($v) && floor($v) == $v) return (int)$v;
    if (is_string($v) && preg_match('/^-?\d+$/', trim($v))) return (int)$v;
    return null;
}
function v_is_email(string $v): bool { return (bool)filter_var($v, FILTER_VALIDATE_EMAIL) && strlen($v) <= 254; }
function v_is_slug(string $v): bool { return (bool)preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $v) && strlen($v) >= 2 && strlen($v) <= 90; }
function v_is_time(string $v): bool { return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v); }
function v_bool($v, bool $default = false): bool {
    if ($v === null) return $default;
    return cd_truthy($v);
}
function v_opt_text(array $d, string $key, int $max, ?string &$fields, string $label = ''): string {
    $fields = '';
    $v = $d[$key] ?? '';
    if ($v === null) return '';
    if (!is_string($v) && !is_numeric($v)) { $fields = ($label ?: $key) . ' is invalid.'; return ''; }
    $v = trim((string)$v);
    if (strlen($v) > $max) { $fields = ($label ?: $key) . ' is too long.'; return ''; }
    return $v;
}

function validate_contact(array $in): array {
    $allowed = ['name','email','phone','contactMethod','subject','message','consent','website','formToken','turnstileToken'];
    if (($extra = v_extra_keys($in, $allowed)) !== null) return v_result(['_form' => 'Unexpected field: ' . $extra]);
    $errors = [];
    $name = trim(cd_str($in['name'] ?? ''));
    if (strlen($name) < 2) $errors['name'] = 'Please enter your full name.';
    if (strlen($name) > 100) $errors['name'] = 'Name is too long.';
    $email = strtolower(trim(cd_str($in['email'] ?? '')));
    if (!v_is_email($email)) $errors['email'] = 'Please enter a valid email address.';
    $phone = trim(cd_str($in['phone'] ?? ''));
    if ($phone !== '' && (!preg_match('/^[+()\-\s\d.]{7,30}$/', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 7)) $errors['phone'] = 'Please enter a valid phone number.';
    $method = cd_str($in['contactMethod'] ?? '');
    if (!in_array($method, ['email', 'whatsapp', 'phone'], true)) $errors['contactMethod'] = 'Please choose how you would prefer us to reply.';
    $subject = cd_str($in['subject'] ?? '');
    if (!in_array($subject, ['general', 'appointments', 'billing', 'follow-up', 'feedback', 'other'], true)) $errors['subject'] = 'Please choose a subject.';
    $message = trim(cd_str($in['message'] ?? ''));
    if (strlen($message) < 10) $errors['message'] = 'Please add a little more detail (at least 10 characters).';
    elseif (strlen($message) > 3000) $errors['message'] = 'Message is too long (maximum 3000 characters).';
    if (!array_key_exists('consent', $in) || $in['consent'] !== true) $errors['consent'] = 'Please confirm that we may contact you about your message.';
    $data = [
        'name' => $name, 'email' => $email, 'phone' => $phone, 'contactMethod' => $method, 'subject' => $subject, 'message' => $message,
        'website' => cd_str($in['website'] ?? ''), 'formToken' => trim(cd_str($in['formToken'] ?? '')), 'turnstileToken' => trim(cd_str($in['turnstileToken'] ?? '')),
    ];
    return v_result($errors, $data);
}

function validate_booking(array $in): array {
    $allowed = ['service','doctorId','mode','patientType','date','start','name','email','phone','contactMethod','notes','website','formToken','turnstileToken','autoAssign'];
    if (($extra = v_extra_keys($in, $allowed)) !== null) return v_result(['_form' => 'Unexpected field: ' . $extra]);
    $errors = [];
    $service = strtolower(trim(cd_str($in['service'] ?? '')));
    if (!v_is_slug($service)) $errors['service'] = 'Please choose a service.';
    // 0 (or omitted) is allowed: the clinic will assign a doctor.
    $doctorId = v_int($in['doctorId'] ?? 0);
    if ($doctorId === null || $doctorId < 0) $errors['doctorId'] = 'Please choose a doctor or the clinic-assignment option.';
    $mode = cd_str($in['mode'] ?? '');
    if (!in_array($mode, ['in_clinic', 'telehealth'], true)) $errors['mode'] = 'Please choose a valid visit type.';
    $patientType = cd_str($in['patientType'] ?? '');
    if (!in_array($patientType, ['new', 'existing'], true)) $errors['patientType'] = 'Please tell us if you are a new or existing patient.';
    $date = cd_str($in['date'] ?? '');
    if (!is_valid_date($date)) $errors['date'] = 'Please choose a valid date.';
    $start = cd_str($in['start'] ?? '');
    if (!v_is_time($start)) $errors['start'] = 'Please choose a valid time.';
    $name = trim(cd_str($in['name'] ?? ''));
    if (strlen($name) < 2) $errors['name'] = 'Please enter your full name.';
    elseif (strlen($name) > 100) $errors['name'] = 'Name is too long.';
    $email = strtolower(trim(cd_str($in['email'] ?? '')));
    if (!v_is_email($email)) $errors['email'] = 'Please enter a valid email address.';
    $phone = trim(cd_str($in['phone'] ?? ''));
    if (!preg_match('/^[+()\-\s\d.]{7,30}$/', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 7) $errors['phone'] = 'Please enter a valid mobile number.';
    $method = cd_str($in['contactMethod'] ?? '');
    if (!in_array($method, ['whatsapp', 'email', 'phone'], true)) $errors['contactMethod'] = 'Please choose how you would prefer us to contact you.';
    $notes = trim(cd_str($in['notes'] ?? ''));
    if (strlen($notes) > 1000) $errors['notes'] = 'Notes are too long.';
    $data = [
        'service' => $service, 'doctorId' => $doctorId === null ? 0 : (int)$doctorId, 'mode' => $mode, 'patientType' => $patientType, 'date' => $date, 'start' => $start,
        'name' => $name, 'email' => $email, 'phone' => $phone, 'contactMethod' => $method, 'notes' => $notes,
        'autoAssign' => v_bool($in['autoAssign'] ?? false),
        'website' => cd_str($in['website'] ?? ''), 'formToken' => trim(cd_str($in['formToken'] ?? '')), 'turnstileToken' => trim(cd_str($in['turnstileToken'] ?? '')),
    ];
    return v_result($errors, $data);
}

function validate_login(array $in): array {
    $email = strtolower(trim(cd_str($in['email'] ?? '')));
    $password = cd_str($in['password'] ?? '');
    if (strlen($email) < 3 || $password === '' || strlen($email) > 254 || strlen($password) > 200) return v_result(['_form' => 'Please enter your email and password.']);
    return v_result([], ['email' => $email, 'password' => $password]);
}

function validate_service(array $in): array {
    $allowed = ['slug','title','category','catLabel','icon','tint','durationMin','summary','description','includes','note','featured','isActive','sortOrder','seoTitle','seoDescription'];
    if (($extra = v_extra_keys($in, $allowed)) !== null) return v_result(['_form' => 'Unexpected field: ' . $extra]);
    $errors = ['slug' => '', 'title' => '', 'category' => '', 'catLabel' => '', 'icon' => '', 'tint' => '', 'durationMin' => '', 'summary' => '', 'description' => '', 'includes' => '', 'note' => '', 'sortOrder' => '', 'seoTitle' => '', 'seoDescription' => ''];
    $slug = strtolower(trim(cd_str($in['slug'] ?? '')));
    if (!v_is_slug($slug)) $errors['slug'] = 'Use lowercase letters, numbers and single hyphens only.';
    $title = trim(cd_str($in['title'] ?? ''));
    if (strlen($title) < 2 || strlen($title) > 120) $errors['title'] = 'Title must be 2–120 characters.';
    $category = cd_str($in['category'] ?? '');
    if (!in_array($category, ['gynaecology', 'pregnancy', 'sexual', 'aftercare'], true)) $errors['category'] = 'Choose a valid category.';
    $catLabel = trim(cd_str($in['catLabel'] ?? ''));
    if (strlen($catLabel) < 2 || strlen($catLabel) > 60) $errors['catLabel'] = 'Category label must be 2–60 characters.';
    $iconName = trim(cd_str($in['icon'] ?? ''));
    if (!preg_match('/^[a-zA-Z]+$/', $iconName) || strlen($iconName) > 40) $errors['icon'] = 'Choose a valid icon.';
    $tint = cd_str($in['tint'] ?? '');
    if (!in_array($tint, ['sage', 'clay', 'gold'], true)) $errors['tint'] = 'Choose a valid tint.';
    $duration = v_int($in['durationMin'] ?? null);
    if ($duration === null || $duration < 10 || $duration > 480) $errors['durationMin'] = 'Duration must be 10–480 minutes.';
    $summary = trim(cd_str($in['summary'] ?? ''));
    if (strlen($summary) < 10 || strlen($summary) > 400) $errors['summary'] = 'Summary must be 10–400 characters.';
    $description = trim(cd_str($in['description'] ?? ''));
    if (strlen($description) > 6000) $errors['description'] = 'Description is too long.';
    $includes = [];
    if (isset($in['includes']) && $in['includes'] !== null) {
        if (!is_array($in['includes']) || count($in['includes']) > 15) $errors['includes'] = 'Included items must be a list of up to 15 entries.';
        else foreach ($in['includes'] as $item) { $t = trim(cd_str($item)); if ($t === '' || strlen($t) > 200) { $errors['includes'] = 'Each included item must be 1–200 characters.'; break; } $includes[] = $t; }
    }
    $note = '';
    if (isset($in['note']) && $in['note'] !== null) { $tmp = ''; $note = v_opt_text($in, 'note', 600, $tmp); if ($tmp !== '') $errors['note'] = $tmp; }
    $sortOrder = v_int($in['sortOrder'] ?? 0);
    if ($sortOrder === null || $sortOrder < 0 || $sortOrder > 9999) $errors['sortOrder'] = 'Sort order must be 0–9999.';
    $tmp = ''; $seoTitle = v_opt_text($in, 'seoTitle', 140, $tmp); if ($tmp !== '') $errors['seoTitle'] = $tmp;
    $tmp = ''; $seoDescription = v_opt_text($in, 'seoDescription', 300, $tmp); if ($tmp !== '') $errors['seoDescription'] = $tmp;
    $errors = array_filter($errors, static fn($m) => $m !== '');
    $data = [
        'slug' => $slug, 'title' => $title, 'category' => $category, 'catLabel' => $catLabel, 'icon' => $iconName, 'tint' => $tint,
        'durationMin' => (int)$duration, 'summary' => $summary, 'description' => $description, 'includes' => $includes, 'note' => $note,
        'featured' => v_bool($in['featured'] ?? false), 'isActive' => v_bool($in['isActive'] ?? true), 'sortOrder' => (int)$sortOrder,
        'seoTitle' => $seoTitle, 'seoDescription' => $seoDescription,
    ];
    return v_result($errors, $data);
}

function validate_doctor(array $in): array {
    $allowed = ['slug','name','role','focus','credentials','languages','bio','img','isActive','isSample','sortOrder','services'];
    if (($extra = v_extra_keys($in, $allowed)) !== null) return v_result(['_form' => 'Unexpected field: ' . $extra]);
    $errors = ['slug' => '', 'name' => '', 'role' => '', 'focus' => '', 'credentials' => '', 'languages' => '', 'bio' => '', 'img' => '', 'sortOrder' => '', 'services' => ''];
    $slug = strtolower(trim(cd_str($in['slug'] ?? '')));
    if (!v_is_slug($slug)) $errors['slug'] = 'Use lowercase letters, numbers and single hyphens only.';
    $name = trim(cd_str($in['name'] ?? '')); if (strlen($name) < 2 || strlen($name) > 100) $errors['name'] = 'Name must be 2–100 characters.';
    $role = trim(cd_str($in['role'] ?? '')); if (strlen($role) < 2 || strlen($role) > 120) $errors['role'] = 'Role must be 2–120 characters.';
    $tmp = '';
    $focus = v_opt_text($in, 'focus', 80, $tmp); if ($tmp !== '') $errors['focus'] = $tmp; $tmp = '';
    $credentials = v_opt_text($in, 'credentials', 160, $tmp); if ($tmp !== '') $errors['credentials'] = $tmp; $tmp = '';
    $languages = v_opt_text($in, 'languages', 160, $tmp); if ($tmp !== '') $errors['languages'] = $tmp; $tmp = '';
    $bio = v_opt_text($in, 'bio', 1500, $tmp); if ($tmp !== '') $errors['bio'] = $tmp; $tmp = '';
    $img = v_opt_text($in, 'img', 300, $tmp); if ($tmp !== '') $errors['img'] = $tmp;
    $sortOrder = v_int($in['sortOrder'] ?? 0); if ($sortOrder === null || $sortOrder < 0 || $sortOrder > 9999) $errors['sortOrder'] = 'Sort order must be 0–9999.';
    $services = [];
    if (isset($in['services']) && $in['services'] !== null) {
        if (!is_array($in['services']) || count($in['services']) > 50) $errors['services'] = 'Invalid services list.';
        else foreach ($in['services'] as $row) {
            if (!is_array($row)) { $errors['services'] = 'Invalid services list.'; break; }
            $sid = v_int($row['serviceId'] ?? null);
            if ($sid === null || $sid <= 0) { $errors['services'] = 'Invalid service in list.'; break; }
            $services[] = ['serviceId' => (int)$sid, 'inClinic' => v_bool($row['inClinic'] ?? false), 'telehealth' => v_bool($row['telehealth'] ?? false)];
        }
    }
    $errors = array_filter($errors, static fn($m) => $m !== '');
    return v_result($errors, [
        'slug' => $slug, 'name' => $name, 'role' => $role, 'focus' => $focus, 'credentials' => $credentials, 'languages' => $languages,
        'bio' => $bio, 'img' => $img, 'isActive' => v_bool($in['isActive'] ?? true), 'isSample' => v_bool($in['isSample'] ?? false),
        'sortOrder' => (int)$sortOrder, 'services' => $services,
    ]);
}

function validate_schedule(array $in): array {
    $errors = [];
    $rules = [];
    if (!isset($in['rules']) || !is_array($in['rules']) || count($in['rules']) > 14) {
        return v_result(['rules' => 'Please provide a valid weekly schedule.']);
    }
    $days = [];
    foreach ($in['rules'] as $r) {
        if (!is_array($r)) { $errors['rules'] = 'Invalid schedule rule.'; break; }
        $wd = v_int($r['weekday'] ?? null);
        $start = cd_str($r['startTime'] ?? ''); $end = cd_str($r['endTime'] ?? '');
        if ($wd === null || $wd < 0 || $wd > 6 || !v_is_time($start) || !v_is_time($end)) { $errors['rules'] = 'Use valid weekdays and HH:MM times.'; break; }
        if (isset($days[$wd])) { $errors['rules'] = 'Only one time window per weekday is supported.'; break; }
        $days[$wd] = true;
        if (minutes_from_time($end) <= minutes_from_time($start)) { $errors['rules'] = 'End time must be after start time.'; break; }
        $rules[] = ['weekday' => $wd, 'startTime' => $start, 'endTime' => $end];
    }
    return v_result($errors, ['rules' => $rules]);
}

function validate_time_off(array $in): array {
    $errors = [];
    $start = cd_str($in['startDate'] ?? ''); $end = cd_str($in['endDate'] ?? '');
    if (!is_valid_date($start)) $errors['startDate'] = 'Please choose a valid start date.';
    if (!is_valid_date($end)) $errors['endDate'] = 'Please choose a valid end date.';
    if (!$errors && $end < $start) $errors['endDate'] = 'End date must be on or after the start date.';
    $tmp = ''; $reason = v_opt_text($in, 'reason', 200, $tmp); if ($tmp !== '') $errors['reason'] = $tmp;
    return v_result($errors, ['startDate' => $start, 'endDate' => $end, 'reason' => $reason]);
}

function validate_testimonial(array $in): array {
    $allowed = ['initial','patientLabel','serviceLabel','quote','isVerified','consentReference','sortOrder'];
    if (($extra = v_extra_keys($in, $allowed)) !== null) return v_result(['_form' => 'Unexpected field: ' . $extra]);
    $errors = ['initial' => '', 'patientLabel' => '', 'serviceLabel' => '', 'quote' => '', 'consentReference' => '', 'sortOrder' => ''];
    $initial = trim(cd_str($in['initial'] ?? '')); if (strlen($initial) < 1 || strlen($initial) > 2) $errors['initial'] = 'Initials must be 1–2 characters.';
    $label = trim(cd_str($in['patientLabel'] ?? '')); if (strlen($label) < 2 || strlen($label) > 80) $errors['patientLabel'] = 'Patient label must be 2–80 characters.';
    $service = v_opt_text($in, 'serviceLabel', 100, $tmp); if ($tmp !== '') $errors['serviceLabel'] = $tmp;
    $quote = trim(cd_str($in['quote'] ?? '')); if (strlen($quote) < 20 || strlen($quote) > 700) $errors['quote'] = 'Quote must be 20–700 characters.';
    $verified = v_bool($in['isVerified'] ?? false);
    $consent = v_opt_text($in, 'consentReference', 200, $tmp); if ($tmp !== '') $errors['consentReference'] = $tmp;
    if ($verified && strlen($consent) < 3) { $errors['consentReference'] = 'Add a written-consent reference before verifying and publishing a patient story.'; }
    $sortOrder = v_int($in['sortOrder'] ?? 0); if ($sortOrder === null || $sortOrder < 0 || $sortOrder > 9999) $errors['sortOrder'] = 'Sort order must be 0–9999.';
    $errors = array_filter($errors, static fn($m) => $m !== '');
    return v_result($errors, ['initial' => $initial, 'patientLabel' => $label, 'serviceLabel' => $service, 'quote' => $quote, 'isVerified' => $verified, 'consentReference' => $consent, 'sortOrder' => (int)$sortOrder]);
}

function validate_article(array $in): array {
    $allowed = ['slug','title','category','excerpt','coverImage','author','contentMd','status','publishedAt','seoTitle','seoDescription'];
    if (($extra = v_extra_keys($in, $allowed)) !== null) return v_result(['_form' => 'Unexpected field: ' . $extra]);
    $errors = ['slug' => '', 'title' => '', 'category' => '', 'excerpt' => '', 'coverImage' => '', 'author' => '', 'contentMd' => '', 'status' => '', 'seoTitle' => '', 'seoDescription' => ''];
    $slug = strtolower(trim(cd_str($in['slug'] ?? ''))); if (!v_is_slug($slug)) $errors['slug'] = 'Use lowercase letters, numbers and single hyphens only.';
    $title = trim(cd_str($in['title'] ?? '')); if (strlen($title) < 4 || strlen($title) > 160) $errors['title'] = 'Title must be 4–160 characters.';
    $category = trim(cd_str($in['category'] ?? '')); if (strlen($category) < 2 || strlen($category) > 60) $errors['category'] = 'Category must be 2–60 characters.';
    $excerpt = trim(cd_str($in['excerpt'] ?? '')); if (strlen($excerpt) < 20 || strlen($excerpt) > 500) $errors['excerpt'] = 'Excerpt must be 20–500 characters.';
    $tmp = ''; $cover = v_opt_text($in, 'coverImage', 400, $tmp); if ($tmp !== '') $errors['coverImage'] = $tmp; $tmp = '';
    $author = trim(cd_str($in['author'] ?? '')) ?: 'Caring Doc Medical Team'; if (strlen($author) < 2 || strlen($author) > 100) $errors['author'] = 'Author must be 2–100 characters.';
    $content = cd_str($in['contentMd'] ?? ''); if (strlen($content) < 40 || strlen($content) > 60000) $errors['contentMd'] = 'Content must be 40–60,000 characters.';
    $status = cd_str($in['status'] ?? 'draft'); if (!in_array($status, ['draft', 'published'], true)) $errors['status'] = 'Choose draft or published.';
    $tmp = ''; $seoTitle = v_opt_text($in, 'seoTitle', 140, $tmp); if ($tmp !== '') $errors['seoTitle'] = $tmp; $tmp = '';
    $seoDescription = v_opt_text($in, 'seoDescription', 300, $tmp); if ($tmp !== '') $errors['seoDescription'] = $tmp;
    $publishedAt = isset($in['publishedAt']) && $in['publishedAt'] !== null ? trim(cd_str($in['publishedAt'])) : '';
    if (strlen($publishedAt) > 40) $errors['publishedAt'] = 'Invalid publish date.';
    $errors = array_filter($errors, static fn($m) => $m !== '');
    return v_result($errors, [
        'slug' => $slug, 'title' => $title, 'category' => $category, 'excerpt' => $excerpt, 'coverImage' => $cover, 'author' => $author,
        'contentMd' => $content, 'status' => $status, 'publishedAt' => $publishedAt, 'seoTitle' => $seoTitle, 'seoDescription' => $seoDescription,
    ]);
}

function validate_appointment_status(array $in): array {
    $status = cd_str($in['status'] ?? '');
    if (!in_array($status, ['cancelled', 'completed', 'no_show'], true)) return v_result(['status' => 'Choose a valid status.']);
    $reason = trim(cd_str($in['reason'] ?? '')); if (strlen($reason) > 300) return v_result(['reason' => 'Reason is too long.']);
    return v_result([], ['status' => $status, 'reason' => $reason]);
}

function validate_message_status(array $in): array {
    $status = cd_str($in['status'] ?? '');
    if (!in_array($status, ['new', 'read', 'archived'], true)) return v_result(['status' => 'Choose a valid status.']);
    return v_result([], ['status' => $status]);
}

function validate_clinic_settings(array $in): array {
    $allowed = ['phone', 'whatsapp', 'email', 'inboxEmail', 'addressLine1', 'addressArea', 'addressCity', 'addressCountry', 'mapsUrl', 'emergencyPhone', 'showDoctors', 'hours'];
    if (($extra = v_extra_keys($in, $allowed)) !== null) return v_result(['_form' => 'Unexpected field: ' . $extra]);
    $errors = [];
    $phone = trim(cd_str($in['phone'] ?? ''));
    if (!preg_match('/^[+()\-\s\d.]{7,30}$/', $phone) || strlen(preg_replace('/\D/', '', $phone)) < 7) {
        $errors['phone'] = 'Enter a valid phone number (at least 7 digits).';
    }
    $whatsapp = trim(cd_str($in['whatsapp'] ?? ''));
    if ($whatsapp !== '' && (!preg_match('/^[+()\-\s\d.]{7,30}$/', $whatsapp) || strlen(preg_replace('/\D/', '', $whatsapp)) < 7)) {
        $errors['whatsapp'] = 'Enter a valid WhatsApp number, or leave it blank to use the main phone number.';
    }
    $email = strtolower(trim(cd_str($in['email'] ?? '')));
    if (!v_is_email($email)) $errors['email'] = 'Enter a valid public email address.';
    $inboxEmail = strtolower(trim(cd_str($in['inboxEmail'] ?? '')));
    if (!v_is_email($inboxEmail)) $errors['inboxEmail'] = 'Enter a valid notification inbox email address.';
    $addressLine1 = trim(cd_str($in['addressLine1'] ?? ''));
    if (strlen($addressLine1) < 2 || strlen($addressLine1) > 160) $errors['addressLine1'] = 'Enter the street address or building (2–160 characters).';
    $addressArea = trim(cd_str($in['addressArea'] ?? ''));
    if (strlen($addressArea) > 100) $errors['addressArea'] = 'Area is too long (maximum 100 characters).';
    $addressCity = trim(cd_str($in['addressCity'] ?? ''));
    if (strlen($addressCity) < 2 || strlen($addressCity) > 100) $errors['addressCity'] = 'Enter the city (2–100 characters).';
    $addressCountry = trim(cd_str($in['addressCountry'] ?? ''));
    if (strlen($addressCountry) < 2 || strlen($addressCountry) > 100) $errors['addressCountry'] = 'Enter the country (2–100 characters).';
    $mapsUrl = trim(cd_str($in['mapsUrl'] ?? ''));
    if ($mapsUrl !== '') {
        $scheme = strtolower((string)parse_url($mapsUrl, PHP_URL_SCHEME));
        if (strlen($mapsUrl) > 500 || !filter_var($mapsUrl, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
            $errors['mapsUrl'] = 'Enter a full Google Maps link starting with https://, or leave blank to generate one automatically.';
        }
    }
    $emergencyPhone = trim(cd_str($in['emergencyPhone'] ?? ''));
    if (!preg_match('/^[+()\-\s\d.]{2,20}$/', $emergencyPhone) || strlen(preg_replace('/\D/', '', $emergencyPhone)) < 2) {
        $errors['emergencyPhone'] = 'Enter a valid emergency number (for example 998).';
    }
    // Omit showDoctors -> keep doctors visible (backwards-compatible for API callers).
    $showDoctors = array_key_exists('showDoctors', $in) ? cd_truthy($in['showDoctors']) : true;

    $hoursInput = $in['hours'] ?? null;
    $hours = [];
    if (!is_array($hoursInput)) {
        $errors['hours'] = 'Please set the opening hours for each day.';
    } else {
        foreach (cd_settings_days() as $day => $label) {
            $dayInput = (isset($hoursInput[$day]) && is_array($hoursInput[$day])) ? $hoursInput[$day] : null;
            if ($dayInput === null) {
                $errors['hours.' . $day] = 'Choose opening and closing times for ' . $label . '.';
                $hours[$day] = ['closed' => true, 'open' => '', 'close' => ''];
                continue;
            }
            $closed = !empty($dayInput['closed']) && cd_truthy($dayInput['closed']);
            if ($closed) {
                $hours[$day] = ['closed' => true, 'open' => '', 'close' => ''];
                continue;
            }
            $open = trim(cd_str($dayInput['open'] ?? ''));
            $close = trim(cd_str($dayInput['close'] ?? ''));
            if (!v_is_time($open) || !v_is_time($close)) {
                $errors['hours.' . $day] = 'Choose valid opening and closing times for ' . $label . '.';
            } elseif (minutes_from_time($open) >= minutes_from_time($close)) {
                $errors['hours.' . $day] = $label . ' closing time must be after the opening time.';
            }
            $hours[$day] = ['closed' => false, 'open' => $open, 'close' => $close];
        }
    }

    $data = [
        'phone' => $phone, 'whatsapp' => $whatsapp, 'email' => $email, 'inboxEmail' => $inboxEmail,
        'addressLine1' => $addressLine1, 'addressArea' => $addressArea, 'addressCity' => $addressCity, 'addressCountry' => $addressCountry,
        'mapsUrl' => $mapsUrl, 'emergencyPhone' => $emergencyPhone, 'showDoctors' => $showDoctors, 'hours' => $hours,
    ];
    return v_result($errors, $data);
}

function validate_home_sections(array $in): array {
    if (($extra = v_extra_keys($in, ['sections'])) !== null) return v_result(['_form' => 'Unexpected field: ' . $extra]);
    if (!isset($in['sections']) || !is_array($in['sections'])) return v_result(['sections' => 'Choose the homepage sections to keep.']);
    $items = array_values($in['sections']);
    if (count($items) > 40) return v_result(['sections' => 'You can have at most 40 sections on the home page.']);
    $types = cd_home_section_types();
    $errors = [];
    $out = [];
    $seen = [];
    $pairsByType = [
        'hero' => [['primary_label', 'primary_url', 'primary button'], ['secondary_label', 'secondary_url', 'secondary button']],
        'services' => [['button_label', 'button_url', 'top button'], ['foot_link_label', 'foot_link_url', 'footer link']],
        'difference' => [['signature_link_label', 'signature_link_url', 'signature link']],
        'team' => [['button_label', 'button_url', 'button']],
        'cta' => [['primary_label', 'primary_url', 'primary button']],
        'custom' => [['buttonLabel', 'buttonUrl', 'button']],
    ];

    foreach ($items as $item) {
        if (!is_array($item)) { $errors['sections'] = 'One of the sections is invalid.'; continue; }
        $type = trim(cd_str($item['type'] ?? ''));
        if (!isset($types[$type])) { $errors['sections'] = 'One of the sections has an unknown type.'; continue; }
        $id = trim(cd_str($item['id'] ?? ''));
        if (!preg_match('/^[a-z0-9][a-z0-9-]{0,48}$/', $id)) $id = $type . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
        $base = $id;
        $n = 2;
        while (isset($seen[$id])) $id = $base . '-' . $n++;
        $seen[$id] = true;

        $allowedItem = ['id', 'type', 'fields'];
        if ($type === 'custom') $allowedItem = array_merge($allowedItem, ['eyebrow', 'title', 'text', 'buttonLabel', 'buttonUrl', 'tone']);
        if (($extraItem = v_extra_keys($item, $allowedItem)) !== null) { $errors['sections'] = 'Unexpected field in section: ' . $extraItem; continue; }

        $provided = [];
        if (array_key_exists('fields', $item)) {
            if (!is_array($item['fields'])) { $errors['sections'] = 'Section fields must be a key/value object.'; continue; }
            $provided = $item['fields'];
        } elseif ($type === 'custom') {
            // Backwards compatibility for custom sections saved before fields were grouped.
            foreach (['eyebrow', 'title', 'text', 'buttonLabel', 'buttonUrl', 'tone'] as $legacyKey) {
                if (array_key_exists($legacyKey, $item)) $provided[$legacyKey] = $item[$legacyKey];
            }
        }

        $schemaFields = [];
        foreach (cd_home_section_fields($type) as $def) $schemaFields[$def['key']] = $def;
        foreach (array_keys($provided) as $providedKey) {
            if (!isset($schemaFields[$providedKey])) { $errors['sections'] = 'Unknown field for section: ' . $providedKey; continue 2; }
        }

        $values = cd_home_section_defaults($type);
        foreach ($schemaFields as $key => $def) {
            if (!array_key_exists($key, $provided)) continue;
            $raw = $provided[$key];
            if ($raw === null) $raw = '';
            if (!is_string($raw) && !is_numeric($raw) && !is_bool($raw)) { $errors[$key] = $def['label'] . ' is invalid.'; continue; }
            $value = is_bool($raw) ? ($raw ? '1' : '') : trim((string)$raw);
            $max = (int)($def['max'] ?? 200);
            if (strlen($value) > $max) { $errors[$key] = $def['label'] . ' must be ' . $max . ' characters or fewer.'; $values[$key] = $value; continue; }
            if (!empty($def['required']) && $value === '') { $errors[$key] = $def['label'] . ' is required.'; $values[$key] = $value; continue; }
            if ($def['type'] === 'url' && $value !== '' && !cd_home_is_safe_url($value)) {
                $errors[$key] = 'Enter a valid link: booking.html, /booking.html, https://..., mailto: or tel:.';
            }
            if ($def['type'] === 'image' && $value !== '' && !cd_home_is_safe_image($value)) {
                $errors[$key] = 'Enter a valid image path like assets/img/photo.jpg, /assets/img/photo.jpg or an https:// link.';
            }
            if ($def['type'] === 'select') {
                $allowedValues = array_column($def['options'] ?? [], 'value');
                if (!in_array($value, $allowedValues, true)) $errors[$key] = 'Choose a valid option.';
            }
            $values[$key] = $value;
        }

        foreach ($pairsByType[$type] ?? [] as [$labelKey, $urlKey, $pairName]) {
            $label = trim((string)($values[$labelKey] ?? ''));
            $url = trim((string)($values[$urlKey] ?? ''));
            if ($label !== '' && $url === '') $errors[$urlKey] = 'Add a link for the ' . $pairName . ', or clear its label.';
            if ($url !== '' && $label === '') $errors[$labelKey] = 'Add a label for the ' . $pairName . ', or clear its link.';
        }

        $out[] = ['id' => $id, 'type' => $type, 'fields' => $values];
    }
    return v_result($errors, ['sections' => $out]);
}

function validate_analytics_event($in): ?array {
    if (!is_array($in)) return null;
    $event = cd_str($in['event'] ?? '');
    if (!in_array($event, ['page_view', 'booking_started', 'booking_confirmed', 'contact_submitted', 'whatsapp_click', 'journal_read'], true)) return null;
    $path = trim(cd_str($in['path'] ?? '')); $referrer = trim(cd_str($in['referrer'] ?? '')); $session = trim(cd_str($in['sessionId'] ?? ''));
    if (strlen($path) > 240 || strlen($referrer) > 300 || strlen($session) > 80) return null;
    $meta = [];
    if (isset($in['meta']) && is_array($in['meta'])) {
        foreach ($in['meta'] as $k => $v) {
            if (!is_string($k) || !(is_string($v) || is_int($v) || is_float($v) || is_bool($v))) return null;
            $meta[$k] = $v;
        }
    }
    return ['event' => $event, 'path' => $path, 'referrer' => $referrer, 'sessionId' => $session, 'meta' => $meta];
}
