<?php

/**
 * ZAD — إدارة المجلدات.
 */

require_once __DIR__ . '/includes/bootstrap.php';

$categories = $pdo->query("
    SELECT id, name, track
    FROM categories
    ORDER BY
        CASE WHEN track = 'specialization' THEN 1 ELSE 2 END,
        name
")->fetchAll();

$addValues = [
    'category_id' => 0,
    'parent_id' => 0,
    'name' => '',
    'description' => '',
];

$openFolderId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid security token');
    }

    $action = $_POST['action'] ?? '';

    try {

        /* ---------- إضافة مجلد ---------- */

        if ($action === 'add') {

            $addValues['category_id'] = (int)($_POST['category_id'] ?? 0);
            $addValues['parent_id'] = (int)($_POST['parent_id'] ?? 0);
            $addValues['name'] = trim($_POST['name'] ?? '');
            $addValues['description'] = trim($_POST['description'] ?? '');

            if ($addValues['category_id'] <= 0 || $addValues['name'] === '') {
                throw new RuntimeException('اختر المادة واكتب اسم المجلد.');
            }

            $stmt = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
            $stmt->execute([$addValues['category_id']]);

            if (!$stmt->fetch()) {
                throw new RuntimeException('المادة المحددة غير موجودة.');
            }

            $parentId = $addValues['parent_id'] > 0 ? $addValues['parent_id'] : null;

            if ($parentId !== null) {
                $stmt = $pdo->prepare("
                    SELECT id FROM folders
                    WHERE id = ? AND category_id = ?
                ");
                $stmt->execute([$parentId, $addValues['category_id']]);

                if (!$stmt->fetch()) {
                    throw new RuntimeException('المجلد الرئيسي غير تابع للمادة المحددة.');
                }
            }

            $stmt = $pdo->prepare("
                SELECT id FROM folders
                WHERE category_id = ?
                AND (parent_id = ? OR (parent_id IS NULL AND ? IS NULL))
                AND name = ?
                LIMIT 1
            ");
            $stmt->execute([
                $addValues['category_id'],
                $parentId,
                $parentId,
                $addValues['name'],
            ]);

            if ($stmt->fetch()) {
                throw new RuntimeException('يوجد مجلد بنفس الاسم في نفس المكان.');
            }

            $stmt = $pdo->prepare("
                INSERT INTO folders (category_id, parent_id, name, description)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $addValues['category_id'],
                $parentId,
                $addValues['name'],
                $addValues['description'],
            ]);

            admin_flash_set('success', 'تم إنشاء المجلد بنجاح.');
            header('Location: folders.php#category-' . $addValues['category_id']);
            exit;
        }

        /* ---------- تعديل مجلد ---------- */

        if ($action === 'edit') {

            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');

            $openFolderId = $id;

            if ($id <= 0 || $name === '') {
                throw new RuntimeException('بيانات المجلد غير مكتملة.');
            }

            $stmt = $pdo->prepare("
                SELECT id, category_id, parent_id
                FROM folders
                WHERE id = ?
            ");
            $stmt->execute([$id]);
            $folder = $stmt->fetch();

            if (!$folder) {
                throw new RuntimeException('المجلد غير موجود.');
            }

            $parentId = $folder['parent_id'] !== null ? (int)$folder['parent_id'] : null;

            $stmt = $pdo->prepare("
                SELECT id FROM folders
                WHERE category_id = ?
                AND (parent_id = ? OR (parent_id IS NULL AND ? IS NULL))
                AND name = ?
                AND id <> ?
                LIMIT 1
            ");
            $stmt->execute([
                (int)$folder['category_id'],
                $parentId,
                $parentId,
                $name,
                $id,
            ]);

            if ($stmt->fetch()) {
                throw new RuntimeException('يوجد مجلد آخر بنفس الاسم في نفس المكان.');
            }

            $stmt = $pdo->prepare("
                UPDATE folders
                SET name = ?, description = ?
                WHERE id = ?
            ");
            $stmt->execute([$name, $description, $id]);

            admin_flash_set('success', 'تم تعديل المجلد بنجاح.');
            header('Location: folders.php#category-' . (int)$folder['category_id']);
            exit;
        }

        /* ---------- حذف مجلد ---------- */

        if ($action === 'delete') {

            $id = (int)($_POST['id'] ?? 0);

            $stmt = $pdo->prepare("
                SELECT id, category_id, name
                FROM folders
                WHERE id = ?
            ");
            $stmt->execute([$id]);
            $folder = $stmt->fetch();

            if (!$folder) {
                throw new RuntimeException('المجلد غير موجود.');
            }

            $stmt = $pdo->prepare("
                SELECT
                    (SELECT COUNT(*) FROM folders WHERE parent_id = ?) +
                    (SELECT COUNT(*) FROM posts WHERE folder_id = ?)
            ");
            $stmt->execute([$id, $id]);

            if ((int)$stmt->fetchColumn() > 0) {
                throw new RuntimeException('لا يمكن حذف مجلد يحتوي على مجلدات فرعية أو محتوى تعليمي.');
            }

            $stmt = $pdo->prepare("DELETE FROM folders WHERE id = ?");
            $stmt->execute([$id]);

            admin_flash_set('success', 'تم حذف المجلد بنجاح.');
            header('Location: folders.php#category-' . (int)$folder['category_id']);
            exit;
        }

    } catch (PDOException $e) {

        error_log($e->getMessage());
        admin_flash_set('error', 'حدث خطأ أثناء التعامل مع قاعدة البيانات.');

    } catch (Throwable $e) {

        admin_flash_set('error', $e->getMessage());
    }
}

/* ---------- جلب شجرة المجلدات ---------- */

$folders = $pdo->query("
    SELECT
        f.*,
        (SELECT COUNT(*) FROM folders sf WHERE sf.parent_id = f.id) AS folders_count,
        (SELECT COUNT(*) FROM posts p WHERE p.folder_id = f.id) AS posts_count
    FROM folders f
    ORDER BY f.category_id, f.parent_id, f.sort_order, f.id
")->fetchAll();

$folderTree = [];

foreach ($folders as $folder) {
    $parent = $folder['parent_id'] !== null ? (int)$folder['parent_id'] : 0;
    $folderTree[(int)$folder['category_id']][$parent][] = $folder;
}

/**
 * طباعة صفوف المجلدات بشكل شجرة.
 */
function renderFolderTree(array $tree, int $categoryId, int $parentId = 0, int $depth = 0, int $openFolderId = 0): void
{
    if (empty($tree[$categoryId][$parentId])) {
        return;
    }

    foreach ($tree[$categoryId][$parentId] as $folder) {

        $id = (int)$folder['id'];
        $children = (int)$folder['folders_count'];
        $posts = (int)$folder['posts_count'];
        $canDelete = $children === 0 && $posts === 0;

        ?>
        <details class="folder-item" style="--depth: <?= $depth ?>"
                 <?= $openFolderId === $id ? 'open' : '' ?>>

            <summary class="folder-item__summary">
                <span class="folder-item__icon"><?= admin_icon('folder', 20) ?></span>

                <span class="folder-item__text">
                    <strong><?= h($folder['name']) ?></strong>

                    <?php if (!empty($folder['description'])): ?>
                        <span class="folder-item__desc"><?= h(zad_truncate($folder['description'], 100)) ?></span>
                    <?php endif; ?>

                    <span class="folder-item__meta">
                        <?= h(zad_items_label($posts)) ?>
                        <span aria-hidden="true">·</span>
                        <?= h(zad_plural($children, 'مجلد فرعي واحد', 'مجلدان فرعيان', 'مجلدات فرعية', 'مجلد فرعي')) ?>
                    </span>
                </span>

                <span class="folder-item__chevron"><?= admin_icon('chevron-down', 18) ?></span>
            </summary>

            <div class="folder-item__panel">

                <form method="POST" class="admin-form admin-form--compact">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" value="<?= $id ?>">

                    <div class="form-grid">
                        <div class="field">
                            <label for="folder-name-<?= $id ?>">اسم المجلد</label>
                            <input type="text" id="folder-name-<?= $id ?>" name="name"
                                   maxlength="150" required value="<?= h($folder['name']) ?>">
                        </div>

                        <div class="field">
                            <label for="folder-desc-<?= $id ?>">الوصف</label>
                            <input type="text" id="folder-desc-<?= $id ?>" name="description"
                                   maxlength="255" value="<?= h($folder['description']) ?>"
                                   placeholder="وصف مختصر للمجلد">
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn--primary btn--sm">
                            <?= admin_icon('save', 16) ?>
                            <span>حفظ التعديلات</span>
                        </button>
                        <a class="btn btn--ghost btn--sm" href="folders.php">إلغاء</a>
                    </div>
                </form>

                <div class="folder-item__danger">
                    <?php if ($canDelete): ?>
                        <form method="POST"
                              data-confirm="سيتم حذف مجلد «<?= h($folder['name']) ?>» نهائيًا. هل أنت متأكد؟">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <button type="submit" class="btn btn--danger-ghost btn--sm">
                                <?= admin_icon('trash', 16) ?>
                                <span>حذف المجلد</span>
                            </button>
                        </form>
                    <?php else: ?>
                        <p class="admin-hint-inline">
                            <?= admin_icon('lock', 15) ?>
                            لا يمكن الحذف قبل نقل أو حذف المحتوى والمجلدات الفرعية.
                        </p>
                    <?php endif; ?>
                </div>

            </div>
        </details>
        <?php

        renderFolderTree($tree, $categoryId, $id, $depth + 1, $openFolderId);
    }
}

ob_start();
?>
<a class="btn btn--primary" href="#add-folder">
    <?= admin_icon('plus', 18) ?>
    <span>إضافة مجلد</span>
</a>
<?php
$pageActions = ob_get_clean();

$pageTitle = 'إدارة المجلدات';
$pageSubtitle = 'نظّم الدروس والملفات داخل كل مادة بشكل هرمي وواضح.';
$activeNav = 'folders';

require __DIR__ . '/includes/header.php';
?>

<section class="admin-card" id="add-folder">
    <div class="admin-card__head">
        <div>
            <h2>إنشاء مجلد جديد</h2>
            <p>اختر المادة، ثم حدّد المجلد الرئيسي إن كان هذا مجلدًا فرعيًا.</p>
        </div>
        <span class="admin-badge admin-badge--soft"><?= admin_icon('folder', 15) ?> مجلد جديد</span>
    </div>

    <div class="admin-card__body">
        <?php if (empty($categories)): ?>
            <div class="admin-empty admin-empty--sm">
                <span class="admin-empty__icon"><?= admin_icon('book', 24) ?></span>
                <p>أضف مادة دراسية أولًا حتى تستطيع إنشاء مجلدات بداخلها.</p>
                <a class="btn btn--primary btn--sm" href="categories.php">إضافة مادة</a>
            </div>
        <?php else: ?>
            <form method="POST" class="admin-form">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add">

                <div class="form-grid">
                    <div class="field">
                        <label for="categorySelect">المادة الدراسية <span class="req" aria-hidden="true">*</span></label>
                        <select name="category_id" id="categorySelect" required>
                            <option value="">اختر المادة</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int)$category['id'] ?>"
                                    <?= $addValues['category_id'] === (int)$category['id'] ? 'selected' : '' ?>>
                                    <?= h($category['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="parentSelect">المجلد الرئيسي</label>
                        <select name="parent_id" id="parentSelect">
                            <option value="">مجلد رئيسي جديد</option>
                            <?php foreach ($folders as $folder): ?>
                                <option value="<?= (int)$folder['id'] ?>"
                                        data-category="<?= (int)$folder['category_id'] ?>"
                                    <?= $addValues['parent_id'] === (int)$folder['id'] ? 'selected' : '' ?>>
                                    <?= h($folder['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="field__hint">اتركه فارغًا لإنشاء مجلد رئيسي داخل المادة.</p>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label for="folder-name">اسم المجلد <span class="req" aria-hidden="true">*</span></label>
                        <input type="text" id="folder-name" name="name" maxlength="150" required
                               value="<?= h($addValues['name']) ?>" placeholder="مثال: الفصل الأول">
                    </div>

                    <div class="field">
                        <label for="folder-description">وصف المجلد</label>
                        <input type="text" id="folder-description" name="description" maxlength="255"
                               value="<?= h($addValues['description']) ?>" placeholder="وصف اختياري">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--primary">
                        <?= admin_icon('plus', 18) ?>
                        <span>إنشاء المجلد</span>
                    </button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php foreach ($categories as $category): ?>
    <?php $categoryId = (int)$category['id']; ?>
    <section class="admin-section" id="category-<?= $categoryId ?>">
        <div class="admin-section__head">
            <div>
                <h2><?= h($category['name']) ?></h2>
                <p>
                    <?= count($folderTree[$categoryId][0] ?? []) > 0
                        ? 'مجلدات هذه المادة مرتبة حسب التسلسل.'
                        : 'لا توجد مجلدات داخل هذه المادة بعد.' ?>
                </p>
            </div>

            <div class="admin-section__tools">
                <span class="admin-count">
                    <?= h(zad_plural(count($folderTree[$categoryId][0] ?? []), 'مجلد رئيسي واحد', 'مجلدان رئيسيان', 'مجلدات رئيسية', 'مجلد رئيسي')) ?>
                </span>
                <button type="button" class="btn btn--secondary btn--sm"
                        data-add-folder-category="<?= $categoryId ?>">
                    <?= admin_icon('plus', 15) ?>
                    <span>مجلد هنا</span>
                </button>
            </div>
        </div>

        <?php if (empty($folderTree[$categoryId][0])): ?>
            <div class="admin-empty admin-empty--sm">
                <span class="admin-empty__icon"><?= admin_icon('folder', 24) ?></span>
                <p>لا توجد مجلدات داخل هذه المادة حتى الآن.</p>
                <button type="button" class="btn btn--secondary btn--sm"
                        data-add-folder-category="<?= $categoryId ?>">إضافة أول مجلد</button>
            </div>
        <?php else: ?>
            <div class="folder-tree">
                <?php renderFolderTree($folderTree, $categoryId, 0, 0, $openFolderId); ?>
            </div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
