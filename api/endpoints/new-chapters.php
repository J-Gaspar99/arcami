<?php
// GET /api/new-chapters - Mangas sorted by latest chapter date
try {
    $db = getDB();
    $stmt = $db->query(
        'SELECT m.*, c.date AS last_chapter_date, c.chapter_no AS last_chapter_no
         FROM mangas m
         JOIN chapters c ON c.manga_id = m.id
         WHERE c.chapter_no = (SELECT MAX(c2.chapter_no) FROM chapters c2 WHERE c2.manga_id = m.id)
         ORDER BY c.date DESC'
    );
    $rows = $stmt->fetchAll();
    $results = [];
    foreach ($rows as $row) {
        $full = loadMangaFull($row);
        $full['date'] = $row['last_chapter_date'];
        $full['chapterNo'] = (int)$row['last_chapter_no'];
        $full['dateOfLastChapter'] = $row['last_chapter_date'];
        $results[] = $full;
    }
    jsonResponse($results);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
