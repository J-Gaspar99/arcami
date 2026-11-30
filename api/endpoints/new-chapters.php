<?php
// GET /api/new-chapters - Mangas sorted by latest chapter date (newest first)
try {
    $db = getDB();
    $stmt = $db->query(
        'SELECT m.*,
                lc.last_chapter_date,
                lc.last_chapter_no
         FROM mangas m
         INNER JOIN (
             SELECT c1.manga_id,
                    c1.date AS last_chapter_date,
                    c1.chapter_no AS last_chapter_no
             FROM chapters c1
             INNER JOIN (
                 SELECT manga_id,
                        MAX(date) AS max_date
                 FROM chapters
                 GROUP BY manga_id
             ) latest ON latest.manga_id = c1.manga_id AND latest.max_date = c1.date
             INNER JOIN (
                 SELECT manga_id, date, MAX(chapter_no) AS max_no
                 FROM chapters
                 GROUP BY manga_id, date
             ) pick ON pick.manga_id = c1.manga_id
                    AND pick.date = c1.date
                    AND pick.max_no = c1.chapter_no
         ) lc ON lc.manga_id = m.id
         ORDER BY lc.last_chapter_date DESC, m.id DESC'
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
