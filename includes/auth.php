<?php

/**
 * ZAD — الجلسات وحماية صفحات لوحة التحكم.
 */

if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * هل يوجد مشرف مسجّل الدخول؟
 */
function isAdminLoggedIn(): bool
{
    return isset($_SESSION['admin_id']);
}

/**
 * حماية صفحات الأدمن وإعادة التوجيه لتسجيل الدخول.
 */
function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

/**
 * منع الدخول لصفحة تسجيل الدخول إذا كان المشرف مسجّلًا بالفعل.
 */
function requireAdminGuest(): void
{
    if (isAdminLoggedIn()) {
        header('Location: dashboard.php');
        exit;
    }
}

/**
 * اسم المشرف الحالي.
 */
function adminUsername(): string
{
    return (string)($_SESSION['admin_username'] ?? 'المشرف');
}

/**
 * توليد توكن CSRF.
 */
function generateCSRFToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * التحقق من توكن CSRF.
 */
function verifyCSRFToken(?string $token): bool
{
    return isset($_SESSION['csrf_token'])
        && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * حقل CSRF جاهز للطباعة داخل النماذج.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(generateCSRFToken()) . '">';
}
