<?php

/**
 * ZAD — تسجيل دخول المشرف.
 */

require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/icons.php';

requireAdminGuest();

$error = '';
$username = '';
$lockedUntil = (int)($_SESSION['login_lock_until'] ?? 0);
$isLocked = $lockedUntil > time();
$lockMinutes = $isLocked ? (int)ceil(($lockedUntil - time()) / 60) : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {

        $error = 'انتهت صلاحية الصفحة. حدّث الصفحة وحاول مرة أخرى.';

    } elseif ($isLocked) {

        $error = 'تم إيقاف المحاولات مؤقتًا. حاول بعد ' . $lockMinutes . ' دقيقة.';

    } else {

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("
            SELECT id, username, password
            FROM admins
            WHERE username = ?
            LIMIT 1
        ");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {

            session_regenerate_id(true);

            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_username'] = $admin['username'];

            $update = $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?");
            $update->execute([(int)$admin['id']]);

            unset(
                $_SESSION['csrf_token'],
                $_SESSION['login_attempts'],
                $_SESSION['login_lock_until']
            );

            header('Location: dashboard.php');
            exit;
        }

        $attempts = (int)($_SESSION['login_attempts'] ?? 0) + 1;
        $_SESSION['login_attempts'] = $attempts;

        if ($attempts >= 5) {
            $_SESSION['login_attempts'] = 0;
            $_SESSION['login_lock_until'] = time() + 300;
            $isLocked = true;
            $lockMinutes = 5;
            $error = 'تم إيقاف المحاولات لمدة 5 دقائق بعد 5 محاولات خاطئة.';
        } else {
            $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
        }

        usleep(250000);
    }
}

$csrfToken = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#012259">
    <title>تسجيل الدخول | ZAD</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet"
          href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Noto+Kufi+Arabic:wght@600;700;800&display=swap">
    <link rel="stylesheet" href="../assets/css/admin.css?v=4">
</head>

<body class="login-body">

<main class="login-shell">

    <section class="login-brand" aria-label="عن منصة زاد">
        <a class="login-brand__logo" href="../index.php">
            <img src="../assets/images/logo.png" alt="" width="48" height="48">
            <span>
                <strong>ZAD <span>| زاد</span></strong>
                <small>منصة الطالب الذكي</small>
            </span>
        </a>

        <div class="login-brand__content">
            <span class="admin-eyebrow admin-eyebrow--light">
                <?= admin_icon('shield', 16) ?>
                <span>منطقة الإدارة</span>
            </span>

            <h1>كل محتوى المنصة<br>في مكان واحد.</h1>

            <p>
                أضف المواد والمجلدات والملفات، وتابع ما يصل إلى الطلاب
                من خلال لوحة تحكم بسيطة وواضحة.
            </p>

            <ul class="login-features">
                <li>
                    <span><?= admin_icon('book', 18) ?></span>
                    إدارة المواد والمسارات التعليمية
                </li>
                <li>
                    <span><?= admin_icon('folder', 18) ?></span>
                    تنظيم الدروس داخل مجلدات هرمية
                </li>
                <li>
                    <span><?= admin_icon('file-text', 18) ?></span>
                    رفع ملفات PDF ونشر المحتوى للطلاب
                </li>
            </ul>
        </div>

        <p class="login-brand__foot">
            ZAD | زاد — طريقك للنجاح
        </p>
    </section>

    <section class="login-panel">
        <div class="login-card">

            <div class="login-card__head">
                <span class="login-card__icon"><?= admin_icon('lock', 22) ?></span>
                <h2>تسجيل الدخول</h2>
                <p>أدخل بيانات حساب المشرف للمتابعة.</p>
            </div>

            <?php if ($error !== ''): ?>
                <div class="admin-alert admin-alert--error" role="alert">
                    <?= admin_icon('alert', 19) ?>
                    <span><?= h($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" class="admin-form" data-loading-form>
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">

                <div class="field">
                    <label for="username">اسم المستخدم</label>
                    <input type="text" id="username" name="username"
                           value="<?= h($username) ?>" required
                           autocomplete="username" autofocus
                           placeholder="اكتب اسم المستخدم"
                           <?= $isLocked ? 'disabled' : '' ?>>
                </div>

                <div class="field">
                    <label for="password">كلمة المرور</label>
                    <div class="password-field">
                        <input type="password" id="password" name="password"
                               required autocomplete="current-password"
                               placeholder="اكتب كلمة المرور"
                               <?= $isLocked ? 'disabled' : '' ?>>
                        <button type="button" class="password-toggle"
                                data-password-toggle="password"
                                aria-label="إظهار كلمة المرور" aria-pressed="false">
                            إظهار
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn--primary btn--block"
                        data-loading-btn <?= $isLocked ? 'disabled' : '' ?>>
                    <?= admin_icon('lock', 18) ?>
                    <span>تسجيل الدخول</span>
                </button>
            </form>

            <p class="login-card__foot">
                <a href="../index.php"><?= admin_icon('arrow-right', 15) ?> العودة إلى الموقع</a>
            </p>

        </div>
    </section>

</main>

<script src="../assets/js/admin.js?v=4" defer></script>
</body>
</html>
