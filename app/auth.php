<?php
/** Admin authentication, sessions, CSRF and signed form tokens. */

const CD_SESSION_COOKIE = 'cd_admin_session';

function validate_admin_credentials(string $email, string $password, ?string $name = null): array {
    $errors = [];
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if (strlen($password) < 12) $errors[] = 'Password must be at least 12 characters long.';
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) $errors[] = 'Password must include at least one letter and one number.';
    if ($name !== null && strlen(trim($name)) < 2) $errors[] = 'Name is required.';
    return ['ok' => !$errors, 'errors' => $errors, 'email' => $email];
}

function create_admin(PDO $pdo, string $email, string $password, ?string $name = 'Clinic Administrator'): array {
    $name = trim((string)$name) ?: 'Clinic Administrator';
    $check = validate_admin_credentials($email, $password, $name);
    if (!$check['ok']) throw new InvalidArgumentException(implode(' ', $check['errors']));
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $now = now_iso();
    $stmt = $pdo->prepare('SELECT id FROM admins WHERE email = ?');
    $stmt->execute([$check['email']]);
    $existing = $stmt->fetchColumn();
    if ($existing) {
        $pdo->prepare('UPDATE admins SET name = ?, password_hash = ? WHERE id = ?')->execute([$name, $hash, $existing]);
        return ['id' => (int)$existing, 'email' => $check['email'], 'name' => $name, 'updated' => true];
    }
    $pdo->prepare('INSERT INTO admins (email, name, password_hash, created_at) VALUES (?, ?, ?, ?)')->execute([$check['email'], $name, $hash, $now]);
    return ['id' => (int)$pdo->lastInsertId(), 'email' => $check['email'], 'name' => $name, 'updated' => false];
}

function attempt_login(PDO $pdo, string $email, string $password): ?array {
    $email = strtolower(trim($email));
    $stmt = $pdo->prepare('SELECT id, email, name, password_hash FROM admins WHERE email = ?');
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
    if (!$admin) {
        // Dummy verify to keep timing similar for unknown emails.
        password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        return null;
    }
    if (!password_verify($password, $admin['password_hash'])) return null;
    $pdo->prepare('UPDATE admins SET last_login_at = ? WHERE id = ?')->execute([now_iso(), $admin['id']]);
    return ['id' => (int)$admin['id'], 'email' => $admin['email'], 'name' => $admin['name']];
}

/* -------------------------------------------------------------------------- */
/* Sessions                                                                   */
/* -------------------------------------------------------------------------- */

function session_cookie_options(array $config, ?int $expires = null): array {
    $opts = [
        'path' => '/',
        'secure' => (bool)($config['security']['cookie_secure'] ?? false),
        'httponly' => true,
        'samesite' => 'Strict',
    ];
    if ($expires !== null) $opts['expires'] = $expires;
    return $opts;
}

