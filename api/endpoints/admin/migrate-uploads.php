<?php
// POST /api/admin/migrate-uploads - copy public uploads/ into persistent storage
try {
    requireAdmin();
    $result = migrateLegacyUploads(true);
    jsonResponse([
        'message' => 'Upload migration finished',
        'uploadDir' => UPLOAD_DIR,
        'legacyDir' => UPLOAD_LEGACY_DIR,
        'persistent' => UPLOAD_DIR !== UPLOAD_LEGACY_DIR,
        'filesCopied' => $result['migrated'],
        'skipped' => $result['skipped'],
    ]);
} catch (Exception $e) {
    jsonError($e->getMessage());
}
