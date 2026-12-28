<?php
/** Spam protection, email throttles, Turnstile and DB-backed rate limiting. */

function honeypot_filled(array $body): bool {
    return isset($body['website']) && is_string($body['website']) && trim($body['website']) !== '';
}

function looks_like_link_spam(string $message): bool {
    return preg_match_all('/https?:\/\/|www\./i', $message) > 3;
}

function verify_turnstile(array $config, string $token): array {
    $secret = (string)($config['turnstile']['secret_key'] ?? '');
    if ($secret === '') return ['ok' => true, 'skipped' => true, 'code' => '', 'message' => ''];
    if ($token === '') return ['ok' => false, 'skipped' => false, 'code' => 'TURNSTILE_REQUIRED', 'message' => 'Please complete the human verification and try again.'];
    $ch = curl_init((string)$config['turnstile']['verify_url']);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['secret' => $secret, 'response' => $token, 'remoteip' => client_ip()]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($raw === false) return ['ok' => false, 'skipped' => false, 'code' => 'TURNSTILE_ERROR', 'message' => 'We could not complete human verification right now. Please try again or contact us by phone.'];
    $data = json_decode((string)$raw, true);
    if (is_array($data) && !empty($data['success'])) return ['ok' => true, 'skipped' => false, 'code' => '', 'message' => ''];
    return ['ok' => false, 'skipped' => false, 'code' => 'TURNSTILE_FAILED', 'message' => 'Human verification failed. Please try again.'];
}

function is_email_throttled(PDO $pdo, string $table, string $email, int $minutes = 10, int $max = 3): bool {
    if (!in_array($table, ['appointments', 'contact_messages'], true)) throw new InvalidArgumentException('Invalid throttle table');
    $since = gmdate('Y-m-d\TH:i:s\Z', time() - $minutes * 60);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE lower(email) = lower(?) AND created_at >= ?");
    $stmt->execute([$email, $since]);
    return ((int)$stmt->fetchColumn()) >= $max;
}

function clean_text(string $value, int $maxLength = 0): string {
    $out = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);
    $out = trim((string)$out);
    if ($maxLength > 0) $out = substr($out, 0, $maxLength);
    return $out;
}

/* -------------------------------------------------------------------------- */
/* DB-backed fixed-window rate limits                                         */
/* -------------------------------------------------------------------------- */

function rate_limit_hit(PDO $pdo, string $bucket, int $max, ?int $windowSeconds = null): bool {
    $config = cd_config();
    if (empty($config['rate_limits']['enabled'])) return true;
    $window = $windowSeconds ?? (int)$config['rate_limits']['window_seconds'];
    $now = time();
    $bucket = substr($bucket, 0, 191);
    $cleanup = random_int(1, 100) === 1;
    $stmt = $pdo->prepare('SELECT hits, reset_at FROM rate_limits WHERE bucket = ?');
    $stmt->execute([$bucket]);
    $row = $stmt->fetch();
    if (!$row || (int)$row['reset_at'] <= $now) {
        if ($row) {
            $pdo->prepare('UPDATE rate_limits SET hits = 1, reset_at = ? WHERE bucket = ?')->execute([$now + $window, $bucket]);
        } else {
            try {
                $pdo->prepare('INSERT INTO rate_limits (bucket, hits, reset_at) VALUES (?, 1, ?)')->execute([$bucket, $now + $window]);
            } catch (Throwable $e) {
                // Concurrent insert; fall through to counting below.
                $pdo->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE bucket = ?')->execute([$bucket]);
            }
        }
        $allowed = true;
    } elseif ((int)$row['hits'] >= $max) {
        $allowed = false;
    } else {
        $pdo->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE bucket = ?')->execute([$bucket]);
        $allowed = true;
    }
    if ($cleanup) $pdo->prepare('DELETE FROM rate_limits WHERE reset_at < ?')->execute([$now - 3600]);
    return $allowed;
}

/** Apply a public API rate limit; sends a 429 JSON response and exits when exceeded. */
function enforce_rate_limit(PDO $pdo, string $configKey, string $bucketSuffix, ?string $message = null): void {
    $config = cd_config();
    $max = (int)($config['rate_limits'][$configKey] ?? 60);
    if (!rate_limit_hit($pdo, $bucketSuffix . ':' . client_ip(), $max)) {
        json_response(['error' => $message ?? 'Too many requests. Please wait a few minutes and try again.', 'code' => 'RATE_LIMITED'], 429);
        exit;
    }
}
