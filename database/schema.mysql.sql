-- Caring Doc — MySQL / MariaDB schema (optional manual import; the app also creates these automatically on first load).
-- Tested with MariaDB 10.11 and compatible with MySQL 8.

CREATE TABLE IF NOT EXISTS meta (k VARCHAR(64) PRIMARY KEY, v TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
        id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, name VARCHAR(120) NOT NULL, password_hash VARCHAR(255) NOT NULL,
        created_at VARCHAR(40) NOT NULL, last_login_at VARCHAR(40) NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_sessions (
        token_hash VARCHAR(64) PRIMARY KEY, admin_id INT NOT NULL, csrf_token VARCHAR(128) NOT NULL,
        created_at VARCHAR(40) NOT NULL, last_seen_at VARCHAR(40) NOT NULL, expires_at VARCHAR(40) NOT NULL,
        CONSTRAINT fk_sessions_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
        id INT AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(120) NOT NULL UNIQUE, title VARCHAR(160) NOT NULL, category VARCHAR(40) NOT NULL,
        cat_label VARCHAR(80) NOT NULL, icon VARCHAR(40) NOT NULL, tint VARCHAR(20) NOT NULL, duration_min INT NOT NULL,
        summary VARCHAR(500) NOT NULL, description TEXT NOT NULL, includes_json LONGTEXT NOT NULL, note TEXT NULL,
        featured INT NOT NULL DEFAULT 0, is_active INT NOT NULL DEFAULT 1, sort_order INT NOT NULL DEFAULT 0,
        seo_title VARCHAR(170) NULL, seo_description VARCHAR(320) NULL, created_at VARCHAR(40) NOT NULL, updated_at VARCHAR(40) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS doctors (
        id INT AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(120) NOT NULL UNIQUE, name VARCHAR(140) NOT NULL, role VARCHAR(160) NOT NULL,
        focus VARCHAR(100) NULL, credentials VARCHAR(180) NULL, languages VARCHAR(180) NULL, bio TEXT NULL, img VARCHAR(320) NULL,
        is_active INT NOT NULL DEFAULT 1, is_sample INT NOT NULL DEFAULT 0, sort_order INT NOT NULL DEFAULT 0,
        created_at VARCHAR(40) NOT NULL, updated_at VARCHAR(40) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS doctor_services (
        doctor_id INT NOT NULL, service_id INT NOT NULL, in_clinic INT NOT NULL DEFAULT 1, telehealth INT NOT NULL DEFAULT 1,
        PRIMARY KEY (doctor_id, service_id),
        CONSTRAINT fk_ds_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE,
        CONSTRAINT fk_ds_service FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS schedules (
        id INT AUTO_INCREMENT PRIMARY KEY, doctor_id INT NOT NULL, weekday INT NOT NULL, start_time VARCHAR(5) NOT NULL, end_time VARCHAR(5) NOT NULL,
        created_at VARCHAR(40) NOT NULL,
        CONSTRAINT fk_schedule_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS time_off (
        id INT AUTO_INCREMENT PRIMARY KEY, doctor_id INT NOT NULL, start_date VARCHAR(10) NOT NULL, end_date VARCHAR(10) NOT NULL, reason VARCHAR(220) NULL,
        created_at VARCHAR(40) NOT NULL,
        CONSTRAINT fk_timeoff_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointments (
        id INT AUTO_INCREMENT PRIMARY KEY, reference VARCHAR(24) NOT NULL UNIQUE, service_id INT NOT NULL, doctor_id INT NOT NULL,
        mode VARCHAR(20) NOT NULL, patient_type VARCHAR(20) NOT NULL, date VARCHAR(10) NOT NULL,
        start_time VARCHAR(5) NOT NULL, end_time VARCHAR(5) NOT NULL, starts_at_utc VARCHAR(40) NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'confirmed', patient_name VARCHAR(140) NOT NULL, email VARCHAR(254) NOT NULL,
        phone VARCHAR(40) NOT NULL, contact_method VARCHAR(20) NOT NULL, notes TEXT NULL, source VARCHAR(20) NOT NULL DEFAULT 'website',
        cancelled_at VARCHAR(40) NULL, cancelled_reason VARCHAR(400) NULL, created_at VARCHAR(40) NOT NULL, updated_at VARCHAR(40) NOT NULL,
        CONSTRAINT fk_appt_service FOREIGN KEY (service_id) REFERENCES services(id),
        CONSTRAINT fk_appt_doctor FOREIGN KEY (doctor_id) REFERENCES doctors(id), INDEX idx_appointments_doctor_date (doctor_id, date, status), INDEX idx_appointments_date (date, status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_messages (
        id INT AUTO_INCREMENT PRIMARY KEY, reference VARCHAR(24) NOT NULL UNIQUE, name VARCHAR(140) NOT NULL, email VARCHAR(254) NOT NULL, phone VARCHAR(40) NULL,
        subject VARCHAR(40) NOT NULL, contact_method VARCHAR(20) NOT NULL, message TEXT NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'new',
        created_at VARCHAR(40) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS testimonials (
        id INT AUTO_INCREMENT PRIMARY KEY, initial VARCHAR(4) NOT NULL, patient_label VARCHAR(100) NOT NULL, service_label VARCHAR(120) NULL, quote TEXT NOT NULL,
        is_verified INT NOT NULL DEFAULT 0, consent_reference VARCHAR(220) NULL, sort_order INT NOT NULL DEFAULT 0,
        created_at VARCHAR(40) NOT NULL, updated_at VARCHAR(40) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS articles (
        id INT AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(140) NOT NULL UNIQUE, title VARCHAR(180) NOT NULL, category VARCHAR(80) NOT NULL, excerpt VARCHAR(600) NOT NULL,
        cover_image VARCHAR(420) NULL, author VARCHAR(120) NOT NULL, content_md LONGTEXT NOT NULL, content_html LONGTEXT NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'draft', published_at VARCHAR(40) NULL, seo_title VARCHAR(170) NULL, seo_description VARCHAR(320) NULL,
        created_at VARCHAR(40) NOT NULL, updated_at VARCHAR(40) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS outbox (
        id INT AUTO_INCREMENT PRIMARY KEY, channel VARCHAR(16) NOT NULL DEFAULT 'email', type VARCHAR(60) NOT NULL, recipient VARCHAR(400) NOT NULL,
        subject VARCHAR(400) NULL, body_text LONGTEXT NULL, body_html LONGTEXT NULL, headers_json TEXT NULL, attachments_json TEXT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'pending', attempts INT NOT NULL DEFAULT 0, last_error TEXT NULL,
        related_type VARCHAR(40) NULL, related_id INT NULL, created_at VARCHAR(40) NOT NULL, sent_at VARCHAR(40) NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS analytics_events (
        id INT AUTO_INCREMENT PRIMARY KEY, event VARCHAR(40) NOT NULL, path VARCHAR(260) NULL, referrer VARCHAR(320) NULL, session_id VARCHAR(90) NULL,
        meta_json TEXT NULL, created_at VARCHAR(40) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
        bucket VARCHAR(191) PRIMARY KEY, hits INT NOT NULL, reset_at INT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

