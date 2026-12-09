<?php
$adminPageTitle = 'Dashboard';
$adminCurrent   = 'dashboard';
require_once __DIR__ . '/includes/auth.php';
require_login();

$serviceCount = (int) $pdo->query('SELECT COUNT(*) FROM services')->fetchColumn();
$projectCount = (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
$postCount = (int) $pdo->query('SELECT COUNT(*) FROM blog_posts')->fetchColumn();
$newInquiryCount = (int) $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();
require __DIR__ . '/includes/admin-header.php';
?>

<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon"><i class="bi bi-grid"></i></div>
      <div>
        <div class="stat-number"><?= $serviceCount ?></div>
        <div class="stat-label">Services</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon"><i class="bi bi-briefcase"></i></div>
      <div>
        <div class="stat-number"><?= $projectCount ?></div>
        <div class="stat-label">Projects</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon"><i class="bi bi-journal-text"></i></div>
      <div>
        <div class="stat-number"><?= $postCount ?></div>
        <div class="stat-label">Blog Posts</div>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon"><i class="bi bi-envelope"></i></div>
      <div>
        <div class="stat-number"><?= $newInquiryCount ?></div>
        <div class="stat-label">New Inquiries</div>
      </div>
    </div>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="card-body p-4">
    <h5 class="mb-2">Welcome, <?= e($_SESSION['admin_name']) ?></h5>
    <p class="text-muted mb-0">
      Use the menu on the left to manage the website. The numbers above are placeholders;
      we connect each one to the database as we build its module.
    </p>
  </div>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>