<?php

/**
 * ZAD — إعدادات التطبيق الأساسية.
 *
 * يمكن تخصيص بيانات الاتصال بقاعدة البيانات عبر متغيرات البيئة
 * (مفيد عند النشر على استضافة) أو استخدام القيم الافتراضية المحلية.
 */

define('DB_HOST', getenv('ZAD_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('ZAD_DB_NAME') ?: 'zad_learning_hub');
define('DB_USER', getenv('ZAD_DB_USER') ?: 'root');
define('DB_PASS', getenv('ZAD_DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

/* الحد الأقصى لرفع ملف PDF (50 ميجابايت) */
define('ZAD_UPLOAD_MAX', 50 * 1024 * 1024);
define('ZAD_UPLOAD_MAX_LABEL', '50 ميجابايت');

/* المنطقة الزمنية والترميز */
define('ZAD_TIMEZONE', 'Africa/Cairo');

date_default_timezone_set(ZAD_TIMEZONE);

if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}
