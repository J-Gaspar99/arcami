<?php
// GET /api/admin/notifications
try {
    $db = getDB();
    $stmt = $db->query('SELECT * FROM notifications ORDER BY date DESC');
    $rows = $stmt->fetchAll();
    $result = array_map(function($n) {
        return [
            'id' => $n['id'],
            'title' => $n['title'] ?? '',
            'description' => $n['description'] ?? '',
            'imageUrl' => $n['image_url'] ?? '',
            'link' => $n['link'] ?? '',
            'date' => $n['date'] ?? ''
        ];
    }, $rows);
    jsonResponse($result);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
