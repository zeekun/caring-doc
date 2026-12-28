<?php
/**
 * Outbox worker for cPanel cron.
 *
 * Cron command (every 5 minutes):
 *   wget -q -O - "https://your-domain.example/cron/outbox.php?key=YOUR_CRON_KEY"
 * Or via PHP CLI:
 *   /usr/local/bin/php /home/USERNAME/public_html/cron/outbox.php
 *
 * For web requests the `key` must match security.cron_key in config.php.
 */

ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED);
require_once dirname(__DIR__) . '/app/bootstrap.php';

$config = cd_config();
if (PHP_SAPI !== 'cli') {
    $expected = (string)($config['security']['cron_key'] ?? '');
    $provided = (string)($_GET['key'] ?? '');
    if ($expected === '' || !hash_equals($expected, $provided)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Forbidden';
        exit;
    }
    header('Content-Type: application/json; charset=utf-8');
}

try {
    $pdo = cd_db();
    $config = cd_apply_clinic_settings($pdo, $config);
    $summary = process_outbox($pdo, $config);
    echo json_encode(['ok' => true, 'summary' => $summary]) . (PHP_SAPI === 'cli' ? "\n" : '');
} catch (Throwable $e) {
    error_log('[caring-doc cron] ' . $e->getMessage());
    if (PHP_SAPI !== 'cli') http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Outbox processing failed.']) . (PHP_SAPI === 'cli' ? "\n" : '');
}
