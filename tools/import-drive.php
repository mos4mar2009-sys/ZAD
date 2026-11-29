<?php

/**
 * ZAD — استيراد كل ملفات مجلد Google Drive (PDF وغير PDF).
 *
 * CLI فقط:
 *   php tools/import-drive.php --dry-run --limit=5
 *   php tools/import-drive.php
 *
 * يعتمد على:
 *   C:\Users\pcworld\AppData\Local\Temp\opencode\drive_list.json
 *   C:\Users\pcworld\AppData\Local\Temp\opencode\drive_pdfs\<drive_id>.pdf
 *   C:\Users\pcworld\AppData\Local\Temp\opencode\drive_files\<drive_id>.bin
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/../includes/database.php';

$baseDir = 'C:\\Users\\pcworld\\AppData\\Local\\Temp\\opencode';
$listFile = $baseDir . '\\drive_list.json';
$pdfDir = $baseDir . '\\drive_pdfs';
$otherDir = $baseDir . '\\drive_files';
$uploadDir = __DIR__ . '/../uploads';

$options = getopt('', ['dry-run', 'limit::']);
$dryRun = isset($options['dry-run']);
$limit = isset($options['limit']) ? max(0, (int)$options['limit']) : 0;

/* لا نستورد إلا الملفات التي أكّد سجل التنزيل اكتمالها. */
$downloadLogs = [
    $baseDir . '\\download_log.jsonl',
    $baseDir . '\\download_other_log.jsonl',
];
$completed = [];
$hasDownloadLog = false;

