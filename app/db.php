<?php
/**
 * Caring Doc — PDO database layer (MySQL on shared hosting, SQLite for local/testing).
 * Auto-creates tables and seeds initial content on first run.
 */

require_once __DIR__ . '/markdown.php';

function db_driver(PDO $pdo): string {
    static $drivers = [];
    $id = spl_object_id($pdo);
    if (!isset($drivers[$id])) $drivers[$id] = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    return $drivers[$id];
}

function cd_db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $db = cd_cfg('db');
    $driver = $db['driver'] ?? 'sqlite';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if ($driver === 'mysql') {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], (int)$db['port'], $db['name'], $db['charset'] ?? 'utf8mb4');
        $pdo = new PDO($dsn, $db['user'], $db['pass'], $options);
    } else {
        $path = $db['sqlite_path'];
        $dir = dirname($path);
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $pdo = new PDO('sqlite:' . $path, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA busy_timeout = 5000;');
    }
    cd_migrate($pdo);
    return $pdo;
}

/* -------------------------------------------------------------------------- */
/* Transactions                                                               */
/* -------------------------------------------------------------------------- */

function db_tx_begin(PDO $pdo, ?int $lockDoctorId = null): void {
    if (db_driver($pdo) === 'sqlite') {
        $pdo->exec('BEGIN IMMEDIATE');
        return;
    }
    $pdo->beginTransaction();
    if ($lockDoctorId !== null) {
        if ($lockDoctorId === 0) {
            // Clinic-level (unassigned) bookings serialize on the seeded meta row.
            $stmt = $pdo->prepare("SELECT k FROM meta WHERE k = 'seeded' FOR UPDATE");
            $stmt->execute();
            $stmt->fetch();
        } else {
            $stmt = $pdo->prepare('SELECT id FROM doctors WHERE id = ? FOR UPDATE');
            $stmt->execute([$lockDoctorId]);
            $stmt->fetch();
        }
    }
}

function db_tx_commit(PDO $pdo): void {
    if (db_driver($pdo) === 'sqlite') $pdo->exec('COMMIT');
    else $pdo->commit();
}

function db_tx_rollback(PDO $pdo): void {
    try {
        if (db_driver($pdo) === 'sqlite') $pdo->exec('ROLLBACK');
        elseif ($pdo->inTransaction()) $pdo->rollBack();
    } catch (Throwable $e) {
        // ignore rollback failure
    }
}

function meta_get(PDO $pdo, string $key): ?string {
    $stmt = $pdo->prepare('SELECT v FROM meta WHERE k = ?');
    $stmt->execute([$key]);
    $v = $stmt->fetchColumn();
    return $v === false ? null : (string)$v;
}

