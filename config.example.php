<?php
/**
 * Caring Doc — shared-hosting configuration (cPanel / Namecheap).
 *
 * 1. Copy this file to `config.php` in the same folder.
 * 2. Create a MySQL database + user in cPanel and fill in the `db` values.
 * 3. Set `public_base_url` to your real https:// domain.
 * 4. Generate secrets:
 *      php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
 *    Use separate random values for form_token_secret and cron_key.
 * 5. Set a unique ADMIN_PASSWORD (12+ chars with letters and numbers). The first
 *    admin is created automatically on the first page load if no admin exists.
 * 6. Tables and starter content are created automatically on first load.
 *
 * Never commit config.php to git / public repositories.
 */
return [
    'db' => [
        'driver' => 'mysql',
        'host' => 'localhost',          // usually localhost on cPanel
        'port' => 3306,
        'name' => 'cpaneluser_caringdoc',
        'user' => 'cpaneluser_caringdoc',
        'pass' => 'your-database-password',
        'charset' => 'utf8mb4',
    ],

    // No trailing slash. Use https://yourdomain.com on live hosting.
    'public_base_url' => 'https://yourdomain.com',

    // First-run defaults for the public clinic details. After deployment, these are
    // edited in Admin → Clinic settings (stored in MySQL) without touching code.
    'clinic' => [
        'name' => 'Caring Doc',
        'phone' => '+971 4 555 0142',
        'whatsapp' => '+97145550142',            // digits only; blank in admin falls back to phone
        'email' => 'hello@caringdoc.ae',
        'address_line1' => 'Al Wasl Road',
        'area' => 'Jumeirah',
        'city' => 'Dubai',
        'country' => 'United Arab Emirates',
        'maps_url' => '',                        // optional; blank auto-generates a Google Maps link
        'emergency_phone' => '998',
        'show_doctors' => true,                  // false hides doctors across public site & booking (editable in admin)
    ],

    // Clinic inbox that receives booking/contact alerts, and the default Reply-To.
    // Also editable in Admin → Clinic settings.
    'clinic_inbox' => 'hello@caringdoc.ae',

    // Email delivery (SMTP mailbox created in cPanel or an external provider).
    // Leave host empty to keep notifications queued until SMTP is configured.
    'smtp' => [
        'host' => '',                    // e.g. mail.yourdomain.com  (or smtp.postmarkapp.com)
        'port' => 587,
        'secure' => 'tls',               // 'tls' (port 587), 'ssl' (port 465) or 'none' (local test)
        'user' => 'no-reply@yourdomain.com',
        'pass' => 'your-mailbox-password',
        'from_email' => 'no-reply@yourdomain.com',
        'from_name' => 'Caring Doc',
        'reply_to' => 'hello@caringdoc.ae',
        'timeout' => 15,
    ],

    // Optional practice-management webhook (HTTPS URL, HMAC-SHA256 signed).
    'webhook' => [
        'url' => '',
        'secret' => '',
    ],

    // Optional Cloudflare Turnstile (recommended in production).
    'turnstile' => [
        'site_key' => '',
        'secret_key' => '',
    ],

    'security' => [
        'form_token_secret' => 'replace-with-a-long-random-secret-at-least-32-chars',
        'session_ttl_hours' => 8,
        // Omit cookie_secure to auto-enable it when public_base_url starts with https://.
        'admin_email' => 'admin@yourdomain.com',
        'admin_password' => '',          // set a unique password (12+ chars, letters + numbers)
        'admin_name' => 'Clinic Administrator',
        'cron_key' => 'replace-with-another-random-secret-for-cron',
    ],

    'booking' => [
        'lead_minutes' => 120,           // minimum notice for same-day bookings
        'window_days' => 30,             // how far ahead patients may book
        'display_days' => 14,            // days fetched by the booking page
        'slot_step_minutes' => 15,
    ],

    'forms' => [
        'min_seconds' => 2.5,            // minimum time between opening and submitting a form
        'token_max_seconds' => 7200,
    ],

    'rate_limits' => [
        'enabled' => true,
        'window_seconds' => 600,
        'forms_max' => 10,
        'token_max' => 60,
        'api_max' => 400,
        'admin_max' => 900,
        'login_max' => 10,
        'analytics_max' => 120,
    ],

    'outbox' => [
        'max_attempts' => 5,
        'webhook_timeout_seconds' => 10,
    ],

    'analytics' => [
        'enabled' => true,
    ],

    // Set true only when running behind a trusted reverse proxy/CDN that sets X-Forwarded-For.
    'trust_proxy' => false,
];
