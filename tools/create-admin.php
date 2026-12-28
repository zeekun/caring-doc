<?php
/**
 * Create or reset an admin account (CLI only).
 * Usage:
 *   php tools/create-admin.php --email admin@example.com --password "StrongPassw0rd!123" --name "Clinic Administrator"
 * On cPanel, use Terminal/SSH or a one-off cron job if available.
 * Alternatively use phpMyAdmin (see README) if you do not have CLI access.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'CLI only';
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';
$config = cd_config();
$opts = getopt('', ['email:', 'password:', 'name:']);
$email = $opts['email'] ?? ($config['security']['admin_email'] ?? '');
$password = $opts['password'] ?? ($config['security']['admin_password'] ?? '');
$name = $opts['name'] ?? ($config['security']['admin_name'] ?? 'Clinic Administrator');
if (!$email || !$password) {
    fwrite(STDERR, "Usage: php tools/create-admin.php --email you@example.com --password \"StrongPassw0rd!123\" [--name \"Name\"]\n");
    exit(1);
}
try {
    $admin = create_admin(cd_db(), (string)$email, (string)$password, (string)$name);
    echo ($admin['updated'] ? 'Updated' : 'Created') . ' admin account: ' . $admin['email'] . ' (' . $admin['name'] . ")\n";
    echo "Sign in at /admin/ using this email and password.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Could not save admin: ' . $e->getMessage() . "\n");
    exit(1);
}
