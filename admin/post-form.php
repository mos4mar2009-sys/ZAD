<?php

/**
 * ZAD — إضافة أو تعديل محتوى تعليمي.
 */

require_once __DIR__ . '/includes/bootstrap.php';

$types = zad_content_types();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$isEdit = $id > 0;
$post = null;

if ($isEdit) {
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->execute([$id]);
    $post = $stmt->fetch();

    if (!$post) {
        http_response_code(404);
        exit('المحتوى غير موجود.');
    }
}

$form = [
    'category_id' => (int)($post['category_id'] ?? 0),
    'folder_id' => (int)($post['folder_id'] ?? 0),
    'title' => (string)($post['title'] ?? ''),
    'description' => (string)($post['description'] ?? ''),
    'content_type' => (string)($post['content_type'] ?? 'book'),
    'content_body' => (string)($post['content_body'] ?? ''),
    'is_published' => $isEdit ? (int)$post['is_published'] : 1,
];

$removeFile = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid security token');
    }

    $form['category_id'] = (int)($_POST['category_id'] ?? 0);
    $form['folder_id'] = (int)($_POST['folder_id'] ?? 0);
    $form['title'] = trim($_POST['title'] ?? '');
    $form['description'] = trim($_POST['description'] ?? '');
    $form['content_type'] = $_POST['content_type'] ?? '';
    $form['content_body'] = trim($_POST['content_body'] ?? '');
    $form['is_published'] = isset($_POST['is_published']) ? 1 : 0;
    $removeFile = isset($_POST['remove_file']);

    $newUploadedPath = null;

    try {

        if ($form['category_id'] <= 0 || $form['title'] === '') {
            throw new RuntimeException('اختر المادة واكتب عنوان المحتوى.');
        }

        if (function_exists('mb_strlen') && mb_strlen($form['title'], 'UTF-8') > 200) {
            throw new RuntimeException('عنوان المحتوى أطول من 200 حرف.');
        }

        if (!array_key_exists($form['content_type'], $types)) {
            throw new RuntimeException('نوع المحتوى غير صحيح.');
        }

        $stmt = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
        $stmt->execute([$form['category_id']]);

        if (!$stmt->fetch()) {
            throw new RuntimeException('المادة المحددة غير موجودة.');
        }

        $folderId = $form['folder_id'] > 0 ? $form['folder_id'] : null;

        if ($folderId !== null) {
            $stmt = $pdo->prepare("
                SELECT id FROM folders
                WHERE id = ? AND category_id = ?
            ");
            $stmt->execute([$folderId, $form['category_id']]);

            if (!$stmt->fetch()) {
                throw new RuntimeException('المجلد غير تابع للمادة المحددة.');
            }
        }

        $filePath = $post['file_path'] ?? null;
        $originalFilename = $post['original_filename'] ?? null;
        $mimeType = $post['mime_type'] ?? null;
        $fileSize = $post['file_size'] ?? null;

        [$uploadedPath, $uploadedName, $uploadedMime, $uploadedSize] =
            zad_store_pdf($_FILES['file'] ?? [], $uploadDir);

        if ($uploadedPath !== null) {
            $newUploadedPath = $uploadedPath;
            $filePath = $uploadedPath;
            $originalFilename = $uploadedName;
            $mimeType = $uploadedMime;
            $fileSize = $uploadedSize;
        } elseif ($removeFile) {
            $filePath = null;
            $originalFilename = null;
            $mimeType = null;
            $fileSize = null;
        }

        if ($form['content_body'] === '' && $filePath === null) {
            throw new RuntimeException('أضف ملف PDF أو اكتب المحتوى التعليمي.');
        }

        if ($isEdit) {

            $stmt = $pdo->prepare("
                UPDATE posts SET
                    category_id = ?,
                    folder_id = ?,
                    title = ?,
                    description = ?,
                    content_type = ?,
                    content_body = ?,
                    file_path = ?,
                    original_filename = ?,
                    mime_type = ?,
                    file_size = ?,
                    is_published = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $form['category_id'],
                $folderId,
                $form['title'],
                $form['description'],
                $form['content_type'],
                $form['content_body'],
                $filePath,
                $originalFilename,
                $mimeType,
                $fileSize,
                $form['is_published'],
                $id,
            ]);

        } else {

            $stmt = $pdo->prepare("
                INSERT INTO posts (
                    category_id,
                    folder_id,
                    title,
                    description,
                    content_type,
                    content_body,
                    file_path,
                    original_filename,
                    mime_type,
                    file_size,
                    is_published
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $form['category_id'],
                $folderId,
                $form['title'],
                $form['description'],
                $form['content_type'],
                $form['content_body'],
                $filePath,
                $originalFilename,
                $mimeType,
                $fileSize,
                $form['is_published'],
            ]);
        }

        if (
            !empty($post['file_path']) &&
            ($newUploadedPath !== null || $removeFile)
        ) {
            zad_delete_upload($post['file_path'], $uploadDir);
        }

        admin_flash_set(
            'success',
            $isEdit ? 'تم حفظ تعديلات المحتوى بنجاح.' : 'تمت إضافة المحتوى بنجاح.'
        );

        header('Location: posts.php');
        exit;

    } catch (Throwable $e) {

        if ($newUploadedPath !== null) {
            zad_delete_upload($newUploadedPath, $uploadDir);
        }

        if ($e instanceof PDOException) {
            error_log($e->getMessage());
            admin_flash_set('error', 'حدث خطأ أثناء حفظ المحتوى في قاعدة البيانات.');
        } else {
            admin_flash_set('error', $e->getMessage());
        }
    }
}

