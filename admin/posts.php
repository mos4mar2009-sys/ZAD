<?php

/**
 * ZAD — قائمة المحتوى التعليمي مع البحث والتصفية والصفحات.
 */

require_once __DIR__ . '/includes/bootstrap.php';

$types = zad_content_types();

/* ---------- معالجة الإجراءات ---------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        exit('Invalid security token');
    }

    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    $returnTo = (string)($_POST['return_to'] ?? 'posts.php');

    if (!preg_match('/^posts\.php(\?[^\s]*)?$/', $returnTo)) {
        $returnTo = 'posts.php';
    }

    try {

        /* ---------- حذف محتوى ---------- */

        if ($action === 'delete') {

            $stmt = $pdo->prepare("SELECT id, title, file_path FROM posts WHERE id = ?");
            $stmt->execute([$id]);
            $post = $stmt->fetch();

            if (!$post) {
                throw new RuntimeException('المحتوى غير موجود.');
            }

            $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
            $stmt->execute([$id]);

            zad_delete_upload($post['file_path'] ?? null, $uploadDir);

            admin_flash_set('success', 'تم حذف المحتوى بنجاح.');
            header('Location: ' . $returnTo);
            exit;
        }

        /* ---------- نشر / إخفاء ---------- */

        if ($action === 'toggle') {

            $stmt = $pdo->prepare("SELECT id, is_published FROM posts WHERE id = ?");
            $stmt->execute([$id]);
            $post = $stmt->fetch();

            if (!$post) {
                throw new RuntimeException('المحتوى غير موجود.');
            }

            $newState = (int)$post['is_published'] === 1 ? 0 : 1;

            $stmt = $pdo->prepare("UPDATE posts SET is_published = ? WHERE id = ?");
            $stmt->execute([$newState, $id]);

            admin_flash_set(
                'success',
                $newState === 1 ? 'تم نشر المحتوى للطلاب.' : 'تم إخفاء المحتوى عن الطلاب.'
            );

            header('Location: ' . $returnTo);
            exit;
        }

    } catch (Throwable $e) {

        if ($e instanceof PDOException) {
            error_log($e->getMessage());
            admin_flash_set('error', 'حدث خطأ أثناء تنفيذ العملية.');
        } else {
            admin_flash_set('error', $e->getMessage());
        }

        header('Location: ' . $returnTo);
        exit;
    }
}

/* ---------- الفلاتر ---------- */

