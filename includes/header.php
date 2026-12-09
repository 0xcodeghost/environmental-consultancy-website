<?php
require_once __DIR__ . '/config.php';

$pageTitle   = $pageTitle   ?? 'Home';
$pageDesc    = $pageDesc    ?? (setting('meta_description') ?: 'Environmental consultancy and sustainability solutions in Pakistan.');
$currentPage = $currentPage ?? '';
$canonical   = canonical_url();
$cssVersion  = @filemtime(__DIR__ . '/../assets/css/style.css') ?: 1;   // changes automatically when the file changes
$tbPhone     = setting('phone');
$tbEmail     = setting('email');
$tbSocial    = social_links();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <script>document.documentElement.classList.add('js');</script>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
  <meta name="description" content="<?= e($pageDesc) ?>">
    <?= favicon_links() ?>
  <link rel="canonical" href="<?= e($canonical) ?>">

  <?php if (empty($extraHead)): ?>
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= e(SITE_NAME) ?>">
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($pageDesc) ?>">
  <meta property="og:url" content="<?= e($canonical) ?>">
  <?php if (file_exists(__DIR__ . '/../assets/images/og-default.jpg')): ?>
  <meta property="og:image" content="<?= e(site_origin() . BASE_URL . '/assets/images/og-default.jpg') ?>">
  <?php endif; ?>
  <meta name="twitter:card" content="summary_large_image">
  <?php endif; ?>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/css/style.css?v=<?= (int) $cssVersion ?>" rel="stylesheet">
  <?= $extraHead ?? '' ?>
  <?php if (!empty($jsonLd)): ?>
  <script type="application/ld+json"><?= json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <?php endif; ?>
</head>
<body>

<a class="skip-link" href="#main">Skip to main content</a>

<?php if ($tbPhone || $tbEmail || $tbSocial): ?>
<div class="topbar d-none d-md-block">
  <div class="container d-flex justify-content-between align-items-center">
    <div>
      <?php if ($tbPhone): ?>
        <a href="<?= e(tel_href($tbPhone)) ?>"><i class="bi bi-telephone"></i> <?= e($tbPhone) ?></a>
      <?php endif; ?>
      <?php if ($tbEmail): ?>
        <a href="mailto:<?= e($tbEmail) ?>"><i class="bi bi-envelope"></i> <?= e($tbEmail) ?></a>
      <?php endif; ?>
    </div>
    <div>
      <?php foreach ($tbSocial as [$icon, $label, $url]): ?>
        <a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($label) ?>"><i class="bi <?= e($icon) ?>"></i></a>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<nav class="navbar navbar-expand-lg sticky-top site-navbar">
  <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/index.php">
  <?php $headerLogo = site_logo('logo.png', 'brand-logo', SITE_NAME); ?>
  <?php if ($headerLogo): ?>
    <?= $headerLogo ?>
    <span class="brand-text"><?= e(SITE_NAME) ?></span>
  <?php else: ?>
    <i class="bi bi-tree-fill"></i> <span class="brand-text"><?= e(SITE_NAME) ?></span>
  <?php endif; ?>
</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainMenu" aria-controls="mainMenu" aria-label="Toggle menu">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainMenu">
      <ul class="navbar-nav ms-auto align-items-lg-center">
        <li class="nav-item">
          <a class="nav-link <?= active('home', $currentPage) ?>" href="<?= BASE_URL ?>/index.php">Home</a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle <?= active('about', $currentPage) ?>" href="#" data-bs-toggle="dropdown" aria-expanded="false">About</a>
          <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="<?= BASE_URL ?>/about.php">About Us</a></li>
            <li><a class="dropdown-item" href="<?= BASE_URL ?>/team.php">Our Team</a></li>
            <li><a class="dropdown-item" href="<?= BASE_URL ?>/partners.php">Our Partners</a></li>
          </ul>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= active('services', $currentPage) ?>" href="<?= BASE_URL ?>/services.php">Services</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= active('projects', $currentPage) ?>" href="<?= BASE_URL ?>/projects.php">Projects</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= active('resources', $currentPage) ?>" href="<?= BASE_URL ?>/resources.php">Resources</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= active('blog', $currentPage) ?>" href="<?= BASE_URL ?>/blog.php">Blog</a>
        </li>
        <li class="nav-item ms-lg-3">
          <a class="btn btn-brand" href="<?= BASE_URL ?>/contact.php?type=consultation">Get a Consultation</a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<main id="main">