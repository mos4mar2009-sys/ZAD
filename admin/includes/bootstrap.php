<?php

/**
 * تهيئة مشتركة لكل صفحات لوحة التحكم.
 * يجب استدعاء هذا الملف في أول كل صفحة قبل أي إخراج.
 */

require_once dirname(__DIR__, 2) . '/includes/database.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_once __DIR__ . '/icons.php';

requireAdmin();

$csrfToken = generateCSRFToken();
$adminUsername = adminUsername();
$currentAdminPage = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
$uploadDir = dirname(__DIR__, 2) . '/uploads/';

if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}
