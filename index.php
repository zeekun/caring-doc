<?php
/**
 * Caring Doc — front controller for shared hosting (Apache/LiteSpeed + PHP 8).
 * Handles all page routes, API routes, sitemap, robots and error responses.
 */

ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('log_errors', '1');

require_once __DIR__ . '/app/bootstrap.php';

$isApi = static function (string $path): bool {
    return strpos($path, '/api/') === 0;
};

function cd_send_security_headers(array $config): void {
    if (PHP_SAPI === 'cli' || headers_sent()) return;
    header_remove('X-Powered-By');
    $csp = [
        "default-src 'self'", "base-uri 'self'", "font-src 'self' data:", "form-action 'self'", "frame-ancestors 'none'",
        "frame-src 'self' https://challenges.cloudflare.com", "img-src 'self' data: blob:", "object-src 'none'",
        "script-src 'self' https://challenges.cloudflare.com", "script-src-attr 'none'", "style-src 'self' 'unsafe-inline'",
        "connect-src 'self' https://challenges.cloudflare.com",
    ];
    if (!empty($config['is_https'])) $csp[] = 'upgrade-insecure-requests';
    header('Content-Security-Policy: ' . implode('; ', $csp));
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (!empty($config['is_https']) && !empty($config['is_production'])) {
        header('Strict-Transport-Security: max-age=15552000');
    }
}

function cd_serve_static(PDO $pdo, array $config, string $file): void {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-cache');
    echo render_static_page($pdo, $config, $file);
}

function cd_send_error_page(PDO $pdo, array $config, int $status, string $heading, string $message): void {
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo cd_error_page($pdo, $config, $status, $heading, $message);
}

$path = request_path();
$method = request_method();
$apiRequest = $isApi($path);

