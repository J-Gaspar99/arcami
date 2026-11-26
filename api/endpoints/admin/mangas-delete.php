<?php
// DELETE /api/admin/mangas/:id
try {
    $db = getDB();
    $id = $_ROUTE_PARAMS['id'];
    $db->prepare('DELETE FROM mangas WHERE id = ?')->execute([$id]);
    jsonResponse(['success' => true]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
