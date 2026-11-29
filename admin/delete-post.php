<?php

/**
 * ZAD — تحويل قديم: حذف المحتوى يتم من صفحة posts.php.
 */

require_once __DIR__ . '/includes/bootstrap.php';

header('Location: posts.php', true, 301);
exit;
