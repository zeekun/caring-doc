<?php
/**
 * Clinic settings CMS.
 *
 * Contact details, address and opening hours are stored as one JSON record in
 * the `meta` table (`clinic_settings`). On boot they override the defaults from
 * config.php, so clinic staff can edit the website without touching code.
 */

function cd_settings_days(): array {
    return [
        'monday' => 'Monday',
        'tuesday' => 'Tuesday',
        'wednesday' => 'Wednesday',
        'thursday' => 'Thursday',
        'friday' => 'Friday',
        'saturday' => 'Saturday',
        'sunday' => 'Sunday',
    ];
}

function cd_default_clinic_hours(): array {
    return [
        'monday' => ['closed' => false, 'open' => '08:00', 'close' => '18:00'],
        'tuesday' => ['closed' => false, 'open' => '08:00', 'close' => '18:00'],
        'wednesday' => ['closed' => false, 'open' => '08:00', 'close' => '18:00'],
        'thursday' => ['closed' => false, 'open' => '08:00', 'close' => '18:00'],
        'friday' => ['closed' => false, 'open' => '08:00', 'close' => '18:00'],
        'saturday' => ['closed' => false, 'open' => '09:00', 'close' => '16:00'],
        'sunday' => ['closed' => true, 'open' => '', 'close' => ''],
    ];
}

function cd_normalize_clinic_hours($hours): array {
    $defaults = cd_default_clinic_hours();
    $out = [];
    foreach (cd_settings_days() as $key => $label) {
        $src = (is_array($hours) && isset($hours[$key]) && is_array($hours[$key])) ? $hours[$key] : ($defaults[$key] ?? ['closed' => true, 'open' => '', 'close' => '']);
        $closed = !empty($src['closed']);
        $open = $closed ? '' : trim((string)($src['open'] ?? ''));
        $close = $closed ? '' : trim((string)($src['close'] ?? ''));
        if (!$closed && (!is_valid_time($open) || !is_valid_time($close) || minutes_from_time($open) >= minutes_from_time($close))) {
            $fallback = $defaults[$key];
            $closed = !empty($fallback['closed']);
            $open = $closed ? '' : $fallback['open'];
            $close = $closed ? '' : $fallback['close'];
        }
        $out[$key] = ['closed' => $closed, 'open' => $open, 'close' => $close];
    }
    return $out;
}

function cd_default_clinic_settings(array $config): array {
    $clinic = $config['clinic'] ?? [];
    $email = (string)($clinic['email'] ?? 'hello@caringdoc.ae');
    $inbox = (string)($config['clinic_inbox'] ?? $email);
    $hours = (isset($clinic['hours_detail']) && is_array($clinic['hours_detail'])) ? $clinic['hours_detail'] : null;
    return [
        'phone' => (string)($clinic['phone'] ?? '+971 4 555 0142'),
        'whatsapp' => (string)($clinic['whatsapp'] ?? ''),
        'email' => $email,
        'inboxEmail' => $inbox !== '' ? $inbox : $email,
        'addressLine1' => (string)($clinic['address_line1'] ?? 'Al Wasl Road'),
        'addressArea' => (string)($clinic['area'] ?? 'Jumeirah'),
        'addressCity' => (string)($clinic['city'] ?? 'Dubai'),
        'addressCountry' => (string)($clinic['country'] ?? 'United Arab Emirates'),
        'mapsUrl' => (string)($clinic['maps_url'] ?? ''),
        'emergencyPhone' => (string)($clinic['emergency_phone'] ?? '998'),
        'showDoctors' => array_key_exists('show_doctors', $clinic) ? !empty($clinic['show_doctors']) : true,
        'hours' => cd_normalize_clinic_hours($hours),
    ];
}

/** Saved settings merged over config defaults. */
function cd_clinic_settings(PDO $pdo, array $config): array {
    // Keep the raw (un-derived) defaults so optional values like an empty
    // maps_url stay empty in the admin form instead of storing a generated URL.
    $settings = (isset($config['clinic_settings']) && is_array($config['clinic_settings']))
        ? $config['clinic_settings']
        : cd_default_clinic_settings($config);
    $raw = meta_get($pdo, 'clinic_settings');
    if ($raw === null || $raw === '') return $settings;
    $stored = json_decode($raw, true);
    if (!is_array($stored)) return $settings;
    foreach (['phone', 'whatsapp', 'email', 'inboxEmail', 'addressLine1', 'addressArea', 'addressCity', 'addressCountry', 'mapsUrl', 'emergencyPhone'] as $key) {
        if (array_key_exists($key, $stored) && (is_string($stored[$key]) || is_numeric($stored[$key]))) {
            $settings[$key] = trim((string)$stored[$key]);
        }
    }
    if (array_key_exists('showDoctors', $stored)) {
        $settings['showDoctors'] = cd_truthy($stored['showDoctors']);
    }
    if (isset($stored['hours']) && is_array($stored['hours'])) {
        $settings['hours'] = cd_normalize_clinic_hours($stored['hours']);
    }
    return $settings;
}