function meta_set(PDO $pdo, string $key, string $value): void {
    if (db_driver($pdo) === 'mysql') {
        $stmt = $pdo->prepare('INSERT INTO meta (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
    } else {
        $stmt = $pdo->prepare('INSERT INTO meta (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v');
    }
    $stmt->execute([$key, $value]);
}

/* -------------------------------------------------------------------------- */
/* Schema                                                                     */
/* -------------------------------------------------------------------------- */

function cd_schema_statements(string $driver): array {
    $ai = $driver === 'mysql' ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $int = $driver === 'mysql' ? 'INT' : 'INTEGER';
    $text = $driver === 'mysql' ? 'LONGTEXT' : 'TEXT';
    $engine = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
    $apptIndexes = $driver === 'mysql' ? ', INDEX idx_appointments_doctor_date (doctor_id, date, status), INDEX idx_appointments_date (date, status)' : '';
    $stmts = [];

    $stmts[] = "CREATE TABLE IF NOT EXISTS meta (k VARCHAR(64) PRIMARY KEY, v TEXT NOT NULL){$engine}";
    $stmts[] = "CREATE TABLE IF NOT EXISTS admins (
        id {$ai}, email VARCHAR(190) NOT NULL UNIQUE, name VARCHAR(120) NOT NULL, password_hash VARCHAR(255) NOT NULL,
        created_at VARCHAR(40) NOT NULL, last_login_at VARCHAR(40) NULL
    ){$engine}";
    $stmts[] = "CREATE TABLE IF NOT EXISTS admin_sessions (
        token_hash VARCHAR(64) PRIMARY KEY, admin_id {$int} NOT NULL, csrf_token VARCHAR(128) NOT NULL,
        created_at VARCHAR(40) NOT NULL, last_seen_at VARCHAR(40) NOT NULL, expires_at VARCHAR(40) NOT NULL,
        CONSTRAINT fk_sessions_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
    ){$engine}";
    $stmts[] = "CREATE TABLE IF NOT EXISTS services (
        id {$ai}, slug VARCHAR(120) NOT NULL UNIQUE, title VARCHAR(160) NOT NULL, category VARCHAR(40) NOT NULL,
        cat_label VARCHAR(80) NOT NULL, icon VARCHAR(40) NOT NULL, tint VARCHAR(20) NOT NULL, duration_min {$int} NOT NULL,
        summary VARCHAR(500) NOT NULL, description TEXT NOT NULL, includes_json {$text} NOT NULL, note TEXT NULL,
        featured {$int} NOT NULL DEFAULT 0, is_active {$int} NOT NULL DEFAULT 1, sort_order {$int} NOT NULL DEFAULT 0,
        seo_title VARCHAR(170) NULL, seo_description VARCHAR(320) NULL, created_at VARCHAR(40) NOT NULL, updated_at VARCHAR(40) NOT NULL
    ){$engine}";
    $stmts[] = "CREATE TABLE IF NOT EXISTS doctors (
        id {$ai}, slug VARCHAR(120) NOT NULL UNIQUE, name VARCHAR(140) NOT NULL, role VARCHAR(160) NOT NULL,
        focus VARCHAR(100) NULL, credentials VARCHAR(180) NULL, languages VARCHAR(180) NULL, bio TEXT NULL, img VARCHAR(320) NULL,
        is_active {$int} NOT NULL DEFAULT 1, is_sample {$int} NOT NULL DEFAULT 0, sort_order {$int} NOT NULL DEFAULT 0,
        created_at VARCHAR(40) NOT NULL, updated_at VARCHAR(40) NOT NULL
    ){$engine}";
    $stmts[] = "CREATE TABLE IF NOT EXISTS doctor_services (
        doctor_id {$int} NOT NULL, service_id {$int} NOT NULL, in_clinic {$int} NOT NULL DEFAULT 1, telehealth {$int} NOT NULL DEFAULT 1,
        PRIMARY KEY (doctor_id, service_id),
        CONSTRAINT fk_ds_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
        CONSTRAINT fk_ds_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
    ){$engine}";
    $stmts[] = "CREATE TABLE IF NOT EXISTS schedules (
        id {$ai}, doctor_id {$int} NOT NULL, weekday {$int} NOT NULL, start_time VARCHAR(5) NOT NULL, end_time VARCHAR(5) NOT NULL,
        created_at VARCHAR(40) NOT NULL,
        CONSTRAINT fk_schedule_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
    ){$engine}";
    $stmts[] = "CREATE TABLE IF NOT EXISTS time_off (
        id {$ai}, doctor_id {$int} NOT NULL, start_date VARCHAR(10) NOT NULL, end_date VARCHAR(10) NOT NULL, reason VARCHAR(220) NULL,
        created_at VARCHAR(40) NOT NULL,
        CONSTRAINT fk_timeoff_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
    ){$engine}";
    $stmts[] = "CREATE TABLE IF NOT EXISTS appointments (
        id {$ai}, reference VARCHAR(24) NOT NULL UNIQUE, service_id {$int} NOT NULL, doctor_id {$int} NOT NULL,
        mode VARCHAR(20) NOT NULL, patient_type VARCHAR(20) NOT NULL, date VARCHAR(10) NOT NULL,
        start_time VARCHAR(5) NOT NULL, end_time VARCHAR(5) NOT NULL, starts_at_utc VARCHAR(40) NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'confirmed', patient_name VARCHAR(140) NOT NULL, email VARCHAR(254) NOT NULL,
        phone VARCHAR(40) NOT NULL, contact_method VARCHAR(20) NOT NULL, notes TEXT NULL, source VARCHAR(20) NOT NULL DEFAULT 'website',
        cancelled_at VARCHAR(40) NULL, cancelled_reason VARCHAR(400) NULL, created_at VARCHAR(40) NOT NULL, updated_at VARCHAR(40) NOT NULL,
        CONSTRAINT fk_appt_service FOREIGN KEY (service_id) REFERENCES services(id),
        CONSTRAINT fk_appt_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id){$apptIndexes}
    ){$engine}";
    if ($driver !== 'mysql') {
        $stmts[] = "CREATE INDEX IF NOT EXISTS idx_appointments_doctor_date ON appointments (doctor_id, date, status)";
        $stmts[] = "CREATE INDEX IF NOT EXISTS idx_appointments_date ON appointments (date, status)";
    }
    $stmts[] = "CREATE TABLE IF NOT EXISTS contact_messages (
        id {$ai}, reference VARCHAR(24) NOT NULL UNIQUE, name VARCHAR(140) NOT NULL, email VARCHAR(254) NOT NULL, phone VARCHAR(40) NULL,
        subject VARCHAR(40) NOT NULL, contact_method VARCHAR(20) NOT NULL, message TEXT NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'new',
        created_at VARCHAR(40) NOT NULL
    ){$engine}";
    $stmts[] = "CREATE TABLE IF NOT EXISTS testimonials (
        id {$ai}, initial VARCHAR(4) NOT NULL, patient_label VARCHAR(100) NOT NULL, service_label VARCHAR(120) NULL, quote TEXT NOT NULL,
        is_verified {$int} NOT NULL DEFAULT 0, consent_reference VARCHAR(220) NULL, sort_order {$int} NOT NULL DEFAULT 0,
        created_at VARCHAR(40) NOT NULL, updated_at VARCHAR(40) NOT NULL
    ){$engine}";
    $stmts[] = "CREATE TABLE IF NOT EXISTS articles (
        id {$ai}, slug VARCHAR(140) NOT NULL UNIQUE, title VARCHAR(180) NOT NULL, category VARCHAR(80) NOT NULL, excerpt VARCHAR(600) NOT NULL,
        cover_image VARCHAR(420) NULL, author VARCHAR(120) NOT NULL, content_md {$text} NOT NULL, content_html {$text} NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'draft', published_at VARCHAR(40) NULL, seo_title VARCHAR(170) NULL, seo_description VARCHAR(320) NULL,
        created_at VARCHAR(40) NOT NULL, updated_at VARCHAR(40) NOT NULL
    ){$engine}";
    $stmts[] = "CREATE TABLE IF NOT EXISTS outbox (
        id {$ai}, channel VARCHAR(16) NOT NULL DEFAULT 'email', type VARCHAR(60) NOT NULL, recipient VARCHAR(400) NOT NULL,
        subject VARCHAR(400) NULL, body_text {$text} NULL, body_html {$text} NULL, headers_json TEXT NULL, attachments_json TEXT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'pending', attempts {$int} NOT NULL DEFAULT 0, last_error TEXT NULL,
        related_type VARCHAR(40) NULL, related_id {$int} NULL, created_at VARCHAR(40) NOT NULL, sent_at VARCHAR(40) NULL
    ){$engine}";
    $stmts[] = "CREATE TABLE IF NOT EXISTS analytics_events (
        id {$ai}, event VARCHAR(40) NOT NULL, path VARCHAR(260) NULL, referrer VARCHAR(320) NULL, session_id VARCHAR(90) NULL,
        meta_json TEXT NULL, created_at VARCHAR(40) NOT NULL
    ){$engine}";
    $stmts[] = "CREATE TABLE IF NOT EXISTS rate_limits (
        bucket VARCHAR(191) PRIMARY KEY, hits {$int} NOT NULL, reset_at {$int} NOT NULL
    ){$engine}";
    return $stmts;
}

