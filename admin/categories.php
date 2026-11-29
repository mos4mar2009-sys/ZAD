<?php

/**
 * ZAD — إدارة المواد الدراسية.
 */

require_once __DIR__ . '/includes/bootstrap.php';

$addValues = [
    'name' => '',
    'description' => '',
    'track' => 'cultural',
];

$openEditId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid security token');
    }

    $action = $_POST['action'] ?? '';

    try {

        /* ---------- إضافة مادة ---------- */

        if ($action === 'add') {

            $addValues['name'] = trim($_POST['name'] ?? '');
            $addValues['description'] = trim($_POST['description'] ?? '');
            $addValues['track'] = $_POST['track'] ?? '';

            if ($addValues['name'] === '') {
                throw new RuntimeException('اكتب اسم المادة أولًا.');
            }

            if (!in_array($addValues['track'], ['specialization', 'cultural'], true)) {
                throw new RuntimeException('المسار التعليمي غير صحيح.');
            }

            $stmt = $pdo->prepare("
                INSERT INTO categories (name, description, track)
                VALUES (?, ?, ?)
            ");

            $stmt->execute([
                $addValues['name'],
                $addValues['description'],
                $addValues['track'],
            ]);

            admin_flash_set('success', 'تمت إضافة المادة بنجاح.');
            header('Location: categories.php');
            exit;
        }

        /* ---------- تعديل مادة ---------- */

        if ($action === 'edit') {

            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $track = $_POST['track'] ?? '';

            $openEditId = $id;

            if ($id <= 0 || $name === '') {
                throw new RuntimeException('البيانات غير مكتملة.');
            }

            if (!in_array($track, ['specialization', 'cultural'], true)) {
                throw new RuntimeException('المسار التعليمي غير صحيح.');
            }

            $stmt = $pdo->prepare("
                UPDATE categories
                SET name = ?, description = ?, track = ?
                WHERE id = ?
            ");

            $stmt->execute([$name, $description, $track, $id]);

            admin_flash_set('success', 'تم تعديل المادة بنجاح.');
            header('Location: categories.php');
            exit;
        }

        /* ---------- حذف مادة ---------- */

        if ($action === 'delete') {

            $id = (int)($_POST['id'] ?? 0);

            if ($id <= 0) {
                throw new RuntimeException('المادة غير موجودة.');
            }

            $stmt = $pdo->prepare("
                SELECT
                    (SELECT COUNT(*) FROM folders WHERE category_id = ?) +
                    (SELECT COUNT(*) FROM posts WHERE category_id = ?)
            ");

            $stmt->execute([$id, $id]);

            if ((int)$stmt->fetchColumn() > 0) {
                throw new RuntimeException('لا يمكن حذف المادة لأنها تحتوي على مجلدات أو محتوى تعليمي.');
            }

            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);

            admin_flash_set('success', 'تم حذف المادة بنجاح.');
            header('Location: categories.php');
            exit;
        }

    } catch (PDOException $e) {

        if ($e->getCode() === '23000') {
            $message = 'هذه المادة موجودة بالفعل داخل المسار المحدد.';
        } else {
            error_log($e->getMessage());
            $message = 'حدث خطأ أثناء حفظ البيانات.';
        }

        admin_flash_set('error', $message);

    } catch (Throwable $e) {

        admin_flash_set('error', $e->getMessage());
    }
}

/* ---------- جلب المواد ---------- */

$categories = $pdo->query("
    SELECT
        c.*,
        (SELECT COUNT(*) FROM folders f WHERE f.category_id = c.id) AS folders_count,
        (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id) AS posts_count
    FROM categories c
    ORDER BY
        CASE WHEN c.track = 'specialization' THEN 1 ELSE 2 END,
        c.id ASC
")->fetchAll();

$specialization = [];
$cultural = [];

foreach ($categories as $category) {
    if ($category['track'] === 'specialization') {
        $specialization[] = $category;
    } else {
        $cultural[] = $category;
    }
}

$tracks = zad_tracks();

ob_start();
?>
<a class="btn btn--primary" href="#add-category">
    <?= admin_icon('plus', 18) ?>
    <span>إضافة مادة</span>
</a>
<?php
$pageActions = ob_get_clean();

$pageTitle = 'المواد الدراسية';
$pageSubtitle = 'أضف المواد وعدّلها ونظّمها داخل المسارين التعليميين.';
$activeNav = 'categories';

require __DIR__ . '/includes/header.php';
?>

<section class="admin-card" id="add-category">
    <div class="admin-card__head">
        <div>
            <h2>إضافة مادة جديدة</h2>
            <p>اختر المسار التعليمي واكتب اسم المادة ووصفها.</p>
        </div>
        <span class="admin-badge admin-badge--soft"><?= admin_icon('book', 15) ?> مادة جديدة</span>
    </div>

    <div class="admin-card__body">
        <form method="POST" class="admin-form">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="add">

            <div class="form-grid">
                <div class="field">
                    <label for="add-name">اسم المادة <span class="req" aria-hidden="true">*</span></label>
                    <input type="text" id="add-name" name="name" maxlength="150" required
                           value="<?= h($addValues['name']) ?>" placeholder="مثال: الكيمياء">
                </div>

                <div class="field">
                    <label for="add-track">المسار التعليمي <span class="req" aria-hidden="true">*</span></label>
                    <select id="add-track" name="track" required>
                        <option value="cultural" <?= $addValues['track'] === 'cultural' ? 'selected' : '' ?>>
                            <?= h($tracks['cultural']['name']) ?>
                        </option>
                        <option value="specialization" <?= $addValues['track'] === 'specialization' ? 'selected' : '' ?>>
                            <?= h($tracks['specialization']['name']) ?>
                        </option>
                    </select>
                </div>
            </div>

            <div class="field">
                <label for="add-description">وصف المادة</label>
                <textarea id="add-description" name="description" rows="2"
                          placeholder="وصف مختصر يظهر للطلاب في صفحة المادة"><?= h($addValues['description']) ?></textarea>
                <p class="field__hint">اختياري، لكنه يساعد الطالب على معرفة محتوى المادة.</p>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary">
                    <?= admin_icon('plus', 18) ?>
                    <span>إضافة المادة</span>
                </button>
            </div>
        </form>
    </div>
</section>

<?php
$sections = [
    'specialization' => [
        'title' => $tracks['specialization']['name'],
        'description' => $tracks['specialization']['description'],
        'items' => $specialization,
    ],
    'cultural' => [
        'title' => $tracks['cultural']['name'],
        'description' => $tracks['cultural']['description'],
        'items' => $cultural,
    ],
];
?>

<?php foreach ($sections as $trackKey => $section): ?>

    <section class="admin-section">
        <div class="admin-section__head">
            <div>
                <h2><?= h($section['title']) ?></h2>
                <p><?= h($section['description']) ?></p>
            </div>
            <span class="admin-count">
                <?= h(zad_plural(count($section['items']), 'مادة واحدة', 'مادتان', 'مواد', 'مادة')) ?>
            </span>
        </div>

        <?php if (empty($section['items'])): ?>

            <div class="admin-empty admin-empty--sm">
                <span class="admin-empty__icon"><?= admin_icon('book', 24) ?></span>
                <p>لا توجد مواد في هذا المسار بعد.</p>
                <a class="btn btn--secondary btn--sm" href="#add-category">إضافة مادة</a>
            </div>

        <?php else: ?>

            <div class="subject-grid">
                <?php foreach ($section['items'] as $category): ?>
                    <?php
                    $categoryId = (int)$category['id'];
                    $foldersCount = (int)$category['folders_count'];
                    $postsCount = (int)$category['posts_count'];
                    $hasContent = ($foldersCount + $postsCount) > 0;
                    ?>
                    <article class="subject-card">
                        <div class="subject-card__head">
                            <img class="subject-card__art"
                                 src="../assets/images/<?= h(zad_subject_image($category['name'])) ?>"
                                 alt="" width="64" height="48" loading="lazy">

                            <div class="subject-card__title">
                                <h3><?= h($category['name']) ?></h3>
                                <span class="track-chip track-chip--<?= h($trackKey) ?>">
                                    <?= h($tracks[$trackKey]['name']) ?>
                                </span>
                            </div>

                            <a class="icon-btn" href="../subject.php?id=<?= $categoryId ?>"
                               target="_blank" rel="noopener"
                               aria-label="معاينة <?= h($category['name']) ?>" title="معاينة">
                                <?= admin_icon('eye', 18) ?>
                            </a>
                        </div>

                        <p class="subject-card__desc">
                            <?= $category['description'] !== ''
                                ? h(zad_truncate($category['description'], 120))
                                : 'لا يوجد وصف لهذه المادة بعد.' ?>
                        </p>

                        <dl class="mini-stats">
                            <div>
                                <dt>المجلدات</dt>
                                <dd><?= $foldersCount ?></dd>
                            </div>
                            <div>
                                <dt>المحتوى</dt>
                                <dd><?= $postsCount ?></dd>
                            </div>
                        </dl>

                        <div class="subject-card__actions">
                            <a class="btn btn--ghost btn--sm" href="folders.php#category-<?= $categoryId ?>">
                                <?= admin_icon('folder', 16) ?>
                                <span>المجلدات</span>
                            </a>

                            <?php if ($hasContent): ?>
                                <span class="admin-hint-inline" title="احذف المحتوى والمجلدات أولًا">
                                    <?= admin_icon('lock', 14) ?>
                                    لا يمكن الحذف
                                </span>
                            <?php else: ?>
                                <form method="POST"
                                      data-confirm="سيتم حذف مادة «<?= h($category['name']) ?>» نهائيًا. هل أنت متأكد؟">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $categoryId ?>">
                                    <button type="submit" class="btn btn--danger-ghost btn--sm">
                                        <?= admin_icon('trash', 16) ?>
                                        <span>حذف</span>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <details class="edit-panel" <?= $openEditId === $categoryId ? 'open' : '' ?>>
                            <summary>
                                <?= admin_icon('edit', 16) ?>
                                <span>تعديل بيانات المادة</span>
                            </summary>

                            <form method="POST" class="admin-form admin-form--compact">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="id" value="<?= $categoryId ?>">

                                <div class="form-grid">
                                    <div class="field">
                                        <label for="edit-name-<?= $categoryId ?>">اسم المادة</label>
                                        <input type="text" id="edit-name-<?= $categoryId ?>"
                                               name="name" maxlength="150" required
                                               value="<?= h($category['name']) ?>">
                                    </div>

                                    <div class="field">
                                        <label for="edit-track-<?= $categoryId ?>">المسار</label>
                                        <select id="edit-track-<?= $categoryId ?>" name="track">
                                            <option value="cultural" <?= $category['track'] === 'cultural' ? 'selected' : '' ?>>
                                                <?= h($tracks['cultural']['name']) ?>
                                            </option>
                                            <option value="specialization" <?= $category['track'] === 'specialization' ? 'selected' : '' ?>>
                                                <?= h($tracks['specialization']['name']) ?>
                                            </option>
                                        </select>
                                    </div>
                                </div>

                                <div class="field">
                                    <label for="edit-description-<?= $categoryId ?>">الوصف</label>
                                    <textarea id="edit-description-<?= $categoryId ?>"
                                              name="description" rows="2"><?= h($category['description']) ?></textarea>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn btn--primary btn--sm">
                                        <?= admin_icon('save', 16) ?>
                                        <span>حفظ التعديلات</span>
                                    </button>
                                    <a class="btn btn--ghost btn--sm" href="categories.php">إلغاء</a>
                                </div>
                            </form>
                        </details>
                    </article>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>
    </section>

<?php endforeach; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
