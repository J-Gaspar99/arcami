<?php
// POST /api/admin/authors - Create author
try {
    $db = getDB();
    $b = getJsonBody();
    $name = trim((string)($b['name'] ?? ''));
    if ($name === '') {
        jsonError('Author name is required', 400);
    }

    $id = (string)round(microtime(true) * 1000);
    $imageUrl = (string)($b['imageUrl'] ?? '');
    $description = (string)($b['description'] ?? '');

    $stmt = $db->prepare('INSERT INTO authors (id, name, image_url, description) VALUES (?, ?, ?, ?)');
    $stmt->execute([$id, $name, $imageUrl, $description]);

    jsonResponse([
        'id' => $id,
        'name' => $name,
        'imageUrl' => $imageUrl,
        'description' => $description
    ]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
