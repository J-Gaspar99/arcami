<?php
// POST /api/upload/:mangaId/:chapterId/:type - Upload chapter images
try {
    requireAdmin();

    $mangaId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$_ROUTE_PARAMS['mangaId']);
    $chapterId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$_ROUTE_PARAMS['chapterId']);
    $type = $_ROUTE_PARAMS['type'];

    if (!in_array($type, ['pages', 'frames'], true)) {
        jsonError("Type must be 'pages' or 'frames'", 400);
    }

    if ($mangaId === '' || $chapterId === '') {
        jsonError('Invalid mangaId or chapterId', 400);
    }

    $folder = UPLOAD_DIR . '/' . $mangaId . '/' . $chapterId . '/' . $type;
    if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
        jsonError('Cannot create upload folder. Set permissions on /uploads to 755 or 775.');
    }
    if (!is_writable($folder)) {
        jsonError('Upload folder is not writable. Set permissions on /uploads to 755 or 775.');
    }

    // Accept both "images" and "images[]"
    $files = null;
    if (!empty($_FILES['images'])) {
        $files = $_FILES['images'];
    } elseif (!empty($_FILES['images[]'])) {
        $files = $_FILES['images[]'];
    }

    if (!$files) {
        jsonError('No files uploaded (field name must be images or images[])', 400);
    }

    $uploadedFiles = [];
    $errors = [];

    $saveOne = function ($tmpName, $originalName, $errorCode) use ($folder, &$uploadedFiles, &$errors) {
        if ($errorCode !== UPLOAD_ERR_OK) {
            $errors[] = $originalName . ' (upload error ' . $errorCode . ')';
            return;
        }
        if (!is_uploaded_file($tmpName)) {
            $errors[] = $originalName . ' (invalid upload)';
            return;
        }

        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '', basename($originalName));
        if ($safeName === '' || $safeName === '.' || $safeName === '..') {
            $ext = pathinfo($originalName, PATHINFO_EXTENSION);
            $safeName = 'image_' . round(microtime(true) * 1000) . ($ext ? '.' . preg_replace('/[^a-zA-Z0-9]/', '', $ext) : '.jpg');
        }

        // Avoid overwrite collisions
        $dest = $folder . '/' . $safeName;
        if (file_exists($dest)) {
            $safeName = round(microtime(true) * 1000) . '_' . $safeName;
            $dest = $folder . '/' . $safeName;
        }

        if (!move_uploaded_file($tmpName, $dest)) {
            $errors[] = $originalName . ' (failed to save)';
            return;
        }
        @chmod($dest, 0644);
        $uploadedFiles[] = $safeName;
    };

    if (is_array($files['name'])) {
        for ($i = 0; $i < count($files['name']); $i++) {
            $saveOne($files['tmp_name'][$i], $files['name'][$i], $files['error'][$i]);
        }
    } else {
        $saveOne($files['tmp_name'], $files['name'], $files['error']);
    }

    if (count($uploadedFiles) === 0) {
        jsonError('No files were saved. ' . implode('; ', $errors), 400);
    }

    jsonResponse([
        'message' => 'Fajlovi uspesno uploadovani',
        'mangaId' => $mangaId,
        'chapterId' => $chapterId,
        'type' => $type,
        'files' => $uploadedFiles,
        'errors' => $errors,
    ]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
