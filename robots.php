<?php
require_once __DIR__ . '/includes/config.php';

header('Content-Type: text/plain; charset=UTF-8');

if (APP_ENV !== 'production') {
    // A test copy of the site must never appear in Google
    echo "User-agent: *\nDisallow: /\n";
    exit;
}

echo "User-agent: *\n";
echo 'Disallow: ' . BASE_URL . "/admin/\n";
echo 'Disallow: ' . BASE_URL . "/storage/\n";
echo 'Disallow: ' . BASE_URL . "/download.php\n";
echo "\n";
echo 'Sitemap: ' . site_origin() . BASE_URL . "/sitemap.xml\n";