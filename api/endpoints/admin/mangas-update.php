<?php
// PUT /api/admin/mangas/:id - Update manga
require_once __DIR__ . '/../../lib/chapter-images.php';

try {
    $db = getDB();
    ensureChapterCoverColumn($db);
    $b = getJsonBody();
    $id = $_ROUTE_PARAMS['id'];

    $db->beginTransaction();

    $stmt = $db->prepare(
        'UPDATE mangas SET title=?, description=?, cover_image_url=?, category=?,
         views=?, tier=?, demographic=?, format=?, style=?, primary_author_id=?
         WHERE id=?'
    );
    $stmt->execute([
        $b['title'] ?? '',
        $b['description'] ?? '',
        $b['coverImageUrl'] ?? '',
        $b['category'] ?? 'ULTRA',
        $b['views'] ?? 0,
        $b['tier'] ?? 'PRIME',
        $b['demographic'] ?? '',
        $b['format'] ?? '',
        $b['style'] ?? '',
        $b['author']['id'] ?? null,
        $id
    ]);

    // Update authors
    if (isset($b['authors']) && is_array($b['authors'])) {
        $db->prepare('DELETE FROM manga_authors WHERE manga_id = ?')->execute([$id]);
        foreach ($b['authors'] as $a) {
            $db->prepare('INSERT IGNORE INTO authors (id, name, image_url, description) VALUES (?, ?, ?, ?)')
                ->execute([$a['id'], $a['name'], $a['imageUrl'] ?? '', $a['description'] ?? '']);
            $db->prepare('INSERT INTO manga_authors (manga_id, author_id) VALUES (?, ?)')
                ->execute([$id, $a['id']]);
        }
    }

    // Update tags
    if (isset($b['tags']) && is_array($b['tags'])) {
        $db->prepare('DELETE FROM manga_tags WHERE manga_id = ?')->execute([$id]);
        foreach ($b['tags'] as $tag) {
            $db->prepare('INSERT INTO manga_tags (manga_id, tag) VALUES (?, ?)')
                ->execute([$id, $tag]);
        }
    }

    // Update chapters (includes optional cover_image_url)
    if (isset($b['chapters']) && is_array($b['chapters'])) {
        $db->prepare('DELETE FROM chapters WHERE manga_id = ?')->execute([$id]);
        $stmtCh = $db->prepare(
            'INSERT INTO chapters (id, manga_id, title, chapter_no, date, views, cover_image_url)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($b['chapters'] as $c) {
            $stmtCh->execute([
                $c['id'],
                $id,
                $c['title'] ?? '',
                $c['chapterNo'] ?? 0,
                $c['date'] ?? null,
                $c['views'] ?? 0,
                $c['coverImageUrl'] ?? null,
            ]);
        }
    }

    $db->commit();

    $stmt = $db->prepare('SELECT * FROM mangas WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        jsonError('Not found', 404);
    }
    jsonResponse(loadMangaFull($row));
} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    jsonError($e->getMessage());
}
