<?php
require_once __DIR__ . '/includes/config.php';

http_response_code(404);
$pageTitle   = 'Page Not Found';
$extraHead   = '<meta name="robots" content="noindex">';
$currentPage = '';
require __DIR__ . '/includes/header.php';
?>

<section class="error-page text-center">
  <div class="container">
    <div class="error-code">404</div>
    <h1 class="h2 mb-3">Page not found</h1>
    <p class="text-muted mb-4">The page you are looking for does not exist or has been moved.</p>
    <a href="<?= BASE_URL ?>/index.php" class="btn btn-brand me-2">Back to Home</a>
    <a href="<?= BASE_URL ?>/contact.php" class="btn btn-outline-brand">Contact Us</a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>