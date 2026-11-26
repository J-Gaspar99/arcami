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
        jsonError('Cannot create upload folder. Set permissions on /uploads to 755 or 775. Path: ' . $folder);
    }
    if (!is_writable($folder)) {
        jsonError('Upload folder is not writable. Set permissions on /uploads to 755 or 775.');
    }

    // Accept images / images[] / any uploaded file field
    $files = null;
    if (!empty($_FILES['images'])) {
        $files = $_FILES['images'];
    } elseif (!empty($_FILES['images[]'])) {
        $files = $_FILES['images[]'];
    } else {
        foreach ($_FILES as $field) {
            if (!empty($field) && isset($field['tmp_name'])) {
                $files = $field;
                break;
            }
        }
    }

    if (!$files) {
        jsonError(
            'No files received by PHP. Check post_max_size / upload_max_filesize. FILES keys: ' .
            implode(',', array_keys($_FILES)),
            400
        );
    }

    $uploadedFiles = [];
    $errors = [];

    $saveOne = function ($tmpName, $originalName, $errorCode) use ($folder, &$uploadedFiles, &$errors) {
        if ($errorCode !== UPLOAD_ERR_OK) {
            $map = [
                UPLOAD_ERR_INI_SIZE => 'file too large (php.ini)',
                UPLOAD_ERR_FORM_SIZE => 'file too large (form)',
                UPLOAD_ERR_PARTIAL => 'partial upload',
                UPLOAD_ERR_NO_FILE => 'no file',
            ];
            $errors[] = $originalName . ' (' . ($map[$errorCode] ?? ('error ' . $errorCode)) . ')';
            return;
        }
        if (!is_uploaded_file($tmpName)) {
            $errors[] = $originalName . ' (invalid upload)';
            return;
        }

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'bmp'], true)) {
            $errors[] = $originalName . ' (unsupported type)';
            return;
        }

        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '', basename($originalName));
        if ($safeName === '' || $safeName === '.' || $safeName === '..') {
            $safeName = 'image_' . round(microtime(true) * 1000) . '.' . $ext;
        }

        $dest = $folder . '/' . $safeName;
        if (file_exists($dest)) {
            $safeName = round(microtime(true) * 1000) . '_' . $safeName;
            $dest = $folder . '/' . $safeName;
        }

        if (!move_uploaded_file($tmpName, $dest)) {
            $errors[] = $originalName . ' (failed to save to disk)';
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
        'folder' => '/uploads/' . $mangaId . '/' . $chapterId . '/' . $type,
        'files' => $uploadedFiles,
        'errors' => $errors,
    ]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
