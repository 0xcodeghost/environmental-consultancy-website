<?php
require_once __DIR__ . '/auth.php';
require_login();

$adminPageTitle = $adminPageTitle ?? 'Dashboard';
$adminCurrent   = $adminCurrent   ?? '';

// key => [label, icon, file]
$adminMenu = [
    'dashboard'    => ['Dashboard',    'bi-speedometer2',     'index.php'],
    'services'     => ['Services',     'bi-grid',             'services.php'],
    'projects'     => ['Projects',     'bi-briefcase',        'projects.php'],
    'team'         => ['Team',         'bi-people',           'team.php'],
    'partners'     => ['Partners',     'bi-patch-check',      'partners.php'],
    'testimonials' => ['Testimonials', 'bi-chat-quote',       'testimonials.php'],
    'blog'         => ['Blog',         'bi-journal-text',     'blog.php'],
    'resources'    => ['Resources',    'bi-file-earmark-pdf', 'resources.php'],
    'inquiries'    => ['Inquiries',    'bi-envelope',         'inquiries.php'],
    'settings'     => ['Settings',     'bi-gear',             'settings.php'],
];
$adminBrand = site_logo('logo.png', 'admin-logo', SITE_NAME);
if (!$adminBrand) {
    $adminBrand = (is_file(__DIR__ . '/../../assets/images/logo.png') ? '' : '<i class="bi bi-tree-fill"></i> ') . 'Admin Panel';
}

$newInquiries = 0;
try {
    $newInquiries = (int) $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();
} catch (PDOException $e) {
    // table not created yet
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($adminPageTitle) ?> | Admin | <?= e(SITE_NAME) ?></title>
    <?= favicon_links() ?>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/css/admin.css" rel="stylesheet">
</head>
<body class="admin-body">

<div class="admin-layout">

  <!-- Sidebar -->
  <div class="admin-sidebar-wrap">
    <aside class="offcanvas-lg offcanvas-start admin-sidebar" tabindex="-1" id="adminSidebar">
      <div class="offcanvas-header d-lg-none">
        <span class="admin-brand p-0"><?= $adminBrand ?> Admin Panel</span>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Close"></button>
      </div>

      <div class="offcanvas-body d-block">
        <a class="admin-brand d-none d-lg-block" href="<?= BASE_URL ?>/admin/index.php">
          <?= $adminBrand ?> Admin Panel
        </a>

        <ul class="admin-nav">
          <?php foreach ($adminMenu as $key => [$label, $icon, $file]): ?>
            <?php $ready = file_exists(__DIR__ . '/../' . $file); ?>
            <li>
              <?php if ($ready): ?>
                <a class="admin-link <?= $key === $adminCurrent ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/<?= $file ?>">
                  <i class="bi <?= $icon ?>"></i> <?= e($label) ?>
                  <?php if ($key === 'inquiries' && $newInquiries > 0): ?>
                  <span class="badge bg-danger ms-auto"><?= $newInquiries ?></span>
                  <?php endif; ?>
                </a>
              <?php else: ?>
                <span class="admin-link disabled">
                  <i class="bi <?= $icon ?>"></i> <?= e($label) ?> <span class="soon">Soon</span>
                </span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>

          <li class="admin-divider"></li>
          <li>
            <a class="admin-link" href="<?= BASE_URL ?>/index.php" target="_blank">
              <i class="bi bi-box-arrow-up-right"></i> View Website
            </a>
          </li>
                    <li>
            <a class="admin-link <?= $adminCurrent === 'account' ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/account.php">
              <i class="bi bi-person-gear"></i> My Account
            </a>
          </li>
          <li>
            <a class="admin-link" href="<?= BASE_URL ?>/admin/logout.php">
              <i class="bi bi-box-arrow-left"></i> Log Out
            </a>
          </li>
        </ul>
      </div>
    </aside>
  </div>

  <!-- Content area -->
  <div class="admin-content">

    <div class="admin-topbar d-lg-none">
      <button class="btn btn-outline-light btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Open menu">
        <i class="bi bi-list"></i>
      </button>
      <span>Admin Panel</span>
    </div>

    <div class="admin-header">
      <h1><?= e($adminPageTitle) ?></h1>
      <span class="text-muted d-none d-sm-inline">
        <i class="bi bi-person-circle"></i> <?= e($_SESSION['admin_name'] ?? '') ?>
      </span>
    </div>

    <div class="admin-main">