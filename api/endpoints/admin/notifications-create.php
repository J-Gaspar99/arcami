<?php
// POST /api/admin/notifications - Create notification
try {
    $db = getDB();
    $b = getJsonBody();
    $id = (string)round(microtime(true) * 1000);
    $date = date('Y-m-d H:i:s');

    $stmt = $db->prepare('INSERT INTO notifications (id, title, description, image_url, link, date) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $id,
        $b['title'] ?? '',
        $b['description'] ?? '',
        $b['imageUrl'] ?? '',
        $b['link'] ?? '',
        $date
    ]);

    jsonResponse([
        'id' => $id,
        'title' => $b['title'] ?? '',
        'description' => $b['description'] ?? '',
        'imageUrl' => $b['imageUrl'] ?? '',
        'link' => $b['link'] ?? '',
        'date' => $date
    ]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
