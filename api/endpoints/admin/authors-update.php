<?php
// PUT /api/admin/authors/:id - Update author
try {
    $db = getDB();
    $b = getJsonBody();
    $id = $_ROUTE_PARAMS['id'];

    $stmt = $db->prepare('UPDATE authors SET name=?, image_url=?, description=? WHERE id=?');
    $stmt->execute([$b['name'] ?? '', $b['imageUrl'] ?? '', $b['description'] ?? '', $id]);

    jsonResponse([
        'id' => $id,
        'name' => $b['name'] ?? '',
        'imageUrl' => $b['imageUrl'] ?? '',
        'description' => $b['description'] ?? ''
    ]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
