<?php
// POST /api/upload/:mangaId/:chapterId/:type - Upload chapter images
try {
    $mangaId = $_ROUTE_PARAMS['mangaId'];
    $chapterId = $_ROUTE_PARAMS['chapterId'];
    $type = $_ROUTE_PARAMS['type'];

    if (!in_array($type, ['pages', 'frames'])) {
        jsonError("Type must be 'pages' or 'frames'", 400);
    }

    $folder = UPLOAD_DIR . '/' . $mangaId . '/' . $chapterId . '/' . $type;
    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }

    if (empty($_FILES['images'])) {
        jsonError('No files uploaded', 400);
    }

    $uploadedFiles = [];
    $files = $_FILES['images'];

    // Handle both single and multiple files
    if (is_array($files['name'])) {
        for ($i = 0; $i < count($files['name']); $i++) {
            $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $files['name'][$i]);
            $dest = $folder . '/' . $filename;
            if (move_uploaded_file($files['tmp_name'][$i], $dest)) {
                $uploadedFiles[] = $filename;
            }
        }
    } else {
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $files['name']);
        $dest = $folder . '/' . $filename;
        if (move_uploaded_file($files['tmp_name'], $dest)) {
            $uploadedFiles[] = $filename;
        }
    }

    jsonResponse([
        'message' => 'Fajlovi uspesno uploadovani',
        'mangaId' => $mangaId,
        'chapterId' => $chapterId,
        'type' => $type,
        'files' => $uploadedFiles
    ]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
