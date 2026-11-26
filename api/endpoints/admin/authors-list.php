<?php
// GET /api/admin/authors
try {
    $db = getDB();
    $stmt = $db->query('SELECT * FROM authors');
    $rows = $stmt->fetchAll();
    $result = array_map(function($a) {
        return [
            'id' => $a['id'],
            'name' => $a['name'],
            'imageUrl' => $a['image_url'] ?? '',
            'description' => $a['description'] ?? ''
        ];
    }, $rows);
    jsonResponse($result);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
