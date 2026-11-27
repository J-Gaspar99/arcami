<?php
// Helpers for chapter page/frame image folders + order.json

function chapterImageFolder($mangaId, $chapterId, $type) {
    return UPLOAD_DIR . '/' . $mangaId . '/' . $chapterId . '/' . $type;
}

function chapterOrderPath($mangaId, $chapterId, $type) {
    return chapterImageFolder($mangaId, $chapterId, $type) . '/order.json';
}

function listChapterImageFiles($mangaId, $chapterId, $type) {
    $folder = chapterImageFolder($mangaId, $chapterId, $type);
    if (!is_dir($folder)) {
        return [];
    }

    $files = [];
    foreach (scandir($folder) ?: [] as $file) {
        if ($file === '.' || $file === '..' || $file === 'order.json') {
            continue;
        }
        if (preg_match('/\.(jpg|jpeg|png|gif|webp|avif|bmp)$/i', $file)) {
            $files[] = $file;
        }
    }

    $orderFile = chapterOrderPath($mangaId, $chapterId, $type);
    if (is_file($orderFile)) {
        $ordered = json_decode(@file_get_contents($orderFile), true);
        if (is_array($ordered) && count($ordered) > 0) {
            $ordered = array_values(array_filter($ordered, function ($name) use ($files) {
                return in_array($name, $files, true);
            }));
            $remaining = array_values(array_diff($files, $ordered));
            natcasesort($remaining);
            return array_merge($ordered, array_values($remaining));
        }
    }

    natcasesort($files);
    return array_values($files);
}

function chapterImageUrls($mangaId, $chapterId, $type) {
    $urls = [];
    foreach (listChapterImageFiles($mangaId, $chapterId, $type) as $file) {
        $urls[] = '/uploads/' . $mangaId . '/' . $chapterId . '/' . $type . '/' . $file;
    }
    return $urls;
}

function saveChapterImageOrder($mangaId, $chapterId, $type, array $filenames) {
    $folder = chapterImageFolder($mangaId, $chapterId, $type);
    if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
        return false;
    }
    $existing = listChapterImageFiles($mangaId, $chapterId, $type);
    $clean = [];
    foreach ($filenames as $name) {
        $name = basename((string)$name);
        if (in_array($name, $existing, true) || is_file($folder . '/' . $name)) {
            $clean[] = $name;
        }
    }
    // append any existing not listed
    foreach ($existing as $name) {
        if (!in_array($name, $clean, true)) {
            $clean[] = $name;
        }
    }
    return file_put_contents(
        chapterOrderPath($mangaId, $chapterId, $type),
        json_encode(array_values($clean), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
    ) !== false;
}

function ensureChapterCoverColumn(PDO $db) {
    static $done = false;
    if ($done) {
        return;
    }
    try {
        $cols = $db->query("SHOW COLUMNS FROM chapters LIKE 'cover_image_url'")->fetchAll();
        if (!$cols) {
            $db->exec('ALTER TABLE chapters ADD COLUMN cover_image_url TEXT NULL');
        }
    } catch (Exception $e) {
        // ignore if no permission; insert will fail visibly
    }
    $done = true;
}
