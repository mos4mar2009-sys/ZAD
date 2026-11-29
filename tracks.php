<?php

require_once 'includes/database.php';
require_once 'includes/functions.php';

$tracks = zad_tracks();

// عدد المواد والمحتوى في كل مسار
$stats = [];

$rows = $pdo->query("
    SELECT
        c.track,
        COUNT(DISTINCT c.id) AS subjects_count,
        COUNT(DISTINCT p.id) AS posts_count

    FROM categories c

    LEFT JOIN posts p
        ON p.category_id = c.id
        AND p.is_published = 1

    GROUP BY c.track
")->fetchAll();

foreach ($rows as $row) {
    $stats[$row['track']] = $row;
}

$pageTitle = 'المسارات التعليمية';
$pageDescription = 'اختر المسار الذي تريد استكشاف مواده: مسار التخصص أو مسار المواد الثقافية.';
$activeNav = 'tracks';

require 'includes/header.php';
?>

<main id="main">

    <section class="page-band">
        <div class="wrap">
            <h1>المسارات التعليمية</h1>
            <p class="page-band__lead">اختر المسار الذي تريد استكشاف مواده.</p>
        </div>
    </section>

    <section class="section wrap">

        <div class="track-panels">

            <?php foreach ($tracks as $key => $track): ?>

                <?php
                    $subjectsCount = (int)($stats[$key]['subjects_count'] ?? 0);
                    $postsCount = (int)($stats[$key]['posts_count'] ?? 0);

                    $countText = zad_plural($subjectsCount, 'مادة واحدة', 'مادتان', 'مواد', 'مادة');

                    if ($postsCount > 0) {
                        $countText .= ' و' . zad_items_label($postsCount);
                    }
                ?>

                <article class="track-panel">

                    <img class="track-panel__art"
                         src="assets/images/<?= h($track['image']) ?>"
                         alt=""
                         width="349" height="196"
                         loading="lazy">

                    <div class="track-panel__body">
                        <h2><?= h($track['name']) ?></h2>
                        <p><?= h($track['description']) ?></p>
                        <p class="track-panel__count"><?= h($countText) ?></p>

                        <a class="btn btn--primary" href="subjects.php?track=<?= h($key) ?>">
                            استعرض المواد
                        </a>
                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    </section>

</main>

<?php require 'includes/footer.php'; ?>
