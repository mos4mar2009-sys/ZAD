<?php

// التحقق من رقم المادة
$categoryId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

// التحقق من رقم المجلد
$folderId = filter_input(
    INPUT_GET,
    'folder',
    FILTER_VALIDATE_INT
);

// التأكد من صحة البيانات
if (
    !$categoryId ||
    ($folderId !== null && $folderId === false)
) {
    http_response_code(404);
    exit('المجلد غير موجود.');
}

// تجهيز رابط صفحة المادة
$url = 'subject.php?id=' . $categoryId;

// إضافة رقم المجلد إن وجد
if ($folderId) {
    $url .= '&folder=' . $folderId;
}

// الانتقال إلى صفحة عرض المجلدات
header('Location: ' . $url, true, 302);
exit;