<?php

require_once 'includes/database.php';
require_once 'includes/functions.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(404);
    exit('الملف غير موجود');
}

$stmt = $pdo->prepare("
    SELECT
        title,
        file_path,
        original_filename,
        mime_type
    FROM posts
    WHERE id = ?
    AND is_published = 1
    LIMIT 1
");

$stmt->execute([$id]);

$post = $stmt->fetch();

if (!$post || empty($post['file_path'])) {
    http_response_code(404);
    exit('الملف غير متاح');
}

$uploadRoot = realpath(__DIR__ . '/uploads');

if (!$uploadRoot) {
    http_response_code(404);
    exit('مجلد الملفات غير موجود');
}

$relativePath = str_replace('\\', '/', $post['file_path']);

if (strpos($relativePath, 'uploads/') === 0) {
    $relativePath = substr($relativePath, 8);
}

$filePath = realpath($uploadRoot . DIRECTORY_SEPARATOR . $relativePath);

if (
    !$filePath ||
    strpos(
        strtolower($filePath),
        strtolower($uploadRoot . DIRECTORY_SEPARATOR)
    ) !== 0 ||
    !is_file($filePath)
) {
    http_response_code(404);
    exit('الملف غير موجود');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$detected = $finfo->file($filePath) ?: 'application/octet-stream';
$isPdf = $detected === 'application/pdf';

if (!$isPdf) {
    // الملفات غير PDF تُرسل دائمًا كتحميل آمن، لا كصفحة داخل المتصفح.
    $detected = 'application/octet-stream';
}

$filename = trim((string)($post['original_filename'] ?? ''));

if ($filename === '') {
    $filename = trim((string)($post['title'] ?? '')) . ($isPdf ? '.pdf' : '.bin');
}

$download = isset($_GET['download']) && $_GET['download'] !== '0';

header('Content-Type: ' . $detected);
header('Content-Disposition: ' . zad_content_disposition($filename, $download || !$isPdf));
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: private, max-age=0, must-revalidate');

readfile($filePath);

exit;