try {
    // Fail fast on an unconfigured public deployment (weak form-token secret).
    $configPeek = cd_config();
    $secret = (string)($configPeek['security']['form_token_secret'] ?? '');
    $isLocal = (bool)preg_match('#^https?://(localhost|127\.0\.0\.1|\[::1\])#i', (string)$configPeek['public_base_url']);
    if (!$isLocal && (strlen($secret) < 24 || preg_match('/replace-with|dev-only-insecure/i', $secret))) {
        if ($apiRequest) {
            json_response(['error' => 'Site configuration is incomplete: set security.form_token_secret in config.php.'], 503);
        } else {
            http_response_code(503);
            header('Content-Type: text/html; charset=utf-8');
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Setup required</title></head><body style="font-family:system-ui,sans-serif;max-width:640px;margin:12vh auto;padding:0 24px;line-height:1.6;color:#142f2a;"><h1 style="font-family:Georgia,serif;">Caring Doc needs configuration</h1><p>The site is online, but <code>config.php</code> still needs a unique <code>security.form_token_secret</code> (32+ random characters) and database/admin details before forms and bookings can be enabled.</p></section></body></html>';
        }
        exit;
    }

    [$pdo, $config] = cd_bootstrap();
    cd_send_security_headers($config);

    /* ------------------------------- API routes ------------------------------ */
    if ($apiRequest) {
        $apiPath = substr($path, 0, 5) === '/api/' ? substr($path, 4) : $path; // keeps leading slash: /health...
        if (strpos($path, '/api/admin') === 0) {
            api_admin_dispatch($pdo, $config, $method, $path);
            exit;
        }
        $route = '/' . trim(substr($path, 4), '/');
        if ($method === 'GET' && $route === '/health') { api_health(); exit; }
        if ($method === 'GET' && $route === '/public/config') { api_public_config($pdo, $config); exit; }
        if ($method === 'POST' && $route === '/forms/token') { api_form_token($pdo, $config); exit; }
        if ($method === 'GET' && $route === '/services') { api_services_public($pdo, $config); exit; }
        if ($method === 'GET' && preg_match('#^/services/([^/]+)$#', $route, $m)) { api_service_public($pdo, $config, rawurldecode($m[1])); exit; }
        if ($method === 'GET' && $route === '/doctors') { api_doctors_public($pdo, $config); exit; }
        if ($method === 'GET' && $route === '/testimonials') { api_testimonials_public($pdo, $config); exit; }
        if ($method === 'GET' && $route === '/availability') { api_availability_public($pdo, $config); exit; }
        if ($method === 'POST' && $route === '/bookings') { api_create_booking($pdo, $config); exit; }
        if ($method === 'POST' && $route === '/contact') { api_create_contact($pdo, $config); exit; }
        if ($method === 'POST' && $route === '/analytics/events') { api_analytics_events($pdo, $config); exit; }
        json_response(['error' => 'API endpoint not found.'], 404);
        exit;
    }

    /* ------------------------------ Asset shortcuts -------------------------- */
    if ($path === '/favicon.ico') { redirect('/assets/img/favicon.svg', 302); }

    /* ------------------------------ Redirects -------------------------------- */
    $redirects = [
        '/home' => '/', '/services' => '/services.html', '/about' => '/about.html', '/faq' => '/faq.html',
        '/contact' => '/contact.html', '/booking' => '/booking.html', '/privacy' => '/privacy.html', '/terms' => '/terms.html',
    ];
    if (isset($redirects[$path])) { redirect($redirects[$path], 301); }
    if ($path === '/journal.html') {
        $qs = $_SERVER['QUERY_STRING'] ?? '';
        redirect('/journal' . ($qs !== '' ? '?' . $qs : ''), 301);
    }

    /* ------------------------------ Static template pages -------------------- */
    $staticMap = [
        '/' => 'index.html', '/index.html' => 'index.html', '/services.html' => 'services.html', '/about.html' => 'about.html',
        '/faq.html' => 'faq.html', '/contact.html' => 'contact.html', '/booking.html' => 'booking.html',
        '/privacy.html' => 'privacy.html', '/terms.html' => 'terms.html',
    ];
    if (isset($staticMap[$path])) {
        cd_serve_static($pdo, $config, $staticMap[$path]);
        exit;
    }

    /* -------------------------------- Journal -------------------------------- */
    if ($path === '/journal' || $path === '/journal/') {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-cache');
        echo cd_journal_page($pdo, $config, (string)query_param('category', ''));
        exit;
    }
    if (preg_match('#^/journal/([^/]+)$#', $path, $m)) {
        $html = cd_article_page($pdo, $config, rawurldecode($m[1]));
        if ($html !== null) {
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-cache');
            echo $html;
            exit;
        }
        cd_send_error_page($pdo, $config, 404, 'This page has wandered off.', "The page you're looking for doesn't exist or may have moved. Let's get you back to somewhere helpful.");
        exit;
    }

    /* ----------------------------- Service detail ---------------------------- */
    if (preg_match('#^/services/([^/]+)$#', $path, $m)) {
        $html = cd_service_page($pdo, $config, rawurldecode($m[1]));
        if ($html !== null) {
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-cache');
            echo $html;
            exit;
        }
        cd_send_error_page($pdo, $config, 404, 'This page has wandered off.', "The page you're looking for doesn't exist or may have moved. Let's get you back to somewhere helpful.");
        exit;
    }

    /* ---------------------------- Sitemap + robots --------------------------- */
    if ($path === '/sitemap.xml') {
        header('Content-Type: application/xml; charset=utf-8');
        header('Cache-Control: public, max-age=300');
        echo cd_sitemap($pdo, $config);
        exit;
    }
    if ($path === '/robots.txt') {
        header('Content-Type: text/plain; charset=utf-8');
        echo cd_robots($config);
        exit;
    }

    /* ---------------------------------- 404 ---------------------------------- */
    cd_send_error_page($pdo, $config, 404, 'This page has wandered off.', "The page you're looking for doesn't exist or may have moved. Let's get you back to somewhere helpful.");
} catch (Throwable $e) {
    error_log('[caring-doc] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) http_response_code(500);
    if ($apiRequest) {
        if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Something went wrong on our side. Please try again.']);
    } else {
        if (!headers_sent()) header('Content-Type: text/html; charset=utf-8');
        $fallbackPhone = (isset($config) && is_array($config) && !empty($config['clinic']['phone']))
            ? (string)$config['clinic']['phone']
            : (function_exists('cd_cfg') ? (string)cd_cfg('clinic.phone', '+971 4 555 0142') : '+971 4 555 0142');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Something went wrong | Caring Doc</title></head><body style="font-family:system-ui,sans-serif;max-width:640px;margin:12vh auto;padding:0 24px;line-height:1.6;color:#142f2a;"><h1 style="font-family:Georgia,serif;">Something went wrong.</h1><p>We could not load this page. Please try again in a moment, or call our care team on ' . htmlspecialchars($fallbackPhone, ENT_QUOTES, 'UTF-8') . ' if it is urgent.</p><p><a href="/" style="color:#174c45;">Back to home</a></p></body></html>';
    }
}
