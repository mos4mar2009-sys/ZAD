<?php

/* =====================================
   ZAD — دوال مشتركة للواجهة العامة ولوحة التحكم
==================================== */

if (!function_exists('h')) {
    /**
     * تهريب النصوص قبل طباعتها في HTML.
     */
    function h($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

/* المسارات التعليمية */
function zad_tracks(): array
{
    return [
        'specialization' => [
            'name' => 'مسار التخصص',
            'description' => 'مواد تخصصك ومصادر تعلمك.',
            'image' => 'Programming.png',
        ],
        'cultural' => [
            'name' => 'مسار المواد الثقافية',
            'description' => 'جميع المواد الثقافية في مكان واحد.',
            'image' => 'culutral.png',
        ],
    ];
}

/* صورة كل مادة */
function zad_subject_image(string $name): string
{
    $map = [
        'البرمجة' => 'Programming.png',
        'الشبكات' => 'Programming.png',
        'الاتصالات' => 'Programming.png',
        'تكنولوجيا المعلومات' => 'Programming.png',
        'اللغة العربية' => 'arcbic.png',
        'التربية الدينية' => 'religion.png',
        'الاقتصاد' => 'economics.png',
        'الدراسات الاجتماعية' => 'scoial_studies.png',
        'الفيزياء' => 'physics.png',
        'اللغة الإنجليزية' => 'english.png',
        'الرياضيات' => 'math.png',
    ];

    return $map[$name] ?? 'file.png';
}

/* أنواع المحتوى */
function zad_content_types(): array
{
    return [
        'book' => ['label' => 'كتاب', 'plural' => 'الكتب', 'image' => 'book.png'],
        'exam' => ['label' => 'امتحان', 'plural' => 'الامتحانات', 'image' => 'exam.png'],
        'summary' => ['label' => 'ملخص', 'plural' => 'الملخصات', 'image' => 'summary.png'],
        'note' => ['label' => 'ملاحظة', 'plural' => 'الملاحظات', 'image' => 'notes.png'],
    ];
}

function zad_type(string $key): array
{
    $types = zad_content_types();

    return $types[$key] ?? ['label' => 'محتوى', 'plural' => 'المحتوى', 'image' => 'file.png'];
}

/* الجمع العربي: صفر / واحد / اثنان / 3-10 / 11+ */
function zad_plural(int $n, string $one, string $two, string $few, string $many): string
{
    $n = (int)$n;

    if ($n === 1) return $one;
    if ($n === 2) return $two;
    if ($n >= 3 && $n <= 10) return $n . ' ' . $few;

    return $n . ' ' . $many;
}

function zad_items_label(int $n): string
{
    if ((int)$n === 0) return 'لا يوجد محتوى بعد';

    return zad_plural($n, 'محتوى واحد', 'محتويان', 'محتويات', 'محتوى');
}

/* بطاقة ملف (تُستخدم في صفحة المادة والبحث) */
function zad_render_file_row(array $post, array $options = []): void
{
    $type = zad_type($post['content_type'] ?? '');
    $showSubject = !empty($options['subject']);
    $id = (int)$post['id'];
    ?>
    <li class="file-row" data-type="<?= h($post['content_type'] ?? '') ?>">

        <a class="file-row__art" href="details.php?id=<?= $id ?>" tabindex="-1" aria-hidden="true">
            <img src="assets/images/<?= h($type['image']) ?>" alt="" width="72" height="72" loading="lazy">
        </a>

        <div class="file-row__body">

            <div class="file-row__meta">
                <span class="chip chip--<?= h($post['content_type'] ?? 'other') ?>">
                    <?= h($type['label']) ?>
                </span>

                <?php if ($showSubject && !empty($post['category_name'])): ?>
                    <a class="file-row__subject"
                       href="subject.php?id=<?= (int)$post['category_id'] ?><?= !empty($post['folder_id']) ? '&amp;folder=' . (int)$post['folder_id'] : '' ?>">
                        <?= h($post['category_name']) ?>
                    </a>
                <?php endif; ?>
            </div>

            <h3 class="file-row__title">
                <a href="details.php?id=<?= $id ?>"><?= h($post['title']) ?></a>
            </h3>

            <?php if (!empty($post['description'])): ?>
                <p class="file-row__desc"><?= h($post['description']) ?></p>
            <?php endif; ?>

            <?php if (!empty($post['content_body'])): ?>
                <details class="notes">
                    <summary>عرض الملاحظات</summary>
                    <div class="notes__body"><?= nl2br(h($post['content_body'])) ?></div>
                </details>
            <?php endif; ?>

        </div>

        <div class="file-row__actions">
            <?php if (!empty($post['file_path'])): ?>
                <a class="btn btn--primary btn--sm"
                   href="view-file.php?id=<?= $id ?>"
                   target="_blank" rel="noopener">
                    فتح الملف
                </a>
                <a class="btn btn--ghost btn--sm"
                   href="view-file.php?id=<?= $id ?>&amp;download=1">
                    تحميل
                </a>
            <?php else: ?>
                <a class="btn btn--ghost btn--sm" href="details.php?id=<?= $id ?>">
                    قراءة المحتوى
                </a>
            <?php endif; ?>
        </div>

    </li>
    <?php
}

/* ---------- مساعدات التنسيق ---------- */

function zad_format_bytes(?int $bytes): string
{
    $bytes = (int)$bytes;

    if ($bytes <= 0) return '—';

    if ($bytes >= 1024 * 1024) {
        return number_format($bytes / (1024 * 1024), 1) . ' م.ب';
    }

    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0) . ' ك.ب';
    }

    return $bytes . ' بايت';
}