foreach ($downloadLogs as $downloadLog) {
    if (!is_file($downloadLog)) {
        continue;
    }

    $hasDownloadLog = true;

    foreach (file($downloadLog, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $record = json_decode($line, true);
        if (is_array($record) && !empty($record['ok']) && !empty($record['id'])) {
            $completed[(string)$record['id']] = true;
        }
    }
}

if (!is_file($listFile)) {
    fwrite(STDERR, "Missing list file: {$listFile}\n");
    exit(1);
}

$files = json_decode(file_get_contents($listFile), true);

if (!is_array($files)) {
    fwrite(STDERR, "Invalid JSON list.\n");
    exit(1);
}

$categoryMap = [
    'Programming' => ['name' => 'البرمجة', 'track' => 'specialization'],
    'Network'     => ['name' => 'الشبكات', 'track' => 'specialization'],
    'اتصالات'      => ['name' => 'الاتصالات', 'track' => 'specialization'],
    // AutoCad تم استبعاده بناءً على طلب المشرف.
    'ICT'         => ['name' => 'تكنولوجيا المعلومات', 'track' => 'specialization'],
    'English'     => ['name' => 'اللغة الإنجليزية', 'track' => 'cultural'],
    'Math'        => ['name' => 'الرياضيات', 'track' => 'cultural'],
    'Physics'     => ['name' => 'الفيزياء', 'track' => 'cultural'],
    'العربي'       => ['name' => 'اللغة العربية', 'track' => 'cultural'],
    'الدين'        => ['name' => 'التربية الدينية', 'track' => 'cultural'],
    'اقتصاد'       => ['name' => 'الاقتصاد', 'track' => 'cultural'],
    'دراسات'       => ['name' => 'الدراسات الاجتماعية', 'track' => 'cultural'],
];

function drive_detect_type(string $path): string
{
    $p = mb_strtolower($path, 'UTF-8');

    $examWords = [
        'امتحان', 'امتحانات', 'اختبار', 'اختبارات', 'exam', 'quiz',
        'question bank', 'qb', 'بنك', 'بنوك', 'نماذج', 'model', 'تجريبي',
    ];

    foreach ($examWords as $word) {
        if (mb_strpos($p, $word) !== false) {
            return 'exam';
        }
    }

    $summaryWords = [
        'ملخص', 'ملخصات', 'مراجعة', 'مراجعات', 'summary', 'summrize',
        'revision', 'rules', 'قوانين', 'definitions', 'تعريفات', 'ملزمة',
        'tips', 'ثوابت', 'اهم النقاط',
    ];

    foreach ($summaryWords as $word) {
        if (mb_strpos($p, $word) !== false) {
            return 'summary';
        }
    }

    $bookWords = [
        'book', 'كتاب', 'lesson', 'unit', 'شرح', 'session', 'material',
        'منهج', 'دليل', 'حل تدريبات', 'exercise', 'task', 'تدريب', 'تدريبات',
    ];

    foreach ($bookWords as $word) {
        if (mb_strpos($p, $word) !== false) {
            return 'book';
        }
    }

    return 'note';
}

function drive_shorten(string $value, int $max): string
{
    if (mb_strlen($value, 'UTF-8') <= $max) {
        return $value;
    }

    return mb_substr($value, 0, $max - 1, 'UTF-8') . '…';
}

$categoryCache = [];
$folderCache = [];
$stats = ['imported' => 0, 'skipped' => 0, 'missing' => 0, 'failed' => 0];
$typeStats = [];

$findCategory = function (string $name, string $track) use ($pdo, &$categoryCache): int {
    $key = $track . '|' . $name;

    if (isset($categoryCache[$key])) {
        return $categoryCache[$key];
    }

    $stmt = $pdo->prepare("SELECT id FROM categories WHERE name = ? AND track = ? LIMIT 1");
    $stmt->execute([$name, $track]);
    $id = $stmt->fetchColumn();

    if (!$id) {
        $stmt = $pdo->prepare("INSERT INTO categories (name, track, description) VALUES (?, ?, ?)");
        $stmt->execute([$name, $track, 'محتوى مستورد من Google Drive']);
        $id = (int)$pdo->lastInsertId();
        echo "  + مادة جديدة: {$name}\n";
    }

    return $categoryCache[$key] = (int)$id;
};

$findFolder = function (int $categoryId, ?int $parentId, string $name) use ($pdo, &$folderCache): int {
    $name = drive_shorten($name, 150);
    $key = $categoryId . '|' . ($parentId ?? 0) . '|' . $name;

    if (isset($folderCache[$key])) {
        return $folderCache[$key];
    }

    if ($parentId === null) {
        $stmt = $pdo->prepare("SELECT id FROM folders WHERE category_id = ? AND parent_id IS NULL AND name = ? LIMIT 1");
        $stmt->execute([$categoryId, $name]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM folders WHERE category_id = ? AND parent_id = ? AND name = ? LIMIT 1");
        $stmt->execute([$categoryId, $parentId, $name]);
    }

    $id = $stmt->fetchColumn();

    if (!$id) {
        $stmt = $pdo->prepare("INSERT INTO folders (category_id, parent_id, name) VALUES (?, ?, ?)");
        $stmt->execute([$categoryId, $parentId, $name]);
        $id = (int)$pdo->lastInsertId();
    }

    return $folderCache[$key] = (int)$id;
};

$insertPost = $pdo->prepare("
    INSERT INTO posts
        (drive_id, drive_path, category_id, folder_id, title, description,
         content_type, file_path, original_filename, mime_type, file_size, is_published)
    VALUES
        (?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, 1)
");

$checkPost = $pdo->prepare("SELECT id FROM posts WHERE drive_id = ? LIMIT 1");

if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
    fwrite(STDERR, "Cannot create uploads directory.\n");
    exit(1);
}

$processed = 0;

foreach ($files as $file) {
    $driveId = (string)($file['id'] ?? '');
    $relative = str_replace('\\', '/', (string)($file['path'] ?? ''));

    if ($driveId === '' || $relative === '') {
        continue;
    }

    $isPdf = (bool)preg_match('/\.pdf$/i', $relative);

    $parts = array_values(array_filter(explode('/', $relative), static fn($p) => $p !== ''));

    if (count($parts) < 2 || !isset($categoryMap[$parts[0]])) {
        continue;
    }

    if ($hasDownloadLog && !isset($completed[$driveId])) {
        $stats['missing']++;
        continue;
    }

    $source = $isPdf
        ? $pdfDir . DIRECTORY_SEPARATOR . $driveId . '.pdf'
        : $otherDir . DIRECTORY_SEPARATOR . $driveId . '.bin';

    if (!is_file($source) || ($isPdf && filesize($source) < 1024)) {
        $stats['missing']++;
        continue;
    }

    $fileName = basename($relative);
    $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $extension = preg_replace('/[^a-z0-9]/', '', $extension) ?: 'bin';

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($source) ?: 'application/octet-stream';

    if ($isPdf) {
        if ($mime !== 'application/pdf') {
            $stats['missing']++;
            continue;
        }
    } elseif ($mime === 'text/html' && $extension === 'bin') {
        // صفحة خطأ من Google بدل الملف المطلوب (محفوظة باسم .bin).
        $stats['missing']++;
        continue;
    }

    $checkPost->execute([$driveId]);
    if ($checkPost->fetchColumn()) {
        $stats['skipped']++;
        continue;
    }

    $top = array_shift($parts);
    $fileName = array_pop($parts);
    $meta = $categoryMap[$top];
    $title = drive_shorten(pathinfo($fileName, PATHINFO_FILENAME), 200);
    $originalName = drive_shorten($fileName, 255);
    $contentType = drive_detect_type($relative);
    $typeStats[$contentType] = ($typeStats[$contentType] ?? 0) + 1;

    if ($dryRun) {
        echo "  [dry] {$meta['name']} / " . implode(' / ', $parts) . " / {$title} ({$extension})\n";
        $stats['imported']++;
        $processed++;
        if ($limit > 0 && $processed >= $limit) {
            break;
        }
        continue;
    }

    try {
        $categoryId = $findCategory($meta['name'], $meta['track']);

        $parentId = null;
        foreach ($parts as $folderName) {
            $parentId = $findFolder($categoryId, $parentId, $folderName);
        }

        $newName = sha1($driveId) . '.' . $extension;
        $destination = $uploadDir . DIRECTORY_SEPARATOR . $newName;

        if (!is_file($destination) || filesize($destination) !== filesize($source)) {
            if (!copy($source, $destination)) {
                throw new RuntimeException('copy failed');
            }
        }

        $size = filesize($destination);

        $insertPost->execute([
            $driveId,
            $relative,
            $categoryId,
            $parentId,
            $title,
            $contentType,
            'uploads/' . $newName,
            $originalName,
            $mime,
            $size,
        ]);

        $stats['imported']++;
    } catch (Throwable $e) {
        $stats['failed']++;
        fwrite(STDERR, "FAILED {$relative}: {$e->getMessage()}\n");
    }

    $processed++;

    if ($processed % 25 === 0) {
        echo "  ... {$processed} (imported={$stats['imported']}, skipped={$stats['skipped']}, missing={$stats['missing']}, failed={$stats['failed']})\n";
    }

    if ($limit > 0 && $processed >= $limit) {
        break;
    }
}

echo "\n";
echo "IMPORTED: {$stats['imported']}\n";
echo "SKIPPED (already in DB): {$stats['skipped']}\n";
echo "MISSING (not downloaded yet): {$stats['missing']}\n";
echo "FAILED: {$stats['failed']}\n";

if ($typeStats) {
    echo "BY TYPE: ";
    foreach ($typeStats as $type => $count) {
        echo "{$type}={$count} ";
    }
    echo "\n";
}

if ($dryRun) {
    echo "DRY RUN — no database or file changes.\n";
}
