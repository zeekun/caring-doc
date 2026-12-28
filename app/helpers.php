<?php
/** Caring Doc — shared helpers and Dubai time utilities. */

require_once __DIR__ . '/icons.php';

function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now_iso(): string {
    return gmdate('Y-m-d\TH:i:s\Z');
}

function now_ms(): int {
    return (int)floor(microtime(true) * 1000);
}

/* -------------------------------------------------------------------------- */
/* Dubai time (UTC+4, no daylight saving)                                     */
/* -------------------------------------------------------------------------- */

function dubai_tz(): DateTimeZone {
    return new DateTimeZone('+04:00');
}

function dubai_now(?int $ts = null): DateTimeImmutable {
    return (new DateTimeImmutable('@' . ($ts ?? time())))->setTimezone(dubai_tz());
}

function today_dubai(?int $ts = null): string {
    return dubai_now($ts)->format('Y-m-d');
}

function minutes_now_dubai(?int $ts = null): int {
    $d = dubai_now($ts);
    return ((int)$d->format('G')) * 60 + (int)$d->format('i');
}

function cd_parse_date(string $date): ?DateTimeImmutable {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return null;
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('UTC'));
    if (!$dt || $dt->format('Y-m-d') !== $date) return null;
    return $dt;
}

function is_valid_date(string $date): bool {
    return cd_parse_date($date) !== null;
}

function weekday_of(string $date): ?int {
    $dt = cd_parse_date($date);
    return $dt ? (int)$dt->format('w') : null;
}

function add_days(string $date, int $days): string {
    $dt = cd_parse_date($date);
    if (!$dt) return '';
    return $dt->modify(($days >= 0 ? '+' : '') . $days . ' days')->format('Y-m-d');
}

function diff_days(string $from, string $to): ?int {
    $a = cd_parse_date($from);
    $b = cd_parse_date($to);
    if (!$a || !$b) return null;
    return (int)round(($b->getTimestamp() - $a->getTimestamp()) / 86400);
}

function minutes_from_time(string $hhmm): ?int {
    if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $hhmm, $m)) return null;
    return ((int)$m[1]) * 60 + (int)$m[2];
}

function time_from_minutes(int $total): string {
    $mins = (($total % 1440) + 1440) % 1440;
    return sprintf('%02d:%02d', intdiv($mins, 60), $mins % 60);
}

function is_valid_time(string $hhmm): bool {
    return minutes_from_time($hhmm) !== null;
}

function to_utc_iso(string $date, string $time): string {
    $dt = new DateTimeImmutable($date . 'T' . $time . ':00+04:00');
    return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
}

function format_date_long(string $date): string {
    $dt = cd_parse_date($date);
    if (!$dt) return '';
    $days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    $ts = $dt->getTimestamp();
    return $days[(int)$dt->format('w')] . ', ' . (int)$dt->format('j') . ' ' . $months[(int)$dt->format('n') - 1] . ' ' . $dt->format('Y');
}

function format_date_medium(string $date): string {
    $dt = cd_parse_date($date);
    if (!$dt) return '';
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return (int)$dt->format('j') . ' ' . $months[(int)$dt->format('n') - 1] . ' ' . $dt->format('Y');
}

function weekday_name(string $date): string {
    $dt = cd_parse_date($date);
    if (!$dt) return '';
    $names = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    return $names[(int)$dt->format('w')];
}

function format_time_12(string $hhmm): string {
    $mins = minutes_from_time($hhmm);
    if ($mins === null) return '';
    $h24 = intdiv($mins, 60);
    $m = $mins % 60;
    $suffix = $h24 >= 12 ? 'PM' : 'AM';
    $h12 = $h24 % 12 === 0 ? 12 : $h24 % 12;
    return $h12 . ':' . sprintf('%02d', $m) . ' ' . $suffix;
}

function format_article_date(?string $iso): string {
    if (!$iso) return '';
    $ts = strtotime($iso);
    if ($ts === false) return '';
    return gmdate('j F Y', $ts);
}

