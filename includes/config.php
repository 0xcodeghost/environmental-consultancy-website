<?php
// "local" on your laptop, "production" on the live server
define('APP_ENV', 'local');

error_reporting(E_ALL);
if (APP_ENV === 'production') {
    ini_set('display_errors', '0');   // visitors never see error details
    ini_set('log_errors', '1');
} else {
    ini_set('display_errors', '1');
}

date_default_timezone_set('Asia/Karachi');

define('BASE_URL', '/environmental-consultancy');   // on a live domain root this becomes ''
define('SITE_URL', '');                              // live address, e.g. https://example.com (no slash at the end)

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/settings.php';

define('SITE_NAME', setting('company_name') ?: 'Company Name');

// Makes text safe before printing it in HTML (protects against XSS)
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Returns "active" for the current menu item
function active($page, $current) {
    return $page === $current ? 'active' : '';
}

// Shared helper functions: loaded here so every page always has them
require_once __DIR__ . '/functions.php';