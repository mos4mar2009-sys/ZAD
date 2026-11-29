<?php

require_once 'includes/database.php';
require_once 'includes/functions.php';

$categoryId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$folderId = filter_input(INPUT_GET, 'folder', FILTER_VALIDATE_INT);

if (!$categoryId || ($folderId !== null && $folderId === false)) {
    http_response_code(404);
    exit('الصفحة غير موجودة.');
}


/* المادة */

$stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->execute([$categoryId]);
$subject = $stmt->fetch();

if (!$subject) {
    http_response_code(404);
    exit('المادة غير موجودة.');
}


/* المجلد الحالي ومساره من المادة حتى المجلد */

$currentFolder = null;
$trail = [];

if ($folderId) {

    $stmt = $pdo->prepare("
        SELECT *
        FROM folders
        WHERE id = ?
        AND category_id = ?
    ");

    $stmt->execute([$folderId, $categoryId]);
    $currentFolder = $stmt->fetch();

    if (!$currentFolder) {
        http_response_code(404);
        exit('المجلد غير موجود.');
    }

    $cursor = $currentFolder;
    $guard = 0;

    while ($cursor && $guard++ < 12) {

        array_unshift($trail, $cursor);

        if (empty($cursor['parent_id'])) {
            break;
        }

        $stmt = $pdo->prepare("
            SELECT *
            FROM folders
            WHERE id = ?
            AND category_id = ?
        ");

        $stmt->execute([$cursor['parent_id'], $categoryId]);
        $cursor = $stmt->fetch();
    }
}

$parentId = $folderId ?: null;


/* المجلدات الفرعية مع عدد محتوياتها */

$folderCondition = $parentId === null
    ? 'f.parent_id IS NULL'
    : 'f.parent_id = ?';

$params = [$categoryId];

if ($parentId !== null) {
    $params[] = $parentId;
}

$stmt = $pdo->prepare("
    SELECT
        f.*,
        (SELECT COUNT(*) FROM folders sf
         WHERE sf.parent_id = f.id) AS folders_count,
        (SELECT COUNT(*) FROM posts sp
         WHERE sp.folder_id = f.id
         AND sp.is_published = 1) AS posts_count

    FROM folders f

    WHERE f.category_id = ?
    AND $folderCondition

    ORDER BY f.sort_order, f.id
");

$stmt->execute($params);
$folders = $stmt->fetchAll();


/* المحتوى */

if ($parentId === null) {

    $stmt = $pdo->prepare("
        SELECT *
        FROM posts
        WHERE category_id = ?
        AND folder_id IS NULL
        AND is_published = 1
        ORDER BY created_at DESC
    ");

    $stmt->execute([$categoryId]);

} else {

    $stmt = $pdo->prepare("
        SELECT *
        FROM posts
        WHERE category_id = ?
        AND folder_id = ?
        AND is_published = 1
        ORDER BY created_at DESC
    ");

    $stmt->execute([$categoryId, $parentId]);
}

$posts = $stmt->fetchAll();


/* عدد كل نوع لتجهيز أزرار التصفية */

$typeCounts = [];

foreach ($posts as $post) {
    $t = $post['content_type'] ?? '';
    $typeCounts[$t] = ($typeCounts[$t] ?? 0) + 1;
}

$tracks = zad_tracks();
$trackKey = isset($tracks[$subject['track']]) ? $subject['track'] : 'cultural';

$heading = $currentFolder ? $currentFolder['name'] : $subject['name'];

$lead = $currentFolder
    ? 'ضمن مادة ' . $subject['name']
    : (!empty($subject['description']) ? $subject['description'] : 'الكتب والملخصات والامتحانات الخاصة بالمادة.');

$pageTitle = $currentFolder
    ? $currentFolder['name'] . ' - ' . $subject['name']
    : $subject['name'];

$pageDescription = $lead;
$activeNav = 'tracks';

require 'includes/header.php';
?>

<main id="main">

    <section class="page-band">
        <div class="wrap">

            <nav class="crumbs" aria-label="مسار التنقل">
                <ol>
                    <li><a href="index.php">الرئيسية</a></li>
                    <li>
                        <a href="subjects.php?track=<?= h($trackKey) ?>">
                            <?= h($tracks[$trackKey]['name']) ?>
                        </a>
                    </li>

                    <?php if ($currentFolder): ?>

                        <li>
                            <a href="subject.php?id=<?= (int)$categoryId ?>">
                                <?= h($subject['name']) ?>
                            </a>
                        </li>

                        <?php foreach ($trail as $i => $folder): ?>
                            <?php if ($i === count($trail) - 1): ?>
                                <li aria-current="page"><?= h($folder['name']) ?></li>
                            <?php else: ?>
                                <li>
                                    <a href="subject.php?id=<?= (int)$categoryId ?>&amp;folder=<?= (int)$folder['id'] ?>">
                                        <?= h($folder['name']) ?>
                                    </a>
                                </li>
                            <?php endif; ?>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <li aria-current="page"><?= h($subject['name']) ?></li>

                    <?php endif; ?>
                </ol>
            </nav>

            <div class="page-band__row">

                <img class="page-band__art"
                     src="assets/images/<?= h(zad_subject_image($subject['name'])) ?>"
                     alt=""
                     width="112" height="84">

                <div>
                    <h1><?= h($heading) ?></h1>
                    <p class="page-band__lead"><?= h($lead) ?></p>
                </div>

            </div>

        </div>
    </section>


    <div class="section wrap">

        <?php if (!empty($folders)): ?>

            <h2 class="visually-hidden">المجلدات</h2>

            <div class="folder-grid">

                <?php foreach ($folders as $folder): ?>

                    <?php
                        $inside = [];

                        if ((int)$folder['folders_count'] > 0) {
                            $inside[] = zad_plural($folder['folders_count'], 'مجلد واحد', 'مجلدان', 'مجلدات', 'مجلد');
                        }

                        if ((int)$folder['posts_count'] > 0) {
                            $inside[] = zad_items_label($folder['posts_count']);
                        }

                        $insideText = $inside ? implode(' و', $inside) : 'مجلد فارغ';
                    ?>

                    <a class="folder-card"
                       href="subject.php?id=<?= (int)$categoryId ?>&amp;folder=<?= (int)$folder['id'] ?>">

                        <span class="folder-card__art">
                            <img src="assets/images/folder.png" alt="" width="64" height="64" loading="lazy">
                        </span>

                        <span>
                            <strong><?= h($folder['name']) ?></strong>
                            <small><?= h($insideText) ?></small>
                        </span>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <?php if (!empty($posts)): ?>

            <div class="list-head">

                <h2>
                    <?= h(zad_plural(count($posts), 'محتوى واحد', 'محتويان', 'محتويات', 'محتوى')) ?>
                </h2>

                <?php if (count($typeCounts) > 1): ?>

                    <div class="filter" role="group" aria-label="تصفية حسب النوع" data-filter>

                        <button type="button" data-type="all" aria-pressed="true">
                            الكل
                        </button>

                        <?php foreach ($typeCounts as $typeKey => $count): ?>
                            <button type="button"
                                    data-type="<?= h($typeKey) ?>"
                                    aria-pressed="false">
                                <?= h(zad_type($typeKey)['plural']) ?>
                                (<?= (int)$count ?>)
                            </button>
                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>

            <p class="filter-status" aria-live="polite" data-filter-status></p>

            <ul class="file-list" data-filter-list>
                <?php foreach ($posts as $post): ?>
                    <?php zad_render_file_row($post); ?>
                <?php endforeach; ?>
            </ul>

        <?php endif; ?>


        <?php if (empty($folders) && empty($posts)): ?>

            <div class="empty">
                <img src="assets/images/empty_folder.png" alt="" width="180" height="135">
                <h3>
                    <?= $currentFolder ? 'هذا المجلد فارغ حاليًا' : 'لا يوجد محتوى في هذه المادة بعد' ?>
                </h3>
                <p>سيظهر المحتوى هنا بمجرد إضافته.</p>
                <a class="btn btn--primary" href="subjects.php?track=<?= h($trackKey) ?>">
                    العودة إلى مواد <?= h($tracks[$trackKey]['name']) ?>
                </a>
            </div>

        <?php endif; ?>

    </div>

</main>

<?php require 'includes/footer.php'; ?>
