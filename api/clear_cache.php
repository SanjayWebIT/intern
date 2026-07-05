<?php
// api/clear_cache.php
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

if (!isLoggedIn() || ( !hasRole('admin') && !hasRole('instructor') )) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// In a simple PHP app, "clearing cache" often means:
// 1. Clearing OpCache (if exists)
if (function_exists('opcache_reset')) {
    opcache_reset();
}

// 2. We could clear some session flags if we used them for caching
// e.g. unset($_SESSION['cached_stats']);

// 3. Clear any real cache directories if they existed
// $cache_dir = __DIR__ . '/../cache'; ...

sleep(1); // Simulate some work to give feedback to the user

echo json_encode(['success' => true, 'message' => 'System cache cleared successfully!']);