/* ---------- البيانات المساعدة ---------- */

$categories = $pdo->query("
    SELECT id, name
    FROM categories
    ORDER BY
        CASE WHEN track = 'specialization' THEN 1 ELSE 2 END,
        name
")->fetchAll();

$folders = $pdo->query("
    SELECT id, category_id, parent_id, name
    FROM folders
    ORDER BY category_id, parent_id, sort_order, id
")->fetchAll();

$hasCurrentFile = !empty($post['file_path']);

$pageTitle = $isEdit ? 'تعديل المحتوى' : 'إضافة محتوى جديد';
$pageSubtitle = $isEdit
    ? 'عدّل بيانات المحتوى أو استبدل ملف PDF ثم احفظ التغييرات.'
    : 'أضف كتابًا أو ملخصًا أو امتحانًا وحدد مكانه داخل المنصة.';
$activeNav = 'posts';

ob_start();
?>
<a class="btn btn--ghost" href="posts.php">
    <?= admin_icon('arrow-right', 17) ?>
    <span>رجوع للمحتوى</span>
</a>
<?php
$pageActions = ob_get_clean();

require __DIR__ . '/includes/header.php';
?>

<form method="POST" enctype="multipart/form-data" class="post-form" data-loading-form>
    <?= csrfField() ?>

    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= $id ?>">
    <?php endif; ?>

    <div class="post-form__layout">

        <div class="post-form__main">

            <section class="admin-card">
                <div class="admin-card__head">
                    <div>
                        <h2>بيانات المحتوى</h2>
                        <p>اكتب عنوانًا واضحًا ووصفًا مختصرًا يظهر للطلاب.</p>
                    </div>
                    <span class="admin-badge admin-badge--soft">
                        <?= admin_icon('file-text', 15) ?>
                        <?= $isEdit ? 'تعديل' : 'محتوى جديد' ?>
                    </span>
                </div>

                <div class="admin-card__body">
                    <div class="field">
                        <div class="field__label-row">
                            <label for="title">عنوان المحتوى <span class="req" aria-hidden="true">*</span></label>
                            <span class="field__counter" data-counter-for="title">0 / 200</span>
                        </div>
                        <input type="text" id="title" name="title" maxlength="200" required
                               data-counter-input data-counter-max="200"
                               value="<?= h($form['title']) ?>"
                               placeholder="مثال: مراجعة الوحدة الأولى — اللغة العربية">
                    </div>

                    <div class="field">
                        <label for="description">وصف المحتوى</label>
                        <textarea id="description" name="description" rows="3"
                                  placeholder="وصف مختصر يظهر في قائمة المحتوى وصفحة التفاصيل"><?= h($form['description']) ?></textarea>
                        <p class="field__hint">اختياري، ويفضل أن يكون في سطر أو سطرين.</p>
                    </div>

                    <div class="field">
                        <label for="content_body">المحتوى المكتوب أو الملاحظات</label>
                        <textarea id="content_body" name="content_body" rows="10"
                                  placeholder="اكتب الملاحظات أو الشرح هنا... يمكنك ترك الحقل فارغًا إذا كان لديك ملف PDF."><?= h($form['content_body']) ?></textarea>
                        <p class="field__hint">مطلوب فقط إذا لم ترفع ملف PDF.</p>
                    </div>
                </div>
            </section>

            <section class="admin-card">
                <div class="admin-card__head">
                    <div>
                        <h2>ملف PDF</h2>
                        <p>الملفات المسموح بها: PDF فقط، بحد أقصى <?= h(ZAD_UPLOAD_MAX_LABEL) ?>.</p>
                    </div>
                    <span class="admin-badge admin-badge--soft">
                        <?= admin_icon('file-text', 15) ?>
                        PDF
                    </span>
                </div>

                <div class="admin-card__body">

                    <?php if ($hasCurrentFile): ?>
                        <div class="current-file">
                            <span class="current-file__icon"><?= admin_icon('file-text', 22) ?></span>
                            <div class="current-file__meta">
                                <strong><?= h($post['original_filename'] ?: 'ملف PDF') ?></strong>
                                <small>PDF · <?= h(zad_format_bytes((int)$post['file_size'])) ?></small>
                            </div>
                            <a class="icon-btn" href="../<?= h($post['file_path']) ?>"
                               target="_blank" rel="noopener"
                               aria-label="فتح الملف الحالي" title="فتح الملف">
                                <?= admin_icon('eye', 18) ?>
                            </a>
                        </div>

                        <label class="checkbox-row">
                            <input type="checkbox" name="remove_file" value="1" <?= $removeFile ? 'checked' : '' ?>>
                            <span>حذف الملف الحالي (سيتم حذفه بعد حفظ التعديلات)</span>
                        </label>
                    <?php endif; ?>

                    <label class="upload-zone" for="file" data-dropzone>
                        <input type="file" id="file" name="file"
                               accept=".pdf,application/pdf"
                               class="visually-hidden"
                               data-file-input
                               data-max-size="<?= (int)ZAD_UPLOAD_MAX ?>"
                               data-max-label="<?= h(ZAD_UPLOAD_MAX_LABEL) ?>">

                        <span class="upload-zone__icon"><?= admin_icon('upload', 24) ?></span>
                        <span class="upload-zone__title">اسحب ملف PDF هنا أو اضغط للاختيار</span>
                        <span class="upload-zone__hint">PDF فقط — حتى <?= h(ZAD_UPLOAD_MAX_LABEL) ?></span>
                        <span class="upload-zone__file" data-file-name>لم يتم اختيار ملف</span>
                    </label>

                </div>
            </section>

        </div>

        <aside class="post-form__side">

            <section class="admin-card">
                <div class="admin-card__head">
                    <div>
                        <h2>التنظيم</h2>
                        <p>حدد مكان المحتوى داخل المنصة.</p>
                    </div>
                </div>

                <div class="admin-card__body">
                    <div class="field">
                        <label for="categorySelect">المادة الدراسية <span class="req" aria-hidden="true">*</span></label>
                        <select name="category_id" id="categorySelect" required>
                            <option value="">اختر المادة</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int)$category['id'] ?>"
                                    <?= $form['category_id'] === (int)$category['id'] ? 'selected' : '' ?>>
                                    <?= h($category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="folderSelect">المجلد أو الدرس</label>
                        <select name="folder_id" id="folderSelect">
                            <option value="">بدون مجلد</option>
                            <?php foreach ($folders as $folder): ?>
                                <option value="<?= (int)$folder['id'] ?>"
                                        data-category="<?= (int)$folder['category_id'] ?>"
                                    <?= $form['folder_id'] === (int)$folder['id'] ? 'selected' : '' ?>>
                                    <?= h($folder['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="field__hint">تظهر مجلدات المادة المختارة فقط.</p>
                    </div>

                    <div class="field">
                        <label for="content_type">نوع المحتوى <span class="req" aria-hidden="true">*</span></label>
                        <select name="content_type" id="content_type" required>
                            <?php foreach ($types as $key => $type): ?>
                                <option value="<?= h($key) ?>" <?= $form['content_type'] === $key ? 'selected' : '' ?>>
                                    <?= h($type['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </section>

            <section class="admin-card post-form__publish">
                <div class="admin-card__head">
                    <div>
                        <h2>النشر</h2>
                        <p>تحكم في ظهور المحتوى للطلاب.</p>
                    </div>
                </div>

                <div class="admin-card__body">
                    <label class="switch">
                        <input type="checkbox" name="is_published" value="1"
                            <?= $form['is_published'] === 1 ? 'checked' : '' ?>>
                        <span class="switch__track" aria-hidden="true"><span class="switch__thumb"></span></span>
                        <span class="switch__text">
                            <strong>نشر للطلاب</strong>
                            <small>عند الإيقاف يظل المحتوى محفوظًا لكنه لا يظهر في الموقع.</small>
                        </span>
                    </label>

                    <div class="form-actions form-actions--stack">
                        <button type="submit" class="btn btn--primary" data-loading-btn>
                            <?= admin_icon('save', 18) ?>
                            <span><?= $isEdit ? 'حفظ التعديلات' : 'حفظ المحتوى' ?></span>
                        </button>

                        <a class="btn btn--ghost" href="posts.php">إلغاء</a>
                    </div>
                </div>
            </section>

        </aside>

    </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