function cd_clinic_settings_meta(PDO $pdo): array {
    return [
        'updatedAt' => meta_get($pdo, 'clinic_settings_updated_at'),
        'updatedBy' => meta_get($pdo, 'clinic_settings_updated_by'),
    ];
}

function cd_save_clinic_settings(PDO $pdo, array $settings, string $updatedBy = ''): void {
    meta_set($pdo, 'clinic_settings', (string)json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    meta_set($pdo, 'clinic_settings_updated_at', now_iso());
    meta_set($pdo, 'clinic_settings_updated_by', $updatedBy);
}

/** Convert API/storage settings into the derived shape consumed by templates. */
function cd_clinic_derive(array $settings): array {
    $phone = trim((string)($settings['phone'] ?? ''));
    $whatsapp = trim((string)($settings['whatsapp'] ?? ''));
    if ($whatsapp === '') $whatsapp = $phone;
    $derived = [
        'phone' => $phone,
        'whatsapp' => $whatsapp,
        'email' => trim((string)($settings['email'] ?? '')),
        'inbox_email' => trim((string)($settings['inboxEmail'] ?? '')),
        'address_line1' => trim((string)($settings['addressLine1'] ?? '')),
        'area' => trim((string)($settings['addressArea'] ?? '')),
        'city' => trim((string)($settings['addressCity'] ?? '')),
        'country' => trim((string)($settings['addressCountry'] ?? '')),
        'maps_url' => trim((string)($settings['mapsUrl'] ?? '')),
        'emergency_phone' => trim((string)($settings['emergencyPhone'] ?? '')) ?: '998',
        'show_doctors' => array_key_exists('showDoctors', $settings) ? !empty($settings['showDoctors']) : true,
        'hours_detail' => cd_normalize_clinic_hours($settings['hours'] ?? null),
    ];
    $derived['address'] = cd_clinic_address_inline($derived);
    $derived['location'] = cd_clinic_location($derived);
    $derived['address_short'] = cd_clinic_address_short($derived);
    $derived['maps_url'] = cd_clinic_map_url($derived);
    $derived['hours'] = cd_clinic_hours_short($derived['hours_detail']);
    return $derived;
}

function cd_apply_clinic_settings(PDO $pdo, array $config): array {
    $settings = cd_clinic_settings($pdo, $config);
    $derived = cd_clinic_derive($settings);
    $derived['name'] = (string)($config['clinic']['name'] ?? 'Caring Doc');
    $config['clinic'] = array_merge($config['clinic'] ?? [], $derived);
    $config['clinic_inbox'] = $derived['inbox_email'] !== '' ? $derived['inbox_email'] : $derived['email'];
    $config['clinic_settings'] = $settings;
    return $config;
}

/* -------------------------------------------------------------------------- */
/* Display helpers                                                            */
/* -------------------------------------------------------------------------- */

function cd_clinic_address_lines(array $clinic): array {
    $line1 = trim((string)($clinic['address_line1'] ?? ''));
    $area = trim((string)($clinic['area'] ?? ''));
    $city = trim((string)($clinic['city'] ?? ''));
    $country = trim((string)($clinic['country'] ?? ''));
    $first = implode(', ', array_filter([$line1, $area], static fn($v) => $v !== ''));
    $second = implode(', ', array_filter([$city, $country], static fn($v) => $v !== ''));
    return array_values(array_filter([$first, $second], static fn($v) => $v !== ''));
}

function cd_clinic_address_inline(array $clinic): string {
    return implode(', ', cd_clinic_address_lines($clinic));
}

function cd_clinic_address_short(array $clinic): string {
    $parts = array_filter([
        trim((string)($clinic['address_line1'] ?? '')),
        trim((string)($clinic['area'] ?? '')),
        trim((string)($clinic['city'] ?? '')),
    ], static fn($v) => $v !== '');
    $short = implode(', ', $parts);
    return $short !== '' ? $short : cd_clinic_address_inline($clinic);
}

function cd_clinic_location(array $clinic): string {
    $area = trim((string)($clinic['area'] ?? ''));
    $city = trim((string)($clinic['city'] ?? ''));
    $parts = [];
    if ($area !== '') $parts[] = $area;
    if ($city !== '' && strcasecmp($city, $area) !== 0) $parts[] = $city;
    return implode(', ', $parts);
}

function cd_clinic_map_url(array $clinic): string {
    $url = trim((string)($clinic['maps_url'] ?? ''));
    if ($url !== '') return $url;
    return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(cd_clinic_address_inline($clinic));
}

function cd_clinic_hours_groups(array $hours): array {
    $days = cd_settings_days();
    $keys = array_keys($days);
    $normalized = cd_normalize_clinic_hours($hours);
    $groups = [];
    $i = 0;
    $total = count($keys);
    while ($i < $total) {
        $startKey = $keys[$i];
        $current = $normalized[$startKey];
        $groupKeys = [$startKey];
        $j = $i + 1;
        while ($j < $total) {
            $next = $normalized[$keys[$j]];
            $same = ((bool)$next['closed'] === (bool)$current['closed'])
                && ($current['closed'] || ($next['open'] === $current['open'] && $next['close'] === $current['close']));
            if (!$same) break;
            $groupKeys[] = $keys[$j];
            $j++;
        }
        $groups[] = ['keys' => $groupKeys, 'closed' => !empty($current['closed']), 'open' => $current['open'], 'close' => $current['close']];
        $i = $j;
    }
    return $groups;
}

function cd_clinic_hours_rows(array $hours, bool $longDays = false): array {
    $days = cd_settings_days();
    $rows = [];
    foreach (cd_clinic_hours_groups($hours) as $group) {
        $labels = array_map(static fn($k) => $longDays ? $days[$k] : substr($days[$k], 0, 3), $group['keys']);
        if (count($labels) === 1) $label = $labels[0];
        elseif (count($labels) === 2) $label = $labels[0] . ' – ' . $labels[1];
        else $label = $labels[0] . ' – ' . end($labels);
        $value = $group['closed'] ? 'Closed' : format_time_12($group['open']) . ' – ' . format_time_12($group['close']);
        $rows[] = [
            'label' => $label,
            'value' => $value,
            'closed' => $group['closed'],
            'open' => $group['open'],
            'close' => $group['close'],
            'days' => $group['keys'],
        ];
    }
    return $rows;
}

function cd_clinic_hours_dl(array $hours, bool $longDays = false, string $class = 'footer-hours'): string {
    $html = '<dl class="' . e($class) . '">';
    foreach (cd_clinic_hours_rows($hours, $longDays) as $row) {
        $html .= '<dt>' . e($row['label']) . '</dt><dd>' . e($row['value']) . '</dd>';
    }
    return $html . '</dl>';
}

function cd_clinic_short_time(string $hhmm): string {
    if (!preg_match('/^(\d{2}):(\d{2})$/', $hhmm, $m)) return $hhmm;
    return ((int)$m[1]) . ':' . $m[2];
}

function cd_clinic_hours_short(array $hours): string {
    $parts = [];
    foreach (cd_clinic_hours_rows($hours, false) as $row) {
        $label = str_replace(' – ', '–', $row['label']);
        if ($row['closed']) $parts[] = $label . ' closed';
        else $parts[] = $label . ' ' . cd_clinic_short_time($row['open']) . '–' . cd_clinic_short_time($row['close']);
    }
    return implode(' · ', $parts);
}

function cd_clinic_opening_hours_schema(array $hours): array {
    $days = cd_settings_days();
    $specs = [];
    foreach (cd_clinic_hours_groups($hours) as $group) {
        if ($group['closed']) continue;
        $names = array_map(static fn($k) => $days[$k], $group['keys']);
        $specs[] = [
            '@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => count($names) === 1 ? $names[0] : $names,
            'opens' => $group['open'],
            'closes' => $group['close'],
        ];
    }
    return $specs;
}

function cd_clinic_postal_address(array $clinic): array {
    $country = trim((string)($clinic['country'] ?? ''));
    $countryKey = strtolower(str_replace('.', '', $country));
    $countryCode = in_array($countryKey, ['uae', 'united arab emirates', 'ae'], true) ? 'AE' : $country;
    return [
        '@type' => 'PostalAddress',
        'streetAddress' => trim((string)($clinic['address_line1'] ?? '')),
        'addressLocality' => cd_clinic_location($clinic),
        'addressCountry' => $countryCode,
    ];
}

/** Replace legacy location phrases in plain text (for meta titles, JSON-LD, etc.). */
function cd_clinic_localize_text(string $text, array $config): string {
    if ($text === '') return $text;
    $clinic = $config['clinic'] ?? [];
    $line1 = trim((string)($clinic['address_line1'] ?? ''));
    $area = trim((string)($clinic['area'] ?? ''));
    $city = trim((string)($clinic['city'] ?? ''));
    $areaDisplay = $area !== '' ? $area : $city;
    $location = cd_clinic_location($clinic);
    return strtr($text, [
        'Caring Doc Dubai' => trim(($clinic['name'] ?? 'Caring Doc') . ($city !== '' ? ' ' . $city : '')),
        'Jumeirah, Dubai' => $location,
        'Jumeirah' => $areaDisplay,
        'Al Wasl Road' => $line1,
    ]);
}

/* -------------------------------------------------------------------------- */
/* Public HTML replacements                                                   */
/* -------------------------------------------------------------------------- */

function cd_inject_clinic_meta(string $html, array $config): string {
    if (strpos($html, 'name="clinic-phone"') !== false) return $html;
    $meta = '  <meta name="clinic-phone" content="' . e($config['clinic']['phone'] ?? '') . '">' . "\n"
        . '  <meta name="clinic-doctors-visible" content="' . (!empty($config['clinic']['show_doctors']) ? '1' : '0') . '">' . "\n";
    return preg_replace('#</head>#i', $meta . '</head>', $html, 1) ?? $html;
}

/**
 * Replace legacy hardcoded contact/address/hours snippets in static shells and
 * views with the saved clinic settings. JSON-LD blocks are left untouched
 * because those are generated directly from settings.
 */
function cd_apply_clinic_replacements(string $html, array $config): string {
    $clinic = $config['clinic'] ?? [];
    $parts = preg_split('#(<script\b[^>]*type=["\']application/ld\+json["\'][^>]*>.*?</script>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false) $parts = [$html];

    $phone = (string)($clinic['phone'] ?? '');
    $email = (string)($clinic['email'] ?? '');
    $whatsappDigits = preg_replace('/\D+/', '', (string)($clinic['whatsapp'] ?? $phone));
    $line1 = trim((string)($clinic['address_line1'] ?? ''));
    $area = trim((string)($clinic['area'] ?? ''));
    $city = trim((string)($clinic['city'] ?? ''));
    $location = cd_clinic_location($clinic);
    $areaDisplay = $area !== '' ? $area : $city;
    $addressLines = cd_clinic_address_lines($clinic);
    $addressHtml = implode('<br>', array_map('e', $addressLines));
    $addressInline = e(cd_clinic_address_inline($clinic));
    $emergency = trim((string)($clinic['emergency_phone'] ?? '998')) ?: '998';
    $emergencyTel = 'tel:' . preg_replace('/[^\d+]/', '', $emergency);
    $mapUrl = e(cd_clinic_map_url($clinic));
    $streetArea = e($line1 . ($area !== '' ? ', ' . $area : ''));
    $oldMapUrl = 'https://www.google.com/maps/search/?api=1&query=Al+Wasl+Road+Jumeirah+Dubai';

    $replace = [
        'Al Wasl Road, Jumeirah<br>Dubai, United Arab Emirates' => $addressHtml,
        'Al Wasl Road, Jumeirah, Dubai, United Arab Emirates' => $addressInline,
        'Al Wasl Road, Jumeirah, Dubai, UAE' => $addressInline,
        'Al Wasl Road, Jumeirah' => $streetArea,
        'AL WASL ROAD' => e(strtoupper($line1)),
        'Al Wasl Road' => e($line1),
        'JUMEIRAH' => e(strtoupper($areaDisplay)),
        'Jumeirah, Dubai' => e($location),
        'Jumeirah' => e($areaDisplay),
        'Caring Doc Dubai' => e(($clinic['name'] ?? 'Caring Doc') . ($city !== '' ? ' ' . $city : '')),
        $oldMapUrl => $mapUrl,
        '+971 4 555 0142' => e($phone),
        'tel:+97145550142' => e(tel_href($clinic)),
        'https://wa.me/97145550142' => 'https://wa.me/' . $whatsappDigits,
        'hello@caringdoc.ae' => e($email),
        'tel:998' => e($emergencyTel),
    ];

    $out = '';
    foreach ($parts as $i => $part) {
        if ($i % 2 === 1) {
            $out .= $part;
            continue;
        }
        $part = strtr($part, $replace);
        $part = preg_replace_callback('/(?<![\d])998(?![\d])/', static fn() => e($emergency), $part) ?? $part;
        $out .= $part;
    }
    return str_replace('__BASE_URL__', (string)($config['public_base_url'] ?? ''), $out);
}
