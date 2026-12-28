<?php
/** Load all application modules and return [PDO, config]. */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/markdown.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/availability.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/home.php';
require_once __DIR__ . '/spam.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/render.php';
require_once __DIR__ . '/pages.php';
require_once __DIR__ . '/api_public.php';
require_once __DIR__ . '/api_admin.php';

function cd_bootstrap(): array {
    $config = cd_config();
    $pdo = cd_db();
    $config = cd_apply_clinic_settings($pdo, $config);
    ensure_admin_from_config($pdo);
    return [$pdo, $config];
}
