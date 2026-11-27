<?php
// POST /api/upload/:mangaId/:chapterId/:type - Upload chapter images (multiple)
// Compatible with input name="images[]" (see multiple file upload forms)
require_once __DIR__ . '/../../lib/chapter-images.php';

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

    $folder = chapterImageFolder($mangaId, $chapterId, $type);
    if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
        jsonError('Cannot create upload folder. Set /uploads permissions to 755 or 775.');
    }
    if (!is_writable($folder)) {
        jsonError('Upload folder is not writable. Set /uploads permissions to 755 or 775.');
    }

    // Normalize $_FILES for images / images[]
    $files = null;
    if (!empty($_FILES['images'])) {
        $files = $_FILES['images'];
    } elseif (!empty($_FILES['images[]'])) {
        $files = $_FILES['images[]'];
    } else {
        foreach ($_FILES as $field) {
            if (is_array($field) && isset($field['tmp_name'])) {
                $files = $field;
                break;
            }
        }
    }

    if (!$files) {
        jsonError(
            'No files received. Use input name="images[]" with multiple. FILES=' .
            implode(',', array_keys($_FILES)),
            400
        );
    }

    // Flatten to list of file rows
    $rows = [];
    if (is_array($files['name'])) {
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            $rows[] = [
                'name' => $files['name'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i] ?? 0,
            ];
        }
    } else {
        $rows[] = [
            'name' => $files['name'],
            'tmp_name' => $files['tmp_name'],
            'error' => $files['error'],
            'size' => $files['size'] ?? 0,
        ];
    }

    $uploadedFiles = [];
    $errors = [];
    $existing = listChapterImageFiles($mangaId, $chapterId, $type);
    $seq = count($existing);

    foreach ($rows as $row) {
        $originalName = (string)$row['name'];
        $errorCode = (int)$row['error'];
        $tmpName = $row['tmp_name'];

        if ($errorCode !== UPLOAD_ERR_OK) {
            $map = [
                UPLOAD_ERR_INI_SIZE => 'too large (upload_max_filesize)',
                UPLOAD_ERR_FORM_SIZE => 'too large (form)',
                UPLOAD_ERR_PARTIAL => 'partial upload',
                UPLOAD_ERR_NO_FILE => 'no file',
            ];
            $errors[] = $originalName . ' (' . ($map[$errorCode] ?? ('error ' . $errorCode)) . ')';
            continue;
        }
        if (!is_uploaded_file($tmpName)) {
            $errors[] = $originalName . ' (invalid upload)';
            continue;
        }

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'bmp'], true)) {
            $errors[] = $originalName . ' (unsupported type)';
            continue;
        }

        $base = preg_replace('/[^a-zA-Z0-9._-]/', '', pathinfo($originalName, PATHINFO_FILENAME));
        if ($base === '') {
            $base = 'image';
        }
        $seq++;
        $safeName = sprintf('%03d_%s.%s', $seq, $base, $ext);
        $dest = $folder . '/' . $safeName;
        while (file_exists($dest)) {
            $seq++;
            $safeName = sprintf('%03d_%s_%d.%s', $seq, $base, $seq, $ext);
            $dest = $folder . '/' . $safeName;
        }

        if (!move_uploaded_file($tmpName, $dest)) {
            $errors[] = $originalName . ' (failed to save)';
            continue;
        }
        @chmod($dest, 0644);
        $uploadedFiles[] = $safeName;
        $existing[] = $safeName;
    }

    if (count($uploadedFiles) === 0) {
        jsonError('No files were saved. ' . implode('; ', $errors), 400);
    }

    saveChapterImageOrder($mangaId, $chapterId, $type, $existing);

    jsonResponse([
        'message' => 'Fajlovi uspesno uploadovani',
        'mangaId' => $mangaId,
        'chapterId' => $chapterId,
        'type' => $type,
        'files' => $uploadedFiles,
        'images' => chapterImageUrls($mangaId, $chapterId, $type),
        'errors' => $errors,
    ]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
