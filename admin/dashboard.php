<?php

/**
 * ZAD — لوحة التحكم الرئيسية.
 */

require_once __DIR__ . '/includes/bootstrap.php';

/* ---------- الإحصائيات ---------- */

$totalCategories = (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$totalFolders = (int)$pdo->query("SELECT COUNT(*) FROM folders")->fetchColumn();
$totalPosts = (int)$pdo->query("SELECT COUNT(*) FROM posts")->fetchColumn();
$publishedPosts = (int)$pdo->query("SELECT COUNT(*) FROM posts WHERE is_published = 1")->fetchColumn();
$totalVisitors = (int)$pdo->query("SELECT COUNT(*) FROM visitors")->fetchColumn();

$visitorsThisMonth = (int)$pdo->query("
    SELECT COUNT(*)
    FROM visitor_daily
    WHERE visit_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
")->fetchColumn();

$postsThisWeek = (int)$pdo->query("
    SELECT COUNT(*)
    FROM posts
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
")->fetchColumn();

$emptyCategories = (int)$pdo->query("
    SELECT COUNT(*)
    FROM categories c
    WHERE NOT EXISTS (
        SELECT 1 FROM posts p WHERE p.category_id = c.id
    )
")->fetchColumn();

/* ---------- توزيع المحتوى ---------- */

$typeCounts = array_fill_keys(array_keys(zad_content_types()), 0);

$typeRows = $pdo->query("
    SELECT content_type, COUNT(*) AS total
    FROM posts
    GROUP BY content_type
")->fetchAll();

foreach ($typeRows as $row) {
    if (array_key_exists($row['content_type'], $typeCounts)) {
        $typeCounts[$row['content_type']] = (int)$row['total'];
    }
}

/* ---------- أحدث المحتويات ---------- */

$latestPosts = $pdo->query("
    SELECT
        p.id,
        p.title,
        p.content_type,
        p.created_at,
        p.file_path,
        c.name AS category_name,
        f.name AS folder_name
    FROM posts p
    INNER JOIN categories c ON p.category_id = c.id
    LEFT JOIN folders f ON p.folder_id = f.id
    ORDER BY p.created_at DESC
    LIMIT 6
")->fetchAll();

/* ---------- زيارات آخر 7 أيام ---------- */

$visitorRows = $pdo->query("
    SELECT visit_date, COUNT(*) AS total
    FROM visitor_daily
    WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY visit_date
")->fetchAll(PDO::FETCH_KEY_PAIR);

$chartDays = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));

    $chartDays[] = [
        'date' => $date,
        'label' => zad_weekday_ar($date),
        'short' => date('d/m', strtotime($date)),
        'count' => (int)($visitorRows[$date] ?? 0),
    ];
}

$maxVisits = max(1, max(array_column($chartDays, 'count')));
$weekVisits = array_sum(array_column($chartDays, 'count'));

/* ---------- أزرار الصفحة ---------- */

ob_start();
?>
<a class="btn btn--primary" href="post-form.php">
    <?= admin_icon('plus', 18) ?>
    <span>إضافة محتوى</span>
</a>
<?php
$pageActions = ob_get_clean();

$pageTitle = 'لوحة التحكم';
$pageSubtitle = 'نظرة سريعة على محتوى المنصة وزيارات الطلاب.';
$activeNav = 'dashboard';

require __DIR__ . '/includes/header.php';
?>

<section class="admin-hero">
    <div class="admin-hero__content">
        <span class="admin-eyebrow">
            <?= admin_icon('sparkles', 16) ?>
            <span>نظرة سريعة</span>
        </span>

        <h2>أهلًا <?= h($adminUsername) ?>، عندك <?= (int)$totalPosts ?> محتوى على المنصة</h2>

        <p>
            من هنا تدير المواد والمجلدات والملفات. ابدأ بإضافة محتوى جديد
            أو راجع آخر ما تم نشره.
        </p>

        <div class="admin-hero__actions">
            <a class="btn btn--primary" href="post-form.php">
                <?= admin_icon('plus', 18) ?>
                <span>إضافة محتوى</span>
            </a>
            <a class="btn btn--light" href="categories.php">
                <?= admin_icon('book', 18) ?>
                <span>إدارة المواد</span>
            </a>
        </div>
    </div>

    <div class="admin-hero__stats" aria-label="ملخص سريع">
        <div class="admin-hero__stat">
            <span><?= (int)$publishedPosts ?></span>
            <small>محتوى منشور</small>
        </div>
        <div class="admin-hero__stat">
            <span><?= (int)$postsThisWeek ?></span>
            <small>أُضيف هذا الأسبوع</small>
        </div>
        <div class="admin-hero__stat">
            <span><?= (int)$weekVisits ?></span>
            <small>زيارة آخر 7 أيام</small>
        </div>
    </div>
</section>

<?php if ($emptyCategories > 0): ?>
    <div class="admin-callout">
        <span class="admin-callout__icon"><?= admin_icon('info', 20) ?></span>
        <div>
            <strong>لديك <?= (int)$emptyCategories ?> <?= $emptyCategories === 1 ? 'مادة' : 'مواد' ?> بدون محتوى</strong>
            <p>أضف كتبًا أو ملخصات أو امتحانات لهذه المواد حتى يجدها الطلاب.</p>
        </div>
        <a class="btn btn--secondary btn--sm" href="categories.php">مراجعة المواد</a>
    </div>
<?php endif; ?>

<section class="admin-stats" aria-label="إحصائيات المنصة">

    <a class="stat-card" href="categories.php">
        <span class="stat-card__icon stat-card__icon--blue"><?= admin_icon('book', 22) ?></span>
        <span class="stat-card__body">
            <span class="stat-card__label">المواد الدراسية</span>
            <span class="stat-card__value"><?= (int)$totalCategories ?></span>
            <span class="stat-card__meta"><?= $emptyCategories > 0 ? (int)$emptyCategories . ' بدون محتوى' : 'كل المواد بها محتوى' ?></span>
        </span>
        <span class="stat-card__arrow"><?= admin_icon('chevron-left', 18) ?></span>
    </a>

    <a class="stat-card" href="folders.php">
        <span class="stat-card__icon stat-card__icon--teal"><?= admin_icon('folder', 22) ?></span>
        <span class="stat-card__body">
            <span class="stat-card__label">المجلدات</span>
            <span class="stat-card__value"><?= (int)$totalFolders ?></span>
            <span class="stat-card__meta">منظمة داخل المواد</span>
        </span>
        <span class="stat-card__arrow"><?= admin_icon('chevron-left', 18) ?></span>
    </a>

    <a class="stat-card" href="posts.php">
        <span class="stat-card__icon stat-card__icon--amber"><?= admin_icon('file-text', 22) ?></span>
        <span class="stat-card__body">
            <span class="stat-card__label">المحتوى التعليمي</span>
            <span class="stat-card__value"><?= (int)$totalPosts ?></span>
            <span class="stat-card__meta"><?= (int)$publishedPosts ?> منشور للطلاب</span>
        </span>
        <span class="stat-card__arrow"><?= admin_icon('chevron-left', 18) ?></span>
    </a>

    <a class="stat-card" href="dashboard.php">
        <span class="stat-card__icon stat-card__icon--green"><?= admin_icon('users', 22) ?></span>
        <span class="stat-card__body">
            <span class="stat-card__label">الزوار</span>
            <span class="stat-card__value"><?= (int)$totalVisitors ?></span>
            <span class="stat-card__meta"><?= (int)$visitorsThisMonth ?> زيارة هذا الشهر</span>
        </span>
        <span class="stat-card__arrow"><?= admin_icon('chevron-left', 18) ?></span>
    </a>

</section>

<div class="admin-grid admin-grid--2">

    <section class="admin-card">
        <div class="admin-card__head">
            <div>
                <h2>توزيع المحتوى</h2>
                <p>حسب نوع الملف التعليمي</p>
            </div>
            <a class="admin-link" href="posts.php">عرض الكل</a>
        </div>

        <div class="admin-card__body">
            <?php if ($totalPosts === 0): ?>
                <div class="admin-empty admin-empty--sm">
                    <span class="admin-empty__icon"><?= admin_icon('inbox', 24) ?></span>
                    <p>لا يوجد محتوى بعد. أضف أول كتاب أو ملخص.</p>
                    <a class="btn btn--primary btn--sm" href="post-form.php">إضافة محتوى</a>
                </div>
            <?php else: ?>
                <div class="type-bars">
                    <?php foreach (zad_content_types() as $key => $type): ?>
                        <?php
                        $count = (int)$typeCounts[$key];
                        $percent = $totalPosts > 0 ? (int)round(($count / $totalPosts) * 100) : 0;
                        ?>
                        <div class="type-bar">
                            <div class="type-bar__head">
                                <span class="type-dot type-dot--<?= h($key) ?>"></span>
                                <span><?= h($type['plural']) ?></span>
                                <strong><?= $count ?></strong>
                            </div>
                            <div class="type-bar__track"
                                 role="progressbar"
                                 aria-valuenow="<?= $percent ?>"
                                 aria-valuemin="0"
                                 aria-valuemax="100"
                                 aria-label="<?= h($type['plural']) ?>: <?= $percent ?>%">
                                <span class="type-bar__fill type-bar__fill--<?= h($key) ?>"
                                      style="width: <?= $percent ?>%"></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="admin-card">
        <div class="admin-card__head">
            <div>
                <h2>زيارات آخر 7 أيام</h2>
                <p>إجمالي <?= (int)$weekVisits ?> زيارة</p>
            </div>
            <span class="admin-badge admin-badge--soft"><?= admin_icon('chart', 15) ?> يوميًا</span>
        </div>

        <div class="admin-card__body">
            <div class="visitor-chart"
                 role="img"
                 aria-label="عدد الزيارات اليومية خلال آخر 7 أيام: <?= h(implode('، ', array_map(static fn($d) => $d['label'] . ' ' . $d['count'], $chartDays))) ?>">
                <?php foreach ($chartDays as $day): ?>
                    <?php $barHeight = 6 + (int)round(($day['count'] / $maxVisits) * 110); ?>
                    <div class="visitor-chart__col">
                        <span class="visitor-chart__value"><?= (int)$day['count'] ?></span>
                        <span class="visitor-chart__bar"
                              style="height: <?= $barHeight ?>px"
                              title="<?= h($day['label'] . ' ' . $day['short'] . ': ' . $day['count'] . ' زيارة') ?>"></span>
                        <span class="visitor-chart__label"><?= h($day['label']) ?></span>
                        <span class="visitor-chart__date"><?= h($day['short']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

</div>

<section class="admin-card">
    <div class="admin-card__head">
        <div>
            <h2>أحدث المحتويات</h2>
            <p>آخر ما تمت إضافته إلى المنصة</p>
        </div>
        <a class="admin-link" href="posts.php">كل المحتوى</a>
    </div>

    <?php if (empty($latestPosts)): ?>
        <div class="admin-empty">
            <span class="admin-empty__icon"><?= admin_icon('file-text', 26) ?></span>
            <h3>لا يوجد محتوى مضاف حتى الآن</h3>
            <p>ابدأ بإضافة كتاب أو ملخص أو امتحان لأول مادة.</p>
            <a class="btn btn--primary" href="post-form.php">إضافة أول محتوى</a>
        </div>
    <?php else: ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">العنوان</th>
                        <th scope="col">المادة</th>
                        <th scope="col">النوع</th>
                        <th scope="col">تاريخ الإضافة</th>
                        <th scope="col" class="admin-table__actions-head">إجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($latestPosts as $post): ?>
                        <?php $type = zad_type($post['content_type']); ?>
                        <tr>
                            <td>
                                <a class="admin-table__title" href="post-form.php?id=<?= (int)$post['id'] ?>">
                                    <?= h($post['title']) ?>
                                </a>
                                <?php if (!empty($post['folder_name'])): ?>
                                    <small class="admin-table__sub"><?= h($post['folder_name']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= h($post['category_name']) ?></td>
                            <td>
                                <span class="type-chip type-chip--<?= h($post['content_type']) ?>">
                                    <?= h($type['label']) ?>
                                </span>
                            </td>
                            <td>
                                <time datetime="<?= h($post['created_at']) ?>">
                                    <?= h(zad_format_date($post['created_at'])) ?>
                                </time>
                            </td>
                            <td class="admin-table__actions">
                                <a class="icon-btn" href="../details.php?id=<?= (int)$post['id'] ?>"
                                   target="_blank" rel="noopener" aria-label="معاينة <?= h($post['title']) ?>"
                                   title="معاينة">
                                    <?= admin_icon('eye', 18) ?>
                                </a>
                                <a class="icon-btn" href="post-form.php?id=<?= (int)$post['id'] ?>"
                                   aria-label="تعديل <?= h($post['title']) ?>" title="تعديل">
                                    <?= admin_icon('edit', 18) ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
