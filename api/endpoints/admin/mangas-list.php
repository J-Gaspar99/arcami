<?php
// GET /api/admin/mangas
try {
    $db = getDB();
    $stmt = $db->query('SELECT * FROM mangas');
    $rows = $stmt->fetchAll();
    $mangas = array_map('loadMangaFull', $rows);
    jsonResponse($mangas);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
