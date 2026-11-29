<?php

/**
 * ZAD — تحويل قديم: تعديل المحتوى أصبح داخل post-form.php.
 */

require_once __DIR__ . '/includes/bootstrap.php';

$id = (int)($_GET['id'] ?? 0);

header(
    'Location: post-form.php' . ($id > 0 ? '?id=' . $id : ''),
    true,
    301
);
exit;
