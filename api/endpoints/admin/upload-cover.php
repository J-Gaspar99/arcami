<?php
// POST /api/admin/upload/cover - Upload cover / author / notification image
try {
    if (empty($_FILES['cover'])) {
        jsonError('No file uploaded (field name must be "cover")', 400);
    }

    $file = $_FILES['cover'];

    if (!isset($file['error']) || is_array($file['error'])) {
        jsonError('Invalid upload parameters', 400);
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            jsonError('File is too large for server limits', 400);
            break;
        case UPLOAD_ERR_NO_FILE:
            jsonError('No file uploaded', 400);
            break;
        default:
            jsonError('Upload error code: ' . $file['error'], 400);
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        jsonError('Invalid uploaded file', 400);
    }

    $folder = UPLOAD_DIR . '/covers';

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true) && !is_dir(UPLOAD_DIR)) {
        jsonError('Cannot create uploads directory. Set permissions on /uploads to 755 or 775.');
    }

    if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
        jsonError('Cannot create uploads/covers directory. Set permissions to 755 or 775.');
    }

    if (!is_writable($folder)) {
        jsonError('uploads/covers is not writable. Set folder permissions to 755 or 775.');
    }

    $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '', basename($file['name']));
    if ($safeName === '' || $safeName === '.' || $safeName === '..') {
        $safeName = 'image.jpg';
    }

    $filename = round(microtime(true) * 1000) . '_' . $safeName;
    $destination = $folder . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        jsonError('Failed to save uploaded file to disk');
    }

    @chmod($destination, 0644);

    $coverUrl = '/uploads/covers/' . $filename;
    jsonResponse(['coverUrl' => $coverUrl]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
