<?php
// POST /api/view/:mangaId/:chapterId - Increment views
try {
    $mangaId = $_ROUTE_PARAMS['mangaId'];
    $chapterId = $_ROUTE_PARAMS['chapterId'];

    $db = getDB();

    $db->prepare('UPDATE mangas SET views = views + 1 WHERE id = ?')->execute([$mangaId]);
    $db->prepare('UPDATE chapters SET views = views + 1 WHERE id = ? AND manga_id = ?')->execute([$chapterId, $mangaId]);

    $stmt = $db->prepare('SELECT views FROM mangas WHERE id = ?');
    $stmt->execute([$mangaId]);
    $manga = $stmt->fetch();

    $stmt = $db->prepare('SELECT views FROM chapters WHERE id = ?');
    $stmt->execute([$chapterId]);
    $chapter = $stmt->fetch();

    jsonResponse([
        'mangaViews' => (int)($manga['views'] ?? 0),
        'chapterViews' => (int)($chapter['views'] ?? 0)
    ]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