function create_admin_session(PDO $pdo, int $adminId, array $config): array {
    $pdo->prepare('DELETE FROM admin_sessions WHERE expires_at <= ?')->execute([now_iso()]);
    $token = bin2hex(random_bytes(32));
    $csrf = bin2hex(random_bytes(24));
    $now = time();
    $ttl = (int)($config['security']['session_ttl_hours'] ?? 8);
    $created = gmdate('Y-m-d\TH:i:s\Z', $now);
    $expires = gmdate('Y-m-d\TH:i:s\Z', $now + $ttl * 3600);
    $pdo->prepare('INSERT INTO admin_sessions (token_hash, admin_id, csrf_token, created_at, last_seen_at, expires_at) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([hash('sha256', $token), $adminId, $csrf, $created, $created, $expires]);
    return ['token' => $token, 'csrfToken' => $csrf, 'expiresAt' => $expires];
}

function get_admin_session(PDO $pdo): ?array {
    $token = $_COOKIE[CD_SESSION_COOKIE] ?? null;
    if (!$token) return null;
    $hash = hash('sha256', $token);
    $stmt = $pdo->prepare('SELECT s.token_hash, s.admin_id, s.csrf_token, s.expires_at, s.last_seen_at, a.email, a.name FROM admin_sessions s JOIN admins a ON a.id = s.admin_id WHERE s.token_hash = ?');
    $stmt->execute([$hash]);
    $row = $stmt->fetch();
    if (!$row) return null;
    if ($row['expires_at'] <= now_iso()) {
        $pdo->prepare('DELETE FROM admin_sessions WHERE token_hash = ?')->execute([$hash]);
        return null;
    }
    if (!$row['last_seen_at'] || (time() - strtotime($row['last_seen_at'])) > 300) {
        $pdo->prepare('UPDATE admin_sessions SET last_seen_at = ? WHERE token_hash = ?')->execute([now_iso(), $hash]);
    }
    return [
        'tokenHash' => $row['token_hash'], 'adminId' => (int)$row['admin_id'], 'email' => $row['email'], 'name' => $row['name'],
        'csrfToken' => $row['csrf_token'], 'expiresAt' => $row['expires_at'],
    ];
}

function destroy_admin_session(PDO $pdo, array $config): void {
    $token = $_COOKIE[CD_SESSION_COOKIE] ?? null;
    if ($token) $pdo->prepare('DELETE FROM admin_sessions WHERE token_hash = ?')->execute([hash('sha256', $token)]);
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        setcookie(CD_SESSION_COOKIE, '', session_cookie_options($config, time() - 3600));
    }
}

/** Guard for /api/admin/* endpoints. Returns the session or sends 401/403 and exits. */
function require_admin(PDO $pdo, array $config): array {
    $session = get_admin_session($pdo);
    if (!$session) {
        json_response(['error' => 'Authentication required. Please sign in again.'], 401);
        exit;
    }
    $method = request_method();
    if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
        $csrf = request_header('X-CSRF-Token');
        if ($csrf === '') {
            $body = read_json_body();
            $csrf = (string)($body['csrfToken'] ?? '');
        }
        if ($csrf === '' || !hash_equals($session['csrfToken'], $csrf)) {
            json_response(['error' => 'Your session security token is missing or invalid. Refresh and try again.'], 403);
            exit;
        }
    }
    return $session;
}

/* -------------------------------------------------------------------------- */
/* Signed form tokens (time-trap)                                             */
/* -------------------------------------------------------------------------- */

function cd_b64url(string $data): string {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function sign_form_payload(string $payload, array $config): string {
    return cd_b64url(hash_hmac('sha256', $payload, (string)$config['security']['form_token_secret'], true));
}

function create_form_token(string $purpose, array $config, ?int $nowMs = null): string {
    $purpose = preg_replace('/[^a-z0-9_-]/', '', strtolower($purpose)) ?: 'form';
    $payload = $purpose . '.' . ($nowMs ?? now_ms()) . '.' . bin2hex(random_bytes(8));
    return $payload . '.' . sign_form_payload($payload, $config);
}

function verify_form_token(string $token, string $purpose, array $config, ?int $nowMs = null): array {
    $parts = explode('.', $token);
    if (count($parts) !== 4) return ['ok' => false, 'code' => 'FORM_TOKEN_INVALID', 'message' => 'Your form session could not be verified. Please refresh the page and try again.'];
    [$pPurpose, $tsRaw, $nonce, $sig] = $parts;
    $expected = sign_form_payload($pPurpose . '.' . $tsRaw . '.' . $nonce, $config);
    if (!hash_equals($expected, $sig) || $pPurpose !== strtolower($purpose)) {
        return ['ok' => false, 'code' => 'FORM_TOKEN_INVALID', 'message' => 'Your form session could not be verified. Please refresh the page and try again.'];
    }
    $age = (($nowMs ?? now_ms()) - (int)$tsRaw) / 1000;
    if ($age > (int)$config['forms']['token_max_seconds']) return ['ok' => false, 'code' => 'FORM_TOKEN_EXPIRED', 'message' => 'This form has expired. Please refresh the page and try again.'];
    if ($age < (float)$config['forms']['min_seconds']) return ['ok' => false, 'code' => 'FORM_TOO_FAST', 'message' => 'Please wait a moment and then try submitting again.'];
    return ['ok' => true];
}
