<?php
// DELETE /api/admin/notifications/:id
try {
    $db = getDB();
    $id = $_ROUTE_PARAMS['id'];
    $db->prepare('DELETE FROM notifications WHERE id = ?')->execute([$id]);
    jsonResponse(['success' => true]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
