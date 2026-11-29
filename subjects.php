<?php

require_once 'includes/database.php';
require_once 'includes/functions.php';

$track = $_GET['track'] ?? '';
$tracks = zad_tracks();

if (!isset($tracks[$track])) {
    header('Location: tracks.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT
        c.*,
        COUNT(DISTINCT p.id) AS posts_count

    FROM categories c

    LEFT JOIN posts p
        ON p.category_id = c.id
        AND p.is_published = 1

    WHERE c.track = ?

    GROUP BY c.id

    ORDER BY c.id
");

$stmt->execute([$track]);

$subjects = $stmt->fetchAll();

$otherKey = $track === 'specialization' ? 'cultural' : 'specialization';

$pageTitle = $tracks[$track]['name'];
$pageDescription = $tracks[$track]['description'];
$activeNav = 'tracks';

require 'includes/header.php';
?>

<main id="main">

    <section class="page-band">
        <div class="wrap">

            <nav class="crumbs" aria-label="مسار التنقل">
                <ol>
                    <li><a href="index.php">الرئيسية</a></li>
                    <li><a href="tracks.php">المسارات التعليمية</a></li>
                    <li aria-current="page"><?= h($tracks[$track]['name']) ?></li>
                </ol>
            </nav>

            <h1><?= h($tracks[$track]['name']) ?></h1>
            <p class="page-band__lead">اختر المادة التي تريد الدراسة منها.</p>

        </div>
    </section>

    <section class="section wrap">

        <?php if (!empty($subjects)): ?>

            <ul class="tile-grid">
                <?php foreach ($subjects as $subject): ?>
                    <li>
                        <a class="tile" href="subject.php?id=<?= (int)$subject['id'] ?>">
                            <span class="tile__art">
                                <img src="assets/images/<?= h(zad_subject_image($subject['name'])) ?>"
                                     alt=""
                                     width="349" height="262"
                                     loading="lazy">
                            </span>
                            <span class="tile__title"><?= h($subject['name']) ?></span>
                            <span class="tile__meta"><?= h(zad_items_label($subject['posts_count'])) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

        <?php else: ?>

            <div class="empty">
                <img src="assets/images/empty_folder.png" alt="" width="180" height="135">
                <h3>لا توجد مواد في هذا المسار حاليًا</h3>
                <p>سيتم إضافة المواد قريبًا. يمكنك في الوقت نفسه تصفح المسار الآخر.</p>
                <a class="btn btn--primary" href="subjects.php?track=<?= h($otherKey) ?>">
                    تصفح <?= h($tracks[$otherKey]['name']) ?>
                </a>
            </div>

        <?php endif; ?>

        <?php if (!empty($subjects)): ?>
            <p class="section-foot">
                <a class="link-more" href="subjects.php?track=<?= h($otherKey) ?>">
                    تصفح <?= h($tracks[$otherKey]['name']) ?>
                </a>
            </p>
        <?php endif; ?>

    </section>

</main>

<?php require 'includes/footer.php'; ?>
