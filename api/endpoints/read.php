<?php
// GET /api/read/:mangaId/:chapterId/:type
require_once __DIR__ . '/../lib/chapter-images.php';

try {
    $mangaId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$_ROUTE_PARAMS['mangaId']);
    $chapterId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$_ROUTE_PARAMS['chapterId']);
    $type = $_ROUTE_PARAMS['type'];

    if (!in_array($type, ['pages', 'frames'], true)) {
        jsonError("Type must be 'pages' or 'frames'", 400);
    }

    jsonResponse([
        'images' => chapterImageUrls($mangaId, $chapterId, $type),
    ]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
