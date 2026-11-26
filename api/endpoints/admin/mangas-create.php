<?php
// POST /api/admin/mangas - Create new manga
try {
    $db = getDB();
    $b = getJsonBody();
    $id = (string)round(microtime(true) * 1000);

    $db->beginTransaction();

    $stmt = $db->prepare(
        'INSERT INTO mangas (id, title, description, cover_image_url, category, views, tier, demographic, format, style, primary_author_id)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $id,
        $b['title'] ?? '',
        $b['description'] ?? '',
        $b['coverImageUrl'] ?? '',
        $b['category'] ?? 'ULTRA',
        $b['views'] ?? 0,
        $b['tier'] ?? 'PRIME',
        $b['demographic'] ?? '',
        $b['format'] ?? '',
        $b['style'] ?? '',
        $b['author']['id'] ?? null
    ]);

    // Authors
    if (!empty($b['authors']) && is_array($b['authors'])) {
        foreach ($b['authors'] as $a) {
            $stmt = $db->prepare('INSERT IGNORE INTO authors (id, name, image_url, description) VALUES (?, ?, ?, ?)');
            $stmt->execute([$a['id'], $a['name'], $a['imageUrl'] ?? '', $a['description'] ?? '']);
            $stmt = $db->prepare('INSERT IGNORE INTO manga_authors (manga_id, author_id) VALUES (?, ?)');
            $stmt->execute([$id, $a['id']]);
        }
    }

    // Tags
    if (!empty($b['tags']) && is_array($b['tags'])) {
        foreach ($b['tags'] as $tag) {
            $stmt = $db->prepare('INSERT IGNORE INTO manga_tags (manga_id, tag) VALUES (?, ?)');
            $stmt->execute([$id, $tag]);
        }
    }

    $db->commit();

    $stmt = $db->prepare('SELECT * FROM mangas WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    jsonResponse(loadMangaFull($row));
} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    jsonError($e->getMessage());
}
