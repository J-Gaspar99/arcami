<?php
// Serve files from persistent UPLOAD_DIR (outside public_html)
// URL: /uploads/...  ->  api/serve-upload.php?f=...

define('ARCAMI_SKIP_JSON_HEADERS', true);
require_once __DIR__ . '/config.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$rel = isset($_GET['f']) ? (string)$_GET['f'] : '';
$rel = str_replace('\\', '/', $rel);
$rel = ltrim($rel, '/');

if ($rel === '' || strpos($rel, '..') !== false) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Bad path';
    exit;
}

$bases = [UPLOAD_DIR];
if (UPLOAD_DIR !== UPLOAD_LEGACY_DIR) {
    $bases[] = UPLOAD_LEGACY_DIR;
}

$file = null;
foreach ($bases as $base) {
    $realBase = realpath($base);
    if ($realBase === false) {
        continue;
    }
    $candidate = $realBase . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    $realFile = realpath($candidate);
    if ($realFile !== false && is_file($realFile) && strpos($realFile, $realBase . DIRECTORY_SEPARATOR) === 0) {
        $file = $realFile;
        break;
    }
}

if ($file === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not found';
    exit;
}

$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$types = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    'avif' => 'image/avif',
    'bmp' => 'image/bmp',
    'json' => 'application/json',
];

header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('Content-Length: ' . filesize($file));
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');
readfile($file);
exit;
