<?php

/**
 * رأس لوحة التحكم المشترك.
 *
 * المتغيرات المتوقعة قبل الاستدعاء:
 *   $pageTitle    عنوان الصفحة
 *   $pageSubtitle وصف مختصر (اختياري)
 *   $activeNav    dashboard | categories | folders | posts
 *   $pageActions  HTML لأزرار إضافية في الشريط العلوي (اختياري)
 *   $bodyClass    كلاسات إضافية للـ body (اختياري)
 */

$pageTitle = $pageTitle ?? 'لوحة التحكم';
$pageSubtitle = $pageSubtitle ?? '';
$activeNav = $activeNav ?? 'dashboard';
$pageActions = $pageActions ?? '';
$bodyClass = $bodyClass ?? '';
$adminUsername = $adminUsername ?? adminUsername();
$csrfToken = $csrfToken ?? generateCSRFToken();

$adminInitial = function_exists('mb_substr')
    ? mb_substr($adminUsername, 0, 1, 'UTF-8')
    : substr($adminUsername, 0, 1);

$navSections = [
    'نظرة عامة' => [
        ['key' => 'dashboard', 'label' => 'لوحة التحكم', 'href' => 'dashboard.php', 'icon' => 'dashboard'],
    ],
    'إدارة المحتوى' => [
        ['key' => 'categories', 'label' => 'المواد الدراسية', 'href' => 'categories.php', 'icon' => 'book'],
        ['key' => 'folders', 'label' => 'المجلدات', 'href' => 'folders.php', 'icon' => 'folder'],
        ['key' => 'posts', 'label' => 'المحتوى التعليمي', 'href' => 'posts.php', 'icon' => 'file-text'],
    ],
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#012259">
    <title><?= h($pageTitle) ?> | ZAD</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Noto+Kufi+Arabic:wght@600;700;800&display=swap">
    <link rel="stylesheet" href="../assets/css/admin.css?v=4">
</head>

<body class="admin-body <?= h($bodyClass) ?>">

<a class="admin-skip-link" href="#admin-main">تخطّى إلى المحتوى</a>

<div class="admin-shell">

    <aside class="admin-sidebar" id="admin-sidebar" aria-label="قائمة لوحة التحكم">

        <div class="admin-sidebar__brand">
            <a class="admin-brand" href="dashboard.php">
                <span class="admin-brand__logo">
                    <img src="../assets/images/logo.png" alt="" width="44" height="44">
                </span>
                <span class="admin-brand__text">
                    <strong>ZAD <span>| زاد</span></strong>
                    <small>لوحة التحكم</small>
                </span>
            </a>

            <button type="button" class="admin-sidebar__close"
                    data-sidebar-close aria-label="إغلاق القائمة">
                <?= admin_icon('close', 20) ?>
            </button>
        </div>

        <a class="admin-quick-add" href="post-form.php">
            <?= admin_icon('plus', 18) ?>
            <span>إضافة محتوى جديد</span>
        </a>

        <nav class="admin-nav" aria-label="أقسام لوحة التحكم">
            <?php foreach ($navSections as $sectionLabel => $items): ?>
                <p class="admin-nav__label"><?= h($sectionLabel) ?></p>
                <ul>
                    <?php foreach ($items as $item): ?>
                        <?php $isActive = $activeNav === $item['key']; ?>
                        <li>
                            <a href="<?= h($item['href']) ?>"
                               class="admin-nav__link<?= $isActive ? ' is-active' : '' ?>"
                               <?= $isActive ? 'aria-current="page"' : '' ?>>
                                <span class="admin-nav__icon"><?= admin_icon($item['icon'], 20) ?></span>
                                <span><?= h($item['label']) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
        </nav>

        <div class="admin-sidebar__footer">

            <div class="admin-user-card">
                <span class="admin-avatar"><?= h($adminInitial) ?></span>
                <span class="admin-user-card__meta">
                    <strong><?= h($adminUsername) ?></strong>
                    <small>مشرف المنصة</small>
                </span>
            </div>

            <form action="logout.php" method="POST" class="admin-logout-form">
                <?= csrfField() ?>
                <button type="submit" class="admin-logout-btn">
                    <?= admin_icon('logout', 18) ?>
                    <span>تسجيل الخروج</span>
                </button>
            </form>

        </div>

    </aside>

    <div class="admin-sidebar-overlay" data-sidebar-overlay hidden></div>

    <div class="admin-workspace">

        <header class="admin-topbar">

            <button type="button" class="admin-menu-btn"
                    data-sidebar-toggle
                    aria-controls="admin-sidebar"
                    aria-expanded="false"
                    aria-label="فتح قائمة لوحة التحكم">
                <?= admin_icon('menu', 22) ?>
            </button>

            <div class="admin-topbar__titles">
                <nav class="admin-crumbs" aria-label="مسار التنقل">
                    <a href="dashboard.php">لوحة التحكم</a>
                    <?php if ($activeNav !== 'dashboard'): ?>
                        <span aria-hidden="true">/</span>
                        <span aria-current="page"><?= h($pageTitle) ?></span>
                    <?php endif; ?>
                </nav>

                <h1><?= h($pageTitle) ?></h1>

                <?php if ($pageSubtitle !== ''): ?>
                    <p><?= h($pageSubtitle) ?></p>
                <?php endif; ?>
            </div>

            <div class="admin-topbar__actions">
                <?= $pageActions ?>

                <a class="admin-site-link" href="../index.php" target="_blank" rel="noopener">
                    <?= admin_icon('external', 17) ?>
                    <span>عرض الموقع</span>
                </a>

                <div class="admin-topbar__user">
                    <span class="admin-avatar admin-avatar--sm"><?= h($adminInitial) ?></span>
                    <span class="admin-topbar__user-name"><?= h($adminUsername) ?></span>
                </div>
            </div>

        </header>

        <main class="admin-main" id="admin-main">

            <?php admin_flash_render(); ?>
