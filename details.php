<?php

require_once 'includes/database.php';
require_once 'includes/functions.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    http_response_code(404);
    exit('المحتوى غير موجود.');
}

// جلب تفاصيل المحتوى
$stmt = $pdo->prepare("
    SELECT
        p.*,
        c.name AS category_name,
        c.track AS category_track,
        f.name AS folder_name

    FROM posts p

    INNER JOIN categories c
        ON p.category_id = c.id

    LEFT JOIN folders f
        ON p.folder_id = f.id

    WHERE p.id = ?
    AND p.is_published = 1

    LIMIT 1
");

$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    exit('المحتوى غير موجود أو غير منشور.');
}

$type = zad_type($post['content_type'] ?? '');
$subjectUrl = 'subject.php?id=' . (int)$post['category_id'];
$folderUrl = !empty($post['folder_id'])
    ? $subjectUrl . '&amp;folder=' . (int)$post['folder_id']
    : null;

$added = !empty($post['created_at'])
    ? date('Y/m/d', strtotime($post['created_at']))
    : null;

$hasDescription = !empty($post['description']);
$hasBody = !empty($post['content_body']);
$hasFile = !empty($post['file_path']);

$pageTitle = $post['title'];
$pageDescription = $hasDescription
    ? mb_substr(trim($post['description']), 0, 150)
    : $type['label'] . ' في مادة ' . $post['category_name'];
$activeNav = 'tracks';

require 'includes/header.php';
?>

<main id="main">

    <section class="page-band">
        <div class="wrap">

            <nav class="crumbs" aria-label="مسار التنقل">
                <ol>
                    <li><a href="index.php">الرئيسية</a></li>
                    <li><a href="<?= $subjectUrl ?>"><?= h($post['category_name']) ?></a></li>

                    <?php if ($folderUrl): ?>
                        <li><a href="<?= $folderUrl ?>"><?= h($post['folder_name']) ?></a></li>
                    <?php endif; ?>
                </ol>
            </nav>

            <h1><?= h($post['title']) ?></h1>

        </div>
    </section>


    <div class="section wrap">

        <div class="doc-layout">

            <article class="doc">

                <?php if ($hasFile): ?>
                    <div class="doc__actions">
                        <a class="btn btn--primary"
                           href="view-file.php?id=<?= (int)$post['id'] ?>"
                           target="_blank" rel="noopener">
                            فتح الملف
                        </a>

                        <a class="btn btn--ghost"
                           href="view-file.php?id=<?= (int)$post['id'] ?>&amp;download=1">
                            تحميل الملف
                        </a>
                    </div>
                <?php endif; ?>

                <?php if ($hasDescription): ?>
                    <h2 class="visually-hidden">الوصف</h2>
                    <p class="doc__lead"><?= nl2br(h($post['description'])) ?></p>
                <?php endif; ?>

                <?php if ($hasBody): ?>
                    <h2>المحتوى</h2>
                    <div class="prose"><?= nl2br(h($post['content_body'])) ?></div>
                <?php endif; ?>

                <?php if (!$hasDescription && !$hasBody && !$hasFile): ?>
                    <p class="doc__lead">لا يوجد وصف مضاف لهذا المحتوى بعد.</p>
                <?php endif; ?>

            </article>


            <aside class="doc-aside" aria-label="معلومات المحتوى">

                <img class="doc-aside__art"
                     src="assets/images/<?= h($type['image']) ?>"
                     alt=""
                     width="300" height="225">

                <dl class="meta">

                    <div>
                        <dt>النوع</dt>
                        <dd>
                            <span class="chip chip--<?= h($post['content_type'] ?? 'other') ?>">
                                <?= h($type['label']) ?>
                            </span>
                        </dd>
                    </div>

                    <div>
                        <dt>المادة</dt>
                        <dd><a href="<?= $subjectUrl ?>"><?= h($post['category_name']) ?></a></dd>
                    </div>

                    <?php if ($folderUrl): ?>
                        <div>
                            <dt>المجلد</dt>
                            <dd><a href="<?= $folderUrl ?>"><?= h($post['folder_name']) ?></a></dd>
                        </div>
                    <?php endif; ?>

                    <?php if ($added): ?>
                        <div>
                            <dt>تاريخ الإضافة</dt>
                            <dd><?= h($added) ?></dd>
                        </div>
                    <?php endif; ?>

                </dl>

            </aside>

        </div>

    </div>

</main>

<?php require 'includes/footer.php'; ?>
