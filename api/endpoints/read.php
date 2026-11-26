<?php
// GET /api/read/:mangaId/:chapterId/:type
try {
    $mangaId = $_ROUTE_PARAMS['mangaId'];
    $chapterId = $_ROUTE_PARAMS['chapterId'];
    $type = $_ROUTE_PARAMS['type'];

    if (!in_array($type, ['pages', 'frames'])) {
        jsonError("Type must be 'pages' or 'frames'", 400);
    }

    $folder = UPLOAD_DIR . '/' . $mangaId . '/' . $chapterId . '/' . $type;

    if (!is_dir($folder)) {
        jsonResponse(['images' => []]);
    }

    $files = scandir($folder);
    $images = [];
    foreach ($files as $file) {
        if (preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $file)) {
            $images[] = '/uploads/' . $mangaId . '/' . $chapterId . '/' . $type . '/' . $file;
        }
    }
    // Sort naturally so page order is correct
    sort($images, SORT_NATURAL);
    jsonResponse(['images' => $images]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
