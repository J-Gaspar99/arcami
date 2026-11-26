<?php
// GET /api/read/:mangaId/:chapterId/:type
try {
    $mangaId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$_ROUTE_PARAMS['mangaId']);
    $chapterId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$_ROUTE_PARAMS['chapterId']);
    $type = $_ROUTE_PARAMS['type'];

    if (!in_array($type, ['pages', 'frames'], true)) {
        jsonError("Type must be 'pages' or 'frames'", 400);
    }

    $folder = UPLOAD_DIR . '/' . $mangaId . '/' . $chapterId . '/' . $type;

    if (!is_dir($folder)) {
        jsonResponse(['images' => []]);
    }

    $files = scandir($folder) ?: [];
    $images = [];
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') {
            continue;
        }
        if (preg_match('/\.(jpg|jpeg|png|gif|webp|avif|bmp)$/i', $file)) {
            // Plain path — do not urlencode basename (Hostinger serves literal filenames)
            $images[] = '/uploads/' . $mangaId . '/' . $chapterId . '/' . $type . '/' . $file;
        }
    }

    natcasesort($images);
    $images = array_values($images);

    jsonResponse(['images' => $images]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
