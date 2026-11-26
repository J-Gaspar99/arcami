<?php
// GET /api/trending - Top 10 mangas by views
try {
    $db = getDB();
    $stmt = $db->query('SELECT * FROM mangas ORDER BY views DESC LIMIT 10');
    $rows = $stmt->fetchAll();
    $mangas = array_map('loadMangaFull', $rows);
    jsonResponse($mangas);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
