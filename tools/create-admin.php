<?php

/**
 * ZAD — إنشاء حساب مشرف جديد من سطر الأوامر.
 *
 * الاستخدام:
 *   php tools/create-admin.php <username> [password]
 *
 * إذا لم تُمرَّر كلمة المرور، يتم توليد كلمة مرور عشوائية قوية وطباعتها مرة واحدة.
 * يجب تشغيل هذا الملف من سطر الأوامر فقط.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This script can only be run from the command line.');
}

require_once dirname(__DIR__) . '/includes/database.php';

$username = trim((string)($argv[1] ?? ''));
$password = (string)($argv[2] ?? '');

if ($username === '') {
    fwrite(STDERR, "Usage: php tools/create-admin.php <username> [password]\n");
    exit(1);
}

if (!preg_match('/^[A-Za-z0-9_.-]{4,100}$/', $username)) {
    fwrite(STDERR, "Username must be 4-100 characters: letters, numbers, dot, dash, underscore.\n");
    exit(1);
}

if ($password === '') {
    $password = bin2hex(random_bytes(9));
}

if (strlen($password) < 8) {
    fwrite(STDERR, "Password must be at least 8 characters.\n");
    exit(1);
}

$stmt = $pdo->prepare("SELECT id FROM admins WHERE username = ? LIMIT 1");
$stmt->execute([$username]);

if ($stmt->fetch()) {
    fwrite(STDERR, "An admin with this username already exists.\n");
    exit(1);
}

$stmt = $pdo->prepare("
    INSERT INTO admins (username, password)
    VALUES (?, ?)
");

$stmt->execute([
    $username,
    password_hash($password, PASSWORD_DEFAULT),
]);

echo "Admin created successfully.\n";
echo "Username: {$username}\n";
echo "Password: {$password}\n";
echo "Store the password now — it will not be shown again.\n";
