<?php
// ==========================================
// ARCAMI API - Database Configuration
// ==========================================

// CORS Headers - dozvoljava pozive sa bilo kog domena
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS, PATCH');
header('Access-Control-Allow-Headers: Content-Type, X-Admin-Password, X-HTTP-Method-Override');
header('Content-Type: application/json; charset=utf-8');

// Preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Database credentials (Hostinger)
// PHP on same Hostinger account should use localhost (not remote srv*.hstgr.io)
define('DB_HOST', 'localhost');
define('DB_USER', 'u209491212_arcami');
define('DB_PASS', 'o6~QS:NX');
define('DB_NAME', 'u209491212_arcami');
define('DB_PORT', 3306);

// Admin password
define('ADMIN_PASSWORD', 'ArcamiAdmin2026');

// Upload directory (relativno od document root-a)
define('UPLOAD_DIR', __DIR__ . '/../uploads');

/**
 * Get PDO database connection
 */
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
            exit;
        }
    }
    return $pdo;
}

/**
 * Send JSON response
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Send error response
 */
function jsonError($message, $statusCode = 500) {
    http_response_code($statusCode);
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Get JSON body from POST/PUT request
 */
function getJsonBody() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return $data ?: [];
}

/**
 * Request headers (works on Apache + CGI/FastCGI Hostinger)
 */
function getRequestHeaders() {
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (is_array($headers)) {
            return $headers;
        }
    }
    $headers = [];
    foreach ($_SERVER as $key => $value) {
        if (strpos($key, 'HTTP_') === 0) {
            $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
            $headers[$name] = $value;
        }
    }
    return $headers;
}

/**
 * Check admin authentication
 */
function requireAdmin() {
    $password = null;
    foreach (getRequestHeaders() as $key => $value) {
        if (strtolower($key) === 'x-admin-password') {
            $password = $value;
            break;
        }
    }
    // Fallback for some CGI setups
    if ($password === null && isset($_SERVER['HTTP_X_ADMIN_PASSWORD'])) {
        $password = $_SERVER['HTTP_X_ADMIN_PASSWORD'];
    }
    if ($password !== ADMIN_PASSWORD) {
        jsonError('Unauthorized: Admin access required.', 401);
    }
}

/**
 * Load full manga data with relations
 */
function loadMangaFull($mangaRow) {
    require_once __DIR__ . '/lib/chapter-images.php';
    $db = getDB();
    ensureChapterCoverColumn($db);
    $id = $mangaRow['id'];

    // Authors
    $stmt = $db->prepare('SELECT a.* FROM authors a JOIN manga_authors ma ON a.id = ma.author_id WHERE ma.manga_id = ?');
    $stmt->execute([$id]);
    $authors = $stmt->fetchAll();

    // Tags
    $stmt = $db->prepare('SELECT tag FROM manga_tags WHERE manga_id = ?');
    $stmt->execute([$id]);
    $tags = array_column($stmt->fetchAll(), 'tag');

    // Chapters
    $stmt = $db->prepare('SELECT * FROM chapters WHERE manga_id = ? ORDER BY chapter_no');
    $stmt->execute([$id]);
    $chapters = $stmt->fetchAll();

    // Primary author
    $primaryAuthor = null;
    if (!empty($mangaRow['primary_author_id'])) {
        $stmt = $db->prepare('SELECT * FROM authors WHERE id = ?');
        $stmt->execute([$mangaRow['primary_author_id']]);
        $pa = $stmt->fetch();
        if ($pa) {
            $primaryAuthor = [
                'id' => $pa['id'],
                'name' => $pa['name'],
                'imageUrl' => $pa['image_url'] ?? '',
                'description' => $pa['description'] ?? ''
            ];
        }
    }

    return [
        'id' => $mangaRow['id'],
        'title' => $mangaRow['title'],
        'description' => $mangaRow['description'] ?? '',
        'coverImageUrl' => $mangaRow['cover_image_url'] ?? '',
        'category' => $mangaRow['category'],
        'views' => (int)($mangaRow['views'] ?? 0),
        'tier' => $mangaRow['tier'] ?? 'PRIME',
        'demographic' => $mangaRow['demographic'] ?? '',
        'format' => $mangaRow['format'] ?? '',
        'style' => $mangaRow['style'] ?? '',
        'dateOfLastChapter' => $mangaRow['date_of_last_chapter'] ?? null,
        'author' => $primaryAuthor,
        'authors' => array_map(function($a) {
            return [
                'id' => $a['id'],
                'name' => $a['name'],
                'imageUrl' => $a['image_url'] ?? '',
                'description' => $a['description'] ?? ''
            ];
        }, $authors),
        'tags' => $tags,
        'chapters' => array_map(function($c) {
            return [
                'id' => $c['id'],
                'title' => $c['title'] ?? '',
                'chapterNo' => (int)$c['chapter_no'],
                'date' => $c['date'] ?? '',
                'views' => (int)($c['views'] ?? 0),
                'coverImageUrl' => $c['cover_image_url'] ?? '',
            ];
        }, $chapters),
    ];
}