function cd_migrate(PDO $pdo): void {
    $driver = db_driver($pdo);
    $exists = false;
    if ($driver === 'mysql') {
        $stmt = $pdo->query("SHOW TABLES LIKE 'meta'");
        $exists = (bool)$stmt->fetchColumn();
    } else {
        $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'meta'");
        $exists = (bool)$stmt->fetchColumn();
    }
    if (!$exists) {
        foreach (cd_schema_statements($driver) as $sql) $pdo->exec($sql);
    }
    if (meta_get($pdo, 'seeded') === null) {
        $count = (int)$pdo->query('SELECT COUNT(*) FROM services')->fetchColumn();
        if ($count === 0) cd_seed_database($pdo);
        meta_set($pdo, 'seeded', '1');
    }
    meta_set($pdo, 'schema_version', '1');
}

/* -------------------------------------------------------------------------- */
/* Seeding                                                                    */
/* -------------------------------------------------------------------------- */

function cd_seed_database(PDO $pdo): void {
    $seed = json_decode((string)file_get_contents(__DIR__ . '/seed_data.json'), true);
    if (!is_array($seed)) throw new RuntimeException('Seed data is missing or invalid');
    $now = now_iso();
    db_tx_begin($pdo);
    try {
        $serviceIds = [];
        $insService = $pdo->prepare('INSERT INTO services (slug, title, category, cat_label, icon, tint, duration_min, summary, description, includes_json, note, featured, is_active, sort_order, seo_title, seo_description, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?)');
        foreach ($seed['services'] as $s) {
            $insService->execute([
                $s['slug'], $s['title'], $s['category'], $s['catLabel'], $s['icon'], $s['tint'], (int)$s['durationMin'],
                $s['summary'], $s['description'], json_encode($s['includes'] ?? [], JSON_UNESCAPED_UNICODE), $s['note'] ?? null,
                !empty($s['featured']) ? 1 : 0, (int)($s['sortOrder'] ?? 0), $s['seoTitle'] ?? null, $s['seoDescription'] ?? null, $now, $now
            ]);
            $serviceIds[$s['slug']] = (int)$pdo->lastInsertId();
        }

        $insDoctor = $pdo->prepare('INSERT INTO doctors (slug, name, role, focus, credentials, languages, bio, img, is_active, is_sample, sort_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?)');
        $insDoctorService = $pdo->prepare('INSERT INTO doctor_services (doctor_id, service_id, in_clinic, telehealth) VALUES (?, ?, ?, ?)');
        $insSchedule = $pdo->prepare('INSERT INTO schedules (doctor_id, weekday, start_time, end_time, created_at) VALUES (?, ?, ?, ?, ?)');
        foreach ($seed['doctors'] as $d) {
            $insDoctor->execute([
                $d['slug'], $d['name'], $d['role'], $d['focus'] ?? null, $d['credentials'] ?? null, $d['languages'] ?? null,
                $d['bio'] ?? null, $d['img'] ?? null, !empty($d['isSample']) ? 1 : 0, (int)($d['sortOrder'] ?? 0), $now, $now
            ]);
            $doctorId = (int)$pdo->lastInsertId();
            foreach ($d['services'] as $serviceSlug => $modes) {
                if (!isset($serviceIds[$serviceSlug])) continue;
                $insDoctorService->execute([$doctorId, $serviceIds[$serviceSlug], !empty($modes['inClinic']) ? 1 : 0, !empty($modes['telehealth']) ? 1 : 0]);
            }
            foreach ($d['schedule'] as $weekday => $window) {
                $insSchedule->execute([$doctorId, (int)$weekday, $window[0], $window[1], $now]);
            }
        }

        $insTestimonial = $pdo->prepare('INSERT INTO testimonials (initial, patient_label, service_label, quote, is_verified, consent_reference, sort_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($seed['testimonials'] as $t) {
            $insTestimonial->execute([
                $t['initial'], $t['patientLabel'], $t['serviceLabel'] ?? null, $t['quote'], !empty($t['isVerified']) ? 1 : 0,
                $t['consentReference'] ?? null, (int)($t['sortOrder'] ?? 0), $now, $now
            ]);
        }

        $insArticle = $pdo->prepare('INSERT INTO articles (slug, title, category, excerpt, cover_image, author, content_md, content_html, status, published_at, seo_title, seo_description, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($seed['articles'] as $a) {
            $insArticle->execute([
                $a['slug'], $a['title'], $a['category'], $a['excerpt'], $a['coverImage'] ?? null, $a['author'], $a['contentMd'],
                render_markdown($a['contentMd']), $a['status'], $a['publishedAt'] ?? null, $a['seoTitle'] ?? null, $a['seoDescription'] ?? null, $now, $now
            ]);
        }
        db_tx_commit($pdo);
    } catch (Throwable $e) {
        db_tx_rollback($pdo);
        throw $e;
    }
}

/** Seed an admin account if none exists and admin credentials are configured. */
function ensure_admin_from_config(PDO $pdo): void {
    $count = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
    if ($count > 0) return;
    $sec = cd_cfg('security');
    if (empty($sec['admin_email']) || empty($sec['admin_password'])) return;
    try {
        create_admin($pdo, $sec['admin_email'], $sec['admin_password'], $sec['admin_name'] ?? 'Clinic Administrator');
    } catch (Throwable $e) {
        error_log('[admin] Could not create bootstrap admin: ' . $e->getMessage());
    }
}
