<?php
// PUT/POST /api/admin/chapter-images/:mangaId/:chapterId/:type/reorder
require_once __DIR__ . '/../../lib/chapter-images.php';

try {
    $mangaId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$_ROUTE_PARAMS['mangaId']);
    $chapterId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$_ROUTE_PARAMS['chapterId']);
    $type = $_ROUTE_PARAMS['type'];
    $body = getJsonBody();

    if (!in_array($type, ['pages', 'frames'], true)) {
        jsonError("Type must be 'pages' or 'frames'", 400);
    }

    $order = $body['order'] ?? $body['files'] ?? [];
    if (!is_array($order)) {
        jsonError('order must be an array of filenames', 400);
    }

    if (!saveChapterImageOrder($mangaId, $chapterId, $type, $order)) {
        jsonError('Failed to save order');
    }

    $files = listChapterImageFiles($mangaId, $chapterId, $type);
    $images = [];
    foreach ($files as $file) {
        $images[] = [
            'name' => $file,
            'url' => '/uploads/' . $mangaId . '/' . $chapterId . '/' . $type . '/' . $file,
        ];
    }

    jsonResponse([
        'message' => 'Order saved',
        'images' => $images,
    ]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
