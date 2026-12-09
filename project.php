<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$slug = get_str('slug');

$stmt = $pdo->prepare('SELECT * FROM projects WHERE slug = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$slug]);
$project = $stmt->fetch();

$currentPage = 'projects';

if (!$project) {
    http_response_code(404);
    $pageTitle = 'Project Not Found';
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="section text-center">
      <div class="container">
        <h1>Project Not Found</h1>
        <p class="text-muted">This project does not exist or is no longer available.</p>
        <a href="<?= BASE_URL ?>/projects.php" class="btn btn-brand">View All Projects</a>
      </div>
    </section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Up to 3 other projects from the same category
$stmt = $pdo->prepare(
    'SELECT title, slug FROM projects
     WHERE is_active = 1 AND category = ? AND id <> ?
     ORDER BY sort_order ASC, id DESC LIMIT 3'
);
$stmt->execute([$project['category'], $project['id']]);
$related = $stmt->fetchAll();

$pageTitle = $project['title'];
$pageDesc  = $project['summary'];
require __DIR__ . '/includes/header.php';

$bannerTitle = $project['title'];
$crumbs      = [
    'Projects'        => BASE_URL . '/projects.php',
    $project['title'] => null,
];
require __DIR__ . '/includes/page-banner.php';
?>

<section class="section">
  <div class="container">
    <div class="row g-5">

      <div class="col-lg-8">
        <?php if ($project['image']): ?>
          <img class="service-detail-img mb-4" src="<?= BASE_URL ?>/<?= e($project['image']) ?>"
               alt="<?= e($project['title']) ?>">
        <?php endif; ?>

        <h2 class="h3 mb-3">About this project</h2>
        <div class="mb-4"><?= nl2br(e($project['description'])) ?></div>

        <a href="<?= BASE_URL ?>/projects.php" class="btn btn-outline-secondary">
          <i class="bi bi-arrow-left"></i> Back to Projects
        </a>
      </div>

      <div class="col-lg-4">
        <div class="side-box mb-4">
          <h5 class="mb-3">Project Details</h5>
          <ul class="detail-list">
            <li><span class="label">Category</span><span class="value"><?= e($project['category']) ?></span></li>
            <li><span class="label">Status</span><span class="value"><?= status_badge($project['status']) ?></span></li>
            <?php if (!empty($project['location'])): ?>
              <li><span class="label">Location</span><span class="value"><?= e($project['location']) ?></span></li>
            <?php endif; ?>
            <?php if ($project['show_client'] && !empty($project['client_name'])): ?>
              <li><span class="label">Client</span><span class="value"><?= e($project['client_name']) ?></span></li>
            <?php endif; ?>
          </ul>
        </div>

        <?php if ($related): ?>
          <div class="side-box">
            <h5 class="mb-3">Related Projects</h5>
            <div class="side-list">
              <?php foreach ($related as $r): ?>
                <a href="<?= BASE_URL ?>/project.php?slug=<?= urlencode($r['slug']) ?>"><?= e($r['title']) ?></a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/cta-band.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>