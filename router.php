<?php
/**
 * Development router for PHP's built-in server (not used on Apache/shared hosting):
 *   php -S 127.0.0.1:8000 -t . router.php
 * Apache uses .htaccess instead.
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;

// Block sensitive paths even in local development.
if (preg_match('#^/(app|views|templates|database|tests|tools|data|lib|\.git)(/|$)#', $path)
    || in_array($path, ['/config.php', '/config.example.php', '/router.php'], true)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}

// Serve static assets and the admin SPA directly.
if (strpos($path, '/assets/') === 0 || strpos($path, '/admin/') === 0) {
    if (is_file($file)) return false;
    if ($path === '/admin/' && is_file(__DIR__ . '/admin/index.html')) { readfile(__DIR__ . '/admin/index.html'); return true; }
}
if ($path === '/admin' || $path === '/admin/') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/admin/index.html');
    return true;
}
if ($path === '/cron/outbox.php' && is_file($file)) return false;

require __DIR__ . '/index.php';
return true;
