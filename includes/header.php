<?php
/*
  قالب الرأس المشترك.
  المتغيرات قبل الاستدعاء:
    $pageTitle   عنوان الصفحة (بدون اسم الموقع)
    $activeNav   home | tracks | '' 
    $pageDescription (اختياري)
    $pageTitleFull   (اختياري) عنوان كامل بدل "العنوان | ZAD"
    $showHeaderSearch (اختياري، الافتراضي true)
*/
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'ZAD | زاد';
$activeNav = $activeNav ?? '';
$pageDescription = $pageDescription ?? 'زاد: كتب وملخصات وامتحانات طلاب الصف الثالث في مكان واحد.';
$showHeaderSearch = $showHeaderSearch ?? true;
$fullTitle = $pageTitleFull ?? ($pageTitle . ' | ZAD');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= h($fullTitle) ?></title>
    <meta name="description" content="<?= h($pageDescription) ?>">
    <meta name="theme-color" content="#012259">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600&family=Noto+Kufi+Arabic:wght@600;800&display=swap">
    <link rel="stylesheet" href="assets/css/style.css?v=2">

    <script>document.documentElement.classList.add('js');</script>
</head>

<body>

<a class="skip-link" href="#main">انتقل إلى المحتوى</a>

<header class="site-header">
    <div class="wrap site-header__inner">

        <a class="brand" href="index.php">
            <img class="brand__logo"
                 src="assets/images/logo.png"
                 alt=""
                 width="57" height="44">
            <span class="brand__text">
                <span class="brand__name">ZAD | زاد</span>
                <span class="brand__sub">منصة الطالب الذكي</span>
            </span>
        </a>

        <button class="nav-toggle" type="button"
                aria-expanded="false" aria-controls="site-menu">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
            <span class="visually-hidden">القائمة</span>
        </button>

        <div class="site-menu" id="site-menu">

            <nav class="site-nav" aria-label="القائمة الرئيسية">
                <a href="index.php"<?= $activeNav === 'home' ? ' aria-current="page"' : '' ?>>الرئيسية</a>
                <a href="tracks.php"<?= $activeNav === 'tracks' ? ' aria-current="page"' : '' ?>>المسارات التعليمية</a>
                <a href="index.php#about">حول المنصة</a>
            </nav>

            <?php if ($showHeaderSearch): ?>
                <form class="header-search" role="search" action="search.php" method="get">
                    <label class="visually-hidden" for="header-q">ابحث في زاد</label>
                    <input id="header-q" type="search" name="q" placeholder="ابحث عن كتاب أو مادة" required>
                    <button type="submit" aria-label="بحث">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="2"/>
                            <path d="M16 16l4.5 4.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </button>
                </form>
            <?php endif; ?>

        </div>

    </div>
</header>
