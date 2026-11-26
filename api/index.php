<?php
// ==========================================
// ARCAMI API - Main Router
// ==========================================
// All /api/* requests are routed here via .htaccess

require_once __DIR__ . '/config.php';

// Parse the request URI to determine the endpoint
$requestUri = $_SERVER['REQUEST_URI'];
$basePath = '/api';

// Remove query string from URI for routing
$path = parse_url($requestUri, PHP_URL_PATH);

// Remove the /api prefix
if (strpos($path, $basePath) === 0) {
    $path = substr($path, strlen($basePath));
}
// Clean up
$path = '/' . trim($path, '/');
$method = $_SERVER['REQUEST_METHOD'];

// ==========================================
// ROUTE MATCHING
// ==========================================

// Public routes
if ($path === '/trending' && $method === 'GET') {
    require __DIR__ . '/endpoints/trending.php';
}
elseif ($path === '/new-chapters' && $method === 'GET') {
    require __DIR__ . '/endpoints/new-chapters.php';
}
elseif ($path === '/manga-details' && $method === 'GET') {
    require __DIR__ . '/endpoints/manga-details.php';
}
elseif ($path === '/search' && $method === 'GET') {
    require __DIR__ . '/endpoints/search.php';
}
elseif ($path === '/notifications' && $method === 'GET') {
    require __DIR__ . '/endpoints/notifications.php';
}
elseif ($path === '/author-profile' && $method === 'GET') {
    require __DIR__ . '/endpoints/author-profile.php';
}
elseif (preg_match('#^/read/([^/]+)/([^/]+)/(pages|frames)$#', $path, $m) && $method === 'GET') {
    $_ROUTE_PARAMS = ['mangaId' => $m[1], 'chapterId' => $m[2], 'type' => $m[3]];
    require __DIR__ . '/endpoints/read.php';
}
elseif (preg_match('#^/view/([^/]+)/([^/]+)$#', $path, $m) && $method === 'POST') {
    $_ROUTE_PARAMS = ['mangaId' => $m[1], 'chapterId' => $m[2]];
    require __DIR__ . '/endpoints/view.php';
}
// Admin routes (all require auth)
elseif ($path === '/admin/mangas' && $method === 'GET') {
    requireAdmin();
    require __DIR__ . '/endpoints/admin/mangas-list.php';
}
elseif ($path === '/admin/mangas' && $method === 'POST') {
    requireAdmin();
    require __DIR__ . '/endpoints/admin/mangas-create.php';
}
elseif (preg_match('#^/admin/mangas/([^/]+)$#', $path, $m) && $method === 'PUT') {
    requireAdmin();
    $_ROUTE_PARAMS = ['id' => $m[1]];
    require __DIR__ . '/endpoints/admin/mangas-update.php';
}
elseif (preg_match('#^/admin/mangas/([^/]+)$#', $path, $m) && $method === 'DELETE') {
    requireAdmin();
    $_ROUTE_PARAMS = ['id' => $m[1]];
    require __DIR__ . '/endpoints/admin/mangas-delete.php';
}
elseif ($path === '/admin/authors' && $method === 'GET') {
    requireAdmin();
    require __DIR__ . '/endpoints/admin/authors-list.php';
}
elseif ($path === '/admin/authors' && $method === 'POST') {
    requireAdmin();
    require __DIR__ . '/endpoints/admin/authors-create.php';
}
elseif (preg_match('#^/admin/authors/([^/]+)$#', $path, $m) && $method === 'PUT') {
    requireAdmin();
    $_ROUTE_PARAMS = ['id' => $m[1]];
    require __DIR__ . '/endpoints/admin/authors-update.php';
}
elseif ($path === '/admin/notifications' && $method === 'GET') {
    requireAdmin();
    require __DIR__ . '/endpoints/admin/notifications-list.php';
}
elseif ($path === '/admin/notifications' && $method === 'POST') {
    requireAdmin();
    require __DIR__ . '/endpoints/admin/notifications-create.php';
}
elseif (preg_match('#^/admin/notifications/([^/]+)$#', $path, $m) && $method === 'PUT') {
    requireAdmin();
    $_ROUTE_PARAMS = ['id' => $m[1]];
    require __DIR__ . '/endpoints/admin/notifications-update.php';
}
elseif (preg_match('#^/admin/notifications/([^/]+)$#', $path, $m) && $method === 'DELETE') {
    requireAdmin();
    $_ROUTE_PARAMS = ['id' => $m[1]];
    require __DIR__ . '/endpoints/admin/notifications-delete.php';
}
elseif ($path === '/admin/upload/cover' && $method === 'POST') {
    requireAdmin();
    require __DIR__ . '/endpoints/admin/upload-cover.php';
}
elseif (preg_match('#^/upload/([^/]+)/([^/]+)/(pages|frames)$#', $path, $m) && $method === 'POST') {
    $_ROUTE_PARAMS = ['mangaId' => $m[1], 'chapterId' => $m[2], 'type' => $m[3]];
    require __DIR__ . '/endpoints/admin/upload-chapter.php';
}
else {
    jsonError('Endpoint not found: ' . $method . ' ' . $path, 404);
}