$q = trim($_GET['q'] ?? '');
$typeFilter = $_GET['type'] ?? '';
$categoryFilter = (int)($_GET['category'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 8;

if (!array_key_exists($typeFilter, $types)) {
    $typeFilter = '';
}

$where = [];
$params = [];

if ($q !== '') {
    $escaped = addcslashes($q, '\\%_');
    $keyword = '%' . $escaped . '%';
    $where[] = '(p.title LIKE ? OR p.description LIKE ? OR p.content_body LIKE ?)';
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if ($typeFilter !== '') {
    $where[] = 'p.content_type = ?';
    $params[] = $typeFilter;
}

if ($categoryFilter > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryFilter;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare("SELECT COUNT(*) FROM posts p $whereSql");
$stmt->execute($params);
$totalPosts = (int)$stmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalPosts / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("
    SELECT
        p.*,
        c.name AS category_name,
        f.name AS folder_name
    FROM posts p
    INNER JOIN categories c ON p.category_id = c.id
    LEFT JOIN folders f ON p.folder_id = f.id
    $whereSql
    ORDER BY p.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$posts = $stmt->fetchAll();

$categories = $pdo->query("
    SELECT id, name
    FROM categories
    ORDER BY
        CASE WHEN track = 'specialization' THEN 1 ELSE 2 END,
        name
")->fetchAll();

$returnTo = 'posts.php';

if (($_SERVER['QUERY_STRING'] ?? '') !== '') {
    $returnTo .= '?' . $_SERVER['QUERY_STRING'];
}

$hasFilters = $q !== '' || $typeFilter !== '' || $categoryFilter > 0;

ob_start();
?>
<a class="btn btn--primary" href="post-form.php">
    <?= admin_icon('plus', 18) ?>
    <span>إضافة محتوى</span>
</a>
<?php
$pageActions = ob_get_clean();

$pageTitle = 'المحتوى التعليمي';
$pageSubtitle = 'ابحث في المحتوى، راجعه، وعدّل أو اخفِ ما تحتاجه.';
$activeNav = 'posts';

require __DIR__ . '/includes/header.php';
?>

<section class="admin-card">
    <div class="admin-card__head">
        <div>
            <h2>كل المحتوى</h2>
            <p>إجمالي <?= (int)$totalPosts ?> محتوى<?= $hasFilters ? ' مطابق للفلاتر' : '' ?>.</p>
        </div>

        <?php if ($hasFilters): ?>
            <a class="admin-link" href="posts.php">مسح الفلاتر</a>
        <?php endif; ?>
    </div>

    <div class="admin-card__body">
        <form method="GET" action="posts.php" class="admin-filter" role="search">
            <div class="admin-filter__search">
                <span class="admin-filter__icon" aria-hidden="true"><?= admin_icon('search', 18) ?></span>
                <label class="visually-hidden" for="post-q">البحث في المحتوى</label>
                <input type="search" id="post-q" name="q" value="<?= h($q) ?>"
                       placeholder="ابحث بعنوان المحتوى أو الوصف...">
            </div>

            <div class="field field--inline">
                <label class="visually-hidden" for="post-type">نوع المحتوى</label>
                <select id="post-type" name="type" data-auto-submit>
                    <option value="">كل الأنواع</option>
                    <?php foreach ($types as $key => $type): ?>
                        <option value="<?= h($key) ?>" <?= $typeFilter === $key ? 'selected' : '' ?>>
                            <?= h($type['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field field--inline">
                <label class="visually-hidden" for="post-category">المادة الدراسية</label>
                <select id="post-category" name="category" data-auto-submit>
                    <option value="">كل المواد</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int)$category['id'] ?>"
                            <?= $categoryFilter === (int)$category['id'] ? 'selected' : '' ?>>
                            <?= h($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn--secondary">
                <?= admin_icon('filter', 17) ?>
                <span>تصفية</span>
            </button>
        </form>

        <?php if ($hasFilters): ?>
            <div class="admin-active-filters" aria-label="الفلاتر النشطة">
                <?php if ($q !== ''): ?>
                    <span class="filter-chip">
                        <?= admin_icon('search', 14) ?>
                        «<?= h($q) ?>»
                        <a href="posts.php?<?= h(zad_query_string(['q' => null, 'page' => null])) ?>"
                           aria-label="إزالة فلتر البحث"><?= admin_icon('close', 13) ?></a>
                    </span>
                <?php endif; ?>

                <?php if ($typeFilter !== ''): ?>
                    <span class="filter-chip">
                        <?= h($types[$typeFilter]['label']) ?>
                        <a href="posts.php?<?= h(zad_query_string(['type' => null, 'page' => null])) ?>"
                           aria-label="إزالة فلتر النوع"><?= admin_icon('close', 13) ?></a>
                    </span>
                <?php endif; ?>

                <?php if ($categoryFilter > 0): ?>
                    <?php
                    $activeCategoryName = '';
                    foreach ($categories as $category) {
                        if ((int)$category['id'] === $categoryFilter) {
                            $activeCategoryName = $category['name'];
                            break;
                        }
                    }
                    ?>
                    <span class="filter-chip">
                        <?= h($activeCategoryName) ?>
                        <a href="posts.php?<?= h(zad_query_string(['category' => null, 'page' => null])) ?>"
                           aria-label="إزالة فلتر المادة"><?= admin_icon('close', 13) ?></a>
                    </span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if (empty($posts)): ?>

    <section class="admin-card">
        <div class="admin-empty">
            <span class="admin-empty__icon"><?= admin_icon('inbox', 28) ?></span>
            <?php if ($hasFilters): ?>
                <h3>لا توجد نتائج مطابقة</h3>
                <p>جرّب كلمة بحث أقصر أو غيّر نوع المحتوى أو المادة.</p>
                <a class="btn btn--secondary" href="posts.php">مسح الفلاتر</a>
            <?php else: ?>
                <h3>لا يوجد محتوى تعليمي بعد</h3>
                <p>ابدأ بإضافة كتاب أو ملخص أو امتحان لأول مادة.</p>
                <a class="btn btn--primary" href="post-form.php">إضافة أول محتوى</a>
            <?php endif; ?>
        </div>
    </section>

<?php else: ?>

    <div class="content-list">
        <?php foreach ($posts as $post): ?>
            <?php
            $postId = (int)$post['id'];
            $type = zad_type($post['content_type']);
            $isPublished = (int)$post['is_published'] === 1;
            ?>
            <article class="content-row">

                <span class="content-row__icon content-row__icon--<?= h($post['content_type']) ?>">
                    <?= admin_icon($post['content_type'] === 'book' ? 'book' : ($post['content_type'] === 'folder' ? 'folder' : 'file-text'), 22) ?>
                </span>

                <div class="content-row__body">
                    <div class="content-row__top">
                        <h3 class="content-row__title">
                            <a href="post-form.php?id=<?= $postId ?>"><?= h($post['title']) ?></a>
                        </h3>

                        <div class="content-row__badges">
                            <span class="type-chip type-chip--<?= h($post['content_type']) ?>">
                                <?= h($type['label']) ?>
                            </span>
                            <span class="admin-badge <?= $isPublished ? 'admin-badge--success' : 'admin-badge--muted' ?>">
                                <?= $isPublished ? 'منشور' : 'مخفي' ?>
                            </span>
                        </div>
                    </div>

                    <?php if (!empty($post['description'])): ?>
                        <p class="content-row__desc"><?= h(zad_truncate($post['description'], 160)) ?></p>
                    <?php endif; ?>

                    <div class="content-row__meta">
                        <span><?= admin_icon('book', 14) ?> <?= h($post['category_name']) ?></span>

                        <?php if (!empty($post['folder_name'])): ?>
                            <span><?= admin_icon('folder', 14) ?> <?= h($post['folder_name']) ?></span>
                        <?php endif; ?>

                        <span><?= admin_icon('calendar', 14) ?> <?= h(zad_format_date($post['created_at'])) ?></span>

                        <?php if (!empty($post['file_path'])): ?>
                            <span><?= admin_icon('file-text', 14) ?> PDF · <?= h(zad_format_bytes((int)$post['file_size'])) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="content-row__actions">
                    <a class="icon-btn" href="../details.php?id=<?= $postId ?>"
                       target="_blank" rel="noopener"
                       aria-label="معاينة <?= h($post['title']) ?>" title="معاينة">
                        <?= admin_icon('eye', 18) ?>
                    </a>

                    <a class="icon-btn" href="post-form.php?id=<?= $postId ?>"
                       aria-label="تعديل <?= h($post['title']) ?>" title="تعديل">
                        <?= admin_icon('edit', 18) ?>
                    </a>

                    <form method="POST" class="inline-form">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= $postId ?>">
                        <input type="hidden" name="return_to" value="<?= h($returnTo) ?>">
                        <button type="submit" class="icon-btn"
                                aria-label="<?= $isPublished ? 'إخفاء' : 'نشر' ?> <?= h($post['title']) ?>"
                                title="<?= $isPublished ? 'إخفاء عن الطلاب' : 'نشر للطلاب' ?>">
                            <?= admin_icon($isPublished ? 'eye-off' : 'eye', 18) ?>
                        </button>
                    </form>

                    <form method="POST" class="inline-form"
                          data-confirm="سيتم حذف «<?= h($post['title']) ?>» وملفه نهائيًا. هل أنت متأكد؟">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $postId ?>">
                        <input type="hidden" name="return_to" value="<?= h($returnTo) ?>">
                        <button type="submit" class="icon-btn icon-btn--danger"
                                aria-label="حذف <?= h($post['title']) ?>" title="حذف">
                            <?= admin_icon('trash', 18) ?>
                        </button>
                    </form>
                </div>

            </article>
        <?php endforeach; ?>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="admin-pagination" aria-label="صفحات المحتوى">
            <?php if ($page > 1): ?>
                <a class="page-btn" href="posts.php?<?= h(zad_query_string(['page' => $page - 1])) ?>">
                    <?= admin_icon('chevron-right', 16) ?>
                    <span>السابق</span>
                </a>
            <?php endif; ?>

            <?php
            $start = max(1, $page - 2);
            $end = min($totalPages, $page + 2);
            ?>

            <?php if ($start > 1): ?>
                <a class="page-btn" href="posts.php?<?= h(zad_query_string(['page' => 1])) ?>">1</a>
                <?php if ($start > 2): ?><span class="page-ellipsis" aria-hidden="true">…</span><?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $start; $i <= $end; $i++): ?>
                <a class="page-btn<?= $i === $page ? ' is-active' : '' ?>"
                   href="posts.php?<?= h(zad_query_string(['page' => $i])) ?>"
                   <?= $i === $page ? 'aria-current="page"' : '' ?>>
                    <?= $i ?>
                </a>
            <?php endfor; ?>

            <?php if ($end < $totalPages): ?>
                <?php if ($end < $totalPages - 1): ?><span class="page-ellipsis" aria-hidden="true">…</span><?php endif; ?>
                <a class="page-btn" href="posts.php?<?= h(zad_query_string(['page' => $totalPages])) ?>">
                    <?= $totalPages ?>
                </a>
            <?php endif; ?>

            <?php if ($page < $totalPages): ?>
                <a class="page-btn" href="posts.php?<?= h(zad_query_string(['page' => $page + 1])) ?>">
                    <span>التالي</span>
                    <?= admin_icon('chevron-left', 16) ?>
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
