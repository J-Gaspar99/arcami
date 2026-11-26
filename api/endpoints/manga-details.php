<?php
// GET /api/manga-details?id=xxx
try {
    $id = $_GET['id'] ?? '';
    if (empty($id)) {
        jsonError('Missing id parameter', 400);
    }
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM mangas WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        jsonError('Manga not found', 404);
    }
    $manga = loadMangaFull($row);
    jsonResponse($manga);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
