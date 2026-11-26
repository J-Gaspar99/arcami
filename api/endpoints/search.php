<?php
// GET /api/search?query=xxx
try {
    $query = '%' . ($_GET['query'] ?? '') . '%';
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM mangas WHERE title LIKE ?');
    $stmt->execute([$query]);
    $rows = $stmt->fetchAll();
    $mangas = array_map('loadMangaFull', $rows);
    jsonResponse($mangas);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
