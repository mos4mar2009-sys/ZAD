<?php

require_once 'includes/database.php';
require_once 'includes/functions.php';

$search = trim($_GET['q'] ?? '');
$results = [];

if ($search !== '') {

    // تهريب علامات LIKE الخاصة حتى يُبحث عنها كنص عادي
    $escaped = addcslashes($search, '\\%_');
    $keyword = '%' . $escaped . '%';

    $stmt = $pdo->prepare("
        SELECT
            p.*,
            c.name AS category_name

        FROM posts p

        INNER JOIN categories c
            ON p.category_id = c.id

        WHERE p.is_published = 1

        AND (
            p.title LIKE ?
            OR p.description LIKE ?
            OR p.content_body LIKE ?
            OR c.name LIKE ?
        )

        ORDER BY p.created_at DESC

        LIMIT 50
    ");

    $stmt->execute([$keyword, $keyword, $keyword, $keyword]);

    $results = $stmt->fetchAll();
}

// اختصارات للمواد تظهر قبل البحث وعند عدم وجود نتائج
$quickSubjects = [];

if ($search === '' || empty($results)) {
    $quickSubjects = $pdo->query("
        SELECT id, name
        FROM categories
        ORDER BY id
    ")->fetchAll();
}

$pageTitle = $search !== '' ? 'نتائج البحث عن ' . $search : 'البحث';
$pageDescription = 'ابحث عن الكتب والملخصات والامتحانات في زاد.';
$showHeaderSearch = false;

require 'includes/header.php';
?>

<main id="main">

    <section class="page-band">
        <div class="wrap">

            <h1>ابحث في زاد</h1>
            <p class="page-band__lead">
                ابحث بعنوان الكتاب أو الامتحان أو باسم المادة.
            </p>

            <form class="search-form" role="search" action="search.php" method="get">
                <label class="visually-hidden" for="page-q">كلمة البحث</label>
                <input id="page-q" type="search" name="q"
                       value="<?= h($search) ?>"
                       placeholder="اكتب اسم الكتاب أو الملخص أو المادة"
                       required>
                <button class="btn btn--primary" type="submit">ابحث</button>
            </form>

        </div>
    </section>


    <div class="section wrap">

        <?php if ($search !== '' && !empty($results)): ?>

            <div class="list-head">
                <h2>
                    <?= h(zad_plural(count($results), 'نتيجة واحدة', 'نتيجتان', 'نتائج', 'نتيجة')) ?>
                    عن «<?= h($search) ?>»
                </h2>
            </div>

            <ul class="file-list">
                <?php foreach ($results as $post): ?>
                    <?php zad_render_file_row($post, ['subject' => true]); ?>
                <?php endforeach; ?>
            </ul>

        <?php elseif ($search !== ''): ?>

            <div class="empty">
                <img src="assets/images/empty_folder.png" alt="" width="180" height="135">
                <h3>لا توجد نتائج عن «<?= h($search) ?>»</h3>
                <p>جرّب كلمة أقصر، أو اكتب اسم المادة فقط، أو تصفح المواد من الأسفل.</p>
            </div>

        <?php else: ?>

            <div class="section-head">
                <div>
                    <h2>أو تصفح مادة مباشرة</h2>
                </div>
            </div>

        <?php endif; ?>


        <?php if (!empty($quickSubjects)): ?>
            <div class="quick-links">
                <?php foreach ($quickSubjects as $subject): ?>
                    <a href="subject.php?id=<?= (int)$subject['id'] ?>">
                        <?= h($subject['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>

</main>

<?php require 'includes/footer.php'; ?>
