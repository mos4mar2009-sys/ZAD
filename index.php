<?php

require_once 'includes/database.php';
require_once 'includes/functions.php';
require_once 'includes/visitor.php';

trackVisitor($pdo);

// إحصائيات المنصة
$totalPosts = $pdo->query("
    SELECT COUNT(*)
    FROM posts
    WHERE is_published = 1
")->fetchColumn();

$totalCategories = $pdo->query("
    SELECT COUNT(*)
    FROM categories
")->fetchColumn();

// المواد الدراسية مع عدد المحتوى المنشور في كل مادة
$subjects = $pdo->query("
    SELECT
        c.*,
        COUNT(DISTINCT p.id) AS posts_count

    FROM categories c

    LEFT JOIN posts p
        ON p.category_id = c.id
        AND p.is_published = 1

    GROUP BY c.id

    ORDER BY
        CASE
            WHEN c.track = 'specialization' THEN 1
            ELSE 2
        END,
        c.id
")->fetchAll();

// تجميع المواد حسب المسار
$tracks = zad_tracks();
$groups = ['specialization' => [], 'cultural' => []];

foreach ($subjects as $subject) {
    $key = $subject['track'] === 'specialization' ? 'specialization' : 'cultural';
    $groups[$key][] = $subject;
}

$pageTitle = 'ZAD | زاد';
$pageTitleFull = 'ZAD | زاد - منصة الطالب الذكي';
$pageDescription = 'كتب وملخصات وامتحانات طلاب الصف الثالث مرتبة حسب المادة، في مكان واحد.';
$activeNav = 'home';
$showHeaderSearch = false;

require 'includes/header.php';
?>

<main id="main">

    <section class="hero">
        <div class="wrap hero__inner">

            <div class="hero__text">

                <h1>ذاكر من مكان واحد: كتب وملخصات وامتحانات</h1>

                <p class="hero__lead">
                    اختر مادتك من مواد الصف الثالث، أو ابحث مباشرة
                    عن الكتاب أو الامتحان الذي تحتاجه.
                </p>

                <form class="search-form" role="search" action="search.php" method="get">
                    <label class="visually-hidden" for="hero-q">ابحث في زاد</label>
                    <input id="hero-q" type="search" name="q"
                           placeholder="اكتب اسم الكتاب أو الملخص أو المادة" required>
                    <button class="btn btn--primary" type="submit">ابحث</button>
                </form>

                <p class="hero__tracks">
                    <span>أو تصفح حسب المسار:</span>
                    <a href="subjects.php?track=specialization">مسار التخصص</a>
                    <a href="subjects.php?track=cultural">المواد الثقافية</a>
                </p>

            </div>

            <div class="hero__art">
                <img src="assets/images/02_study_desk.png"
                     alt="مكتب دراسة عليه كتب ولابتوب ومصباح"
                     width="349" height="254">
            </div>

        </div>
    </section>


    <?php foreach ($groups as $key => $items): ?>

        <?php if (empty($items)) continue; ?>

        <section class="section wrap" id="subjects-<?= h($key) ?>">

            <div class="section-head">
                <div>
                    <h2><?= h($tracks[$key]['name']) ?></h2>
                    <p><?= h($tracks[$key]['description']) ?></p>
                </div>

                <a class="link-more" href="subjects.php?track=<?= h($key) ?>">
                    كل مواد المسار
                </a>
            </div>

            <ul class="tile-grid">
                <?php foreach ($items as $subject): ?>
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

        </section>

    <?php endforeach; ?>


    <?php if (empty($subjects)): ?>
        <section class="section wrap">
            <div class="empty">
                <img src="assets/images/empty_folder.png" alt="" width="180" height="135">
                <h3>لا توجد مواد متاحة حاليًا</h3>
                <p>سيتم إضافة المواد قريبًا.</p>
            </div>
        </section>
    <?php endif; ?>


    <section class="about" id="about">
        <div class="wrap about__inner">

            <div>
                <h2>عن منصة زاد</h2>
                <p>
                    زاد تجمع مصادر المذاكرة في مكان واحد: الكتب والملخصات
                    والامتحانات والملاحظات، مرتبة حسب المادة والمجلد
                    لتصل إلى ما تريد بأقل عدد من الخطوات.
                </p>
            </div>

            <dl class="stats">
                <div>
                    <dt>مادة دراسية</dt>
                    <dd><?= (int)$totalCategories ?></dd>
                </div>
                <div>
                    <dt>محتوى تعليمي</dt>
                    <dd><?= (int)$totalPosts ?></dd>
                </div>
            </dl>

        </div>
    </section>

</main>

<?php require 'includes/footer.php'; ?>
