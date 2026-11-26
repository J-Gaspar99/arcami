<?php
// POST /api/admin/authors - Create author
try {
    $db = getDB();
    $b = getJsonBody();
    $id = (string)round(microtime(true) * 1000);

    $stmt = $db->prepare('INSERT INTO authors (id, name, image_url, description) VALUES (?, ?, ?, ?)');
    $stmt->execute([$id, $b['name'] ?? '', $b['imageUrl'] ?? '', $b['description'] ?? '']);

    jsonResponse([
        'id' => $id,
        'name' => $b['name'] ?? '',
        'imageUrl' => $b['imageUrl'] ?? '',
        'description' => $b['description'] ?? ''
    ]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
