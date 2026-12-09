<?php
require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/xml; charset=UTF-8');

$origin = site_origin() . BASE_URL;
$now    = date('Y-m-d H:i:s');
$urls   = [];

foreach (['/', '/about.php', '/services.php', '/projects.php', '/resources.php', '/blog.php', '/team.php', '/partners.php', '/contact.php'] as $path) {
    $urls[] = [$origin . $path, null];
}

foreach ($pdo->query('SELECT slug, updated_at FROM services WHERE is_active = 1') as $r) {
    $urls[] = [$origin . '/service.php?slug=' . urlencode($r['slug']), $r['updated_at']];
}
foreach ($pdo->query('SELECT slug, updated_at FROM projects WHERE is_active = 1') as $r) {
    $urls[] = [$origin . '/project.php?slug=' . urlencode($r['slug']), $r['updated_at']];
}

$stmt = $pdo->prepare("SELECT slug, updated_at FROM blog_posts WHERE status = 'published' AND published_at <= ?");
$stmt->execute([$now]);
foreach ($stmt as $r) {
    $urls[] = [$origin . '/blog-post.php?slug=' . urlencode($r['slug']), $r['updated_at']];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$loc, $updated]) {
    echo '  <url><loc>' . e($loc) . '</loc>';
    if ($updated) {
        echo '<lastmod>' . e(date('Y-m-d', strtotime($updated))) . '</lastmod>';
    }
    echo '</url>' . "\n";
}
echo '</urlset>';