function zad_format_date(?string $date, string $format = 'Y/m/d'): string
{
    if (empty($date)) return '—';

    $timestamp = strtotime($date);

    return $timestamp ? date($format, $timestamp) : '—';
}

function zad_weekday_ar(string $date): string
{
    $names = [
        '0' => 'الأحد',
        '1' => 'الاثنين',
        '2' => 'الثلاثاء',
        '3' => 'الأربعاء',
        '4' => 'الخميس',
        '5' => 'الجمعة',
        '6' => 'السبت',
    ];

    $timestamp = strtotime($date);

    return $names[date('w', $timestamp ?: time())] ?? '';
}

function zad_truncate(?string $text, int $limit = 120): string
{
    $text = trim((string)$text);

    if ($text === '') return '';

    if (function_exists('mb_strlen') && mb_strlen($text, 'UTF-8') > $limit) {
        return mb_substr($text, 0, $limit, 'UTF-8') . '…';
    }

    return $text;
}

/* ---------- رفع الملفات ---------- */

/**
 * يخزّن ملف PDF مرفوعًا ويعيد [file_path, original_filename, mime_type, file_size].
 * يعيد [null, null, null, null] إذا لم يُرفع أي ملف.
 *
 * @throws RuntimeException
 */
function zad_store_pdf(array $file, string $uploadDir): array
{
    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($error === UPLOAD_ERR_NO_FILE) {
        return [null, null, null, null];
    }

    if ($error !== UPLOAD_ERR_OK) {
        throw new RuntimeException('تعذر رفع الملف. حاول مرة أخرى.');
    }

    $max = defined('ZAD_UPLOAD_MAX') ? ZAD_UPLOAD_MAX : 50 * 1024 * 1024;
    $maxLabel = defined('ZAD_UPLOAD_MAX_LABEL') ? ZAD_UPLOAD_MAX_LABEL : '50 ميجابايت';

    if ((int)($file['size'] ?? 0) > $max) {
        throw new RuntimeException('حجم الملف أكبر من الحد المسموح (' . $maxLabel . ').');
    }

    $tmp = (string)($file['tmp_name'] ?? '');

    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('الملف المرفوع غير صالح.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo->file($tmp);
    $extension = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));

    if ($detectedMime !== 'application/pdf' || $extension !== 'pdf') {
        throw new RuntimeException('المسموح به ملفات PDF فقط.');
    }

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('تعذر إنشاء مجلد الملفات.');
    }

    $newFilename = bin2hex(random_bytes(20)) . '.pdf';
    $target = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $newFilename;

    if (!move_uploaded_file($tmp, $target)) {
        throw new RuntimeException('تعذر حفظ الملف على السيرفر.');
    }

    return [
        'uploads/' . $newFilename,
        basename((string)$file['name']),
        $detectedMime,
        (int)$file['size'],
    ];
}

