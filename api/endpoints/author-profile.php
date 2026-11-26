<?php
// GET /api/author-profile?name=xxx
try {
    $name = trim($_GET['name'] ?? '');
    if (empty($name)) {
        jsonResponse(['authorName' => '', 'mangas' => []]);
    }

    $db = getDB();

    // Get author metadata
    $stmt = $db->prepare('SELECT * FROM authors WHERE name = ?');
    $stmt->execute([$name]);
    $authorMeta = $stmt->fetch();

    // Get mangas by this author
    $stmt = $db->prepare(
        'SELECT DISTINCT m.* FROM mangas m
         JOIN manga_authors ma ON m.id = ma.manga_id
         JOIN authors a ON a.id = ma.author_id
         WHERE a.name = ?'
    );
    $stmt->execute([$name]);
    $mangaRows = $stmt->fetchAll();
    $mangas = array_map('loadMangaFull', $mangaRows);

    jsonResponse([
        'authorName' => $name,
        'mangas' => $mangas,
        'authorDescription' => $authorMeta['description'] ?? '',
        'authorImageUrl' => $authorMeta['image_url'] ?? '',
    ]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
