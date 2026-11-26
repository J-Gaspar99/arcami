<?php
// PUT /api/admin/notifications/:id - Update notification
try {
    $db = getDB();
    $b = getJsonBody();
    $id = $_ROUTE_PARAMS['id'];

    $stmt = $db->prepare('UPDATE notifications SET title=?, description=?, image_url=?, link=? WHERE id=?');
    $stmt->execute([
        $b['title'] ?? '',
        $b['description'] ?? '',
        $b['imageUrl'] ?? '',
        $b['link'] ?? '',
        $id
    ]);

    jsonResponse([
        'id' => $id,
        'title' => $b['title'] ?? '',
        'description' => $b['description'] ?? '',
        'imageUrl' => $b['imageUrl'] ?? '',
        'link' => $b['link'] ?? ''
    ]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
