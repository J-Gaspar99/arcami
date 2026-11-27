<?php
// DELETE/POST /api/admin/chapter-images/:mangaId/:chapterId/:type/delete
require_once __DIR__ . '/../../lib/chapter-images.php';

try {
    $mangaId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$_ROUTE_PARAMS['mangaId']);
    $chapterId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$_ROUTE_PARAMS['chapterId']);
    $type = $_ROUTE_PARAMS['type'];
    $body = getJsonBody();
    $name = basename((string)($body['name'] ?? ''));

    if (!in_array($type, ['pages', 'frames'], true)) {
        jsonError("Type must be 'pages' or 'frames'", 400);
    }
    if ($name === '' || $name === '.' || $name === '..') {
        jsonError('Invalid filename', 400);
    }

    $path = chapterImageFolder($mangaId, $chapterId, $type) . '/' . $name;
    if (is_file($path)) {
        @unlink($path);
    }

    $remaining = listChapterImageFiles($mangaId, $chapterId, $type);
    saveChapterImageOrder($mangaId, $chapterId, $type, $remaining);

    jsonResponse([
        'message' => 'Deleted',
        'images' => array_map(function ($file) use ($mangaId, $chapterId, $type) {
            return [
                'name' => $file,
                'url' => '/uploads/' . $mangaId . '/' . $chapterId . '/' . $type . '/' . $file,
            ];
        }, $remaining),
    ]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