/**
 * يحذف ملفًا مرفوعًا بأمان داخل مجلد uploads فقط.
 */
function zad_delete_upload(?string $relativePath, string $uploadRoot): void
{
    if (empty($relativePath)) return;

    $relative = str_replace('\\', '/', $relativePath);

    if (strpos($relative, 'uploads/') === 0) {
        $relative = substr($relative, 8);
    }

    $base = realpath($uploadRoot);

    if (!$base) return;

    $full = realpath($base . DIRECTORY_SEPARATOR . $relative);

    if (
        $full &&
        strpos(strtolower($full), strtolower($base . DIRECTORY_SEPARATOR)) === 0 &&
        is_file($full)
    ) {
        @unlink($full);
    }
}

/**
 * يبني ترويسة Content-Disposition آمنة وتدعم الأسماء العربية.
 */
function zad_content_disposition(string $filename, bool $download = false): string
{
    $filename = trim($filename) !== '' ? trim($filename) : 'document.bin';

    if (!preg_match('/\.[A-Za-z0-9]{1,10}$/', $filename)) {
        $filename .= '.bin';
    }

    $fallback = preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename);

    if ($fallback === '' || $fallback === null) {
        $fallback = 'document.bin';
    }

    return ($download ? 'attachment' : 'inline')
        . '; filename="' . $fallback . '"'
        . "; filename*=UTF-8''" . rawurlencode($filename);
}

/* ---------- رسائل لوحة التحكم (Flash) ---------- */

function admin_flash_set(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }

    $allowed = ['success', 'error', 'info', 'warning'];

    $_SESSION['admin_flash'] = [
        'type' => in_array($type, $allowed, true) ? $type : 'info',
        'message' => $message,
    ];
}

function admin_flash_render(): void
{
    if (empty($_SESSION['admin_flash'])) {
        return;
    }

    $flash = $_SESSION['admin_flash'];
    unset($_SESSION['admin_flash']);

    $type = in_array($flash['type'] ?? '', ['success', 'error', 'info', 'warning'], true)
        ? $flash['type']
        : 'info';

    $icons = [
        'success' => '<path d="M20 6 9 17l-5-5"/>',
        'error' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v5"/><path d="M12 16h.01"/>',
        'warning' => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
    ];
    ?>
    <div class="admin-toast admin-toast--<?= h($type) ?>" data-toast role="status" aria-live="polite">
        <span class="admin-toast__icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none"
                 stroke="currentColor" stroke-width="1.9"
                 stroke-linecap="round" stroke-linejoin="round">
                <?= $icons[$type] ?? $icons['info'] ?>
            </svg>
        </span>
        <span class="admin-toast__text"><?= h($flash['message'] ?? '') ?></span>
        <button type="button" class="admin-toast__close" data-toast-close aria-label="إغلاق التنبيه">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M18 6 6 18M6 6l12 12"/>
            </svg>
        </button>
    </div>
    <?php
}

/**
 * يبني رابطًا مع الاحتفاظ بمعاملات الصفحة الحالية.
 */
function zad_query_string(array $overrides = []): string
{
    $params = array_merge($_GET, $overrides);

    foreach ($params as $key => $value) {
        if ($value === '' || $value === null) {
            unset($params[$key]);
        }
    }

    return http_build_query($params);
}
