# ZAD — منصة تعليمية عربية

منصة ويب عربية (RTL) لعرض مواد الطلاب وتنظيمها حسب المسار: تخصصي / ثقافي. مبنية بـ PHP وMySQL، وتدعم عرض ملفات PDF داخل المتصفح وتنزيل باقي الأنواع بأسمائها الأصلية.

## المتطلبات

- PHP 8.0 أو أحدث (مع امتدادات `pdo_mysql` و`fileinfo` و`mbstring`)
- MySQL / MariaDB
- XAMPP (اختياري للعمل محليًا)

## التثبيت

1. انسخ المشروع داخل مجلد الخادم المحلي، مثال: `htdocs/ZAD`.
2. أنشئ قاعدة بيانات باسم `zad_learning_hub`.
3. استورد ملف [`database/schema.sql`](database/schema.sql) — **تحذير**: الملف بيحتوي `DROP TABLE`، فتأكد إنك بتستورد على قاعدة فاضية أو عندك نسخة احتياطية.
4. اضبط الاتصال في `includes/config.php` (أو عبر متغيرات البيئة):

   ```powershell
   $env:ZAD_DB_HOST = "localhost"
   $env:ZAD_DB_NAME = "zad_learning_hub"
   $env:ZAD_DB_USER = "root"
   $env:ZAD_DB_PASS = ""
   ```

5. تأكد إن مجلد `uploads/` موجود وقابل للكتابة من سيرفر الويب.
6. افتح الموقع: `http://localhost/ZAD/`.

## حساب المشرف

أنشئ حساب من سطر الأوامر:

```powershell
php tools/create-admin.php اسم_المستخدم كلمة_المرور
```

لو مكتبتش كلمة المرور، السكربت هيولّد واحدة قوية ويطبعها مرة واحدة. بعدين سجّل الدخول من `admin/login.php`.

## هيكل المشروع

| المسار | الوصف |
| --- | --- |
| `index.php`, `subjects.php`, `subject.php` | واجهة الطلاب |
| `details.php`, `view-file.php` | صفحة التفاصيل وتقديم الملفات |
| `admin/` | لوحة التحكم (مواد، مجلدات، محتوى) |
| `includes/` | إعدادات DB، دوال مساعدة، مصادقة |
| `database/schema.sql` | سكيما قاعدة البيانات والبيانات الأساسية |
| `assets/` | التنسيقات والصور والـ JavaScript |
| `tools/` | أدوات CLI (إنشاء مشرف، استيراد Drive) |

## ملاحظات

- مجلد `uploads/` مستبعد من Git عبر `.gitignore`؛ ملفات المحتوى لازم تتنقل بشكل منفصل عند النشر.
- ملفات `.htaccess` بتحمي مجلدات `includes/`, `database/`, `tools/` و`admin/includes/` من الوصول المباشر.
- حد رفع الملفات من لوحة التحكم هو 50 ميجابايت (`ZAD_UPLOAD_MAX`).
- لا تخزّن كلمات المرور في المستودع.
