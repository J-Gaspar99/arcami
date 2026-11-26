<?php
// POST /api/admin/upload/cover - Upload cover image
try {
    if (empty($_FILES['cover'])) {
        jsonError('No file uploaded', 400);
    }

    $file = $_FILES['cover'];
    $folder = UPLOAD_DIR . '/covers';

    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }

    $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
    $destination = $folder . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        jsonError('Failed to save uploaded file');
    }

    $coverUrl = '/uploads/covers/' . $filename;
    jsonResponse(['coverUrl' => $coverUrl]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