function format_datetime_short(?string $iso): string {
    if (!$iso) return '—';
    $ts = strtotime($iso);
    if ($ts === false) return '—';
    return gmdate('j M Y, H:i', $ts);
}

function format_date_short(?string $iso): string {
    if (!$iso) return '—';
    $ts = strtotime($iso);
    if ($ts === false) return '—';
    return gmdate('j M Y', $ts);
}

function format_duration(int $minutes): string {
    if ($minutes < 60) return $minutes . ' min';
    $h = intdiv($minutes, 60);
    $rem = $minutes % 60;
    if ($rem === 0) return $h . ' hr' . ($h > 1 ? 's' : '');
    return $h . ' hr ' . $rem . ' min';
}

function slugify(string $value): string {
    $value = strtolower(trim($value));
    $value = str_replace("'", '', $value);
    $value = preg_replace('/[^a-z0-9]+/', '-', $value);
    return substr(trim((string)$value, '-'), 0, 80);
}

/* -------------------------------------------------------------------------- */
/* References                                                                 */
/* -------------------------------------------------------------------------- */

function random_code(int $length = 6): string {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < $length; $i++) $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    return $out;
}

function generate_reference(PDO $pdo, string $table, string $prefix = 'CD-', int $length = 6): string {
    if (!in_array($table, ['appointments', 'contact_messages'], true)) throw new InvalidArgumentException('Invalid reference table');
    for ($i = 0; $i < 12; $i++) {
        $ref = $prefix . random_code($length);
        $stmt = $pdo->prepare("SELECT 1 FROM {$table} WHERE reference = ?");
        $stmt->execute([$ref]);
        if (!$stmt->fetchColumn()) return $ref;
    }
    throw new RuntimeException('Could not generate a unique reference');
}

/* -------------------------------------------------------------------------- */
/* HTTP helpers                                                               */
/* -------------------------------------------------------------------------- */

function json_response($data, int $status = 200): void {
    if (PHP_SAPI !== 'cli') {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function request_method(): string {
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function request_path(): string {
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($uri, PHP_URL_PATH);
    return $path ?: '/';
}

function query_param(string $key, $default = null) {
    return $_GET[$key] ?? $default;
}

function client_ip(): string {
    $trust = cd_cfg('trust_proxy', false);
    if ($trust && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($parts[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function request_header(string $name): string {
    $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    return (string)($_SERVER[$key] ?? '');
}

function redirect(string $url, int $status = 302): void {
    if (PHP_SAPI !== 'cli') {
        http_response_code($status);
        header('Location: ' . $url);
    }
    exit;
}

/* -------------------------------------------------------------------------- */
/* Misc                                                                       */
/* -------------------------------------------------------------------------- */

function cd_truthy($value): bool {
    return in_array($value, [true, 1, '1', 'true', 'on', 'yes'], true);
}

function cd_str($value): string {
    if (is_string($value)) return $value;
    if (is_int($value) || is_float($value)) return (string)$value;
    return '';
}

function cd_int($value, int $default = 0): int {
    if (is_int($value)) return $value;
    if (is_numeric($value)) return (int)$value;
    return $default;
}

function cd_array($value): array {
    return is_array($value) ? $value : [];
}

function str_contains_any(string $haystack, array $needles): bool {
    foreach ($needles as $needle) {
        if ($needle !== '' && strpos($haystack, $needle) !== false) return true;
    }
    return false;
}

function build_whatsapp_url(array $clinic): string {
    $digits = preg_replace('/\D+/', '', (string)($clinic['whatsapp'] ?? $clinic['phone'] ?? ''));
    $text = rawurlencode("Hello Caring Doc, I'd like to ask about an appointment.");
    return 'https://wa.me/' . $digits . '?text=' . $text;
}

function tel_href(array $clinic): string {
    return 'tel:' . preg_replace('/[^\d+]/', '', (string)($clinic['phone'] ?? ''));
}
