<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT id, title, file_path FROM resources
     WHERE id = ? AND is_active = 1 AND file_path IS NOT NULL'
);
$stmt->execute([$id]);
$row = $stmt->fetch();

$full = $row ? realpath(__DIR__ . '/' . $row['file_path']) : false;
$base = realpath(__DIR__ . '/storage');

if (!$row || !$full || !$base || strpos($full, $base) !== 0 || !is_file($full)) {
    http_response_code(404);
    exit('File not found.');
}

$pdo->prepare('UPDATE resources SET download_count = download_count + 1 WHERE id = ?')->execute([$row['id']]);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . slugify($row['title']) . '.pdf"');
header('Content-Length: ' . filesize($full));
header('X-Content-Type-Options: nosniff');
readfile($full);
exit;