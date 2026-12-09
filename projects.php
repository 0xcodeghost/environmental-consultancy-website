<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$categories = project_categories();

// Read the filter from the URL, but accept only real categories
$selected = get_str('category');
if (!in_array($selected, $categories, true)) {
    $selected = '';
}

$sql    = 'SELECT title, slug, category, status, summary, image
           FROM projects WHERE is_active = 1';
$params = [];

if ($selected !== '') {
    $sql     .= ' AND category = ?';
    $params[] = $selected;
}
$sql .= ' ORDER BY sort_order ASC, id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$projects = $stmt->fetchAll();

$pageTitle   = 'Projects & References';
$pageDesc    = 'Completed and ongoing environmental and sustainability projects.';
$currentPage = 'projects';
require __DIR__ . '/includes/header.php';

$bannerTitle    = 'Projects & References';
$bannerSubtitle = 'A selection of our completed and ongoing work.';
$crumbs         = ['Projects' => null];
require __DIR__ . '/includes/page-banner.php';
?>

<section class="section">
  <div class="container">

    <div class="filter-pills">
      <a href="<?= BASE_URL ?>/projects.php" class="<?= $selected === '' ? 'active' : '' ?>">All</a>
      <?php foreach ($categories as $cat): ?>
        <a href="<?= BASE_URL ?>/projects.php?category=<?= urlencode($cat) ?>"
           class="<?= $selected === $cat ? 'active' : '' ?>"><?= e($cat) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if (!$projects): ?>
      <div class="text-center text-muted py-4">
        <p>No projects found in this category yet.</p>
        <a href="<?= BASE_URL ?>/projects.php" class="btn btn-brand">View All Projects</a>
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <?php foreach ($projects as $p): ?>
        <div class="col-md-6 col-lg-4">
          <article class="project-card">
            <?php if ($p['image']): ?>
              <img class="project-thumb" src="<?= BASE_URL ?>/<?= e($p['image']) ?>"
                   alt="<?= e($p['title']) ?>" loading="lazy">
            <?php else: ?>
              <div class="project-thumb project-thumb-empty"><i class="bi bi-tree"></i></div>
            <?php endif; ?>

            <div class="project-body">
              <div>
                <span class="badge cat-badge"><?= e($p['category']) ?></span>
                <?= status_badge($p['status']) ?>
              </div>
              <h3><?= e($p['title']) ?></h3>
              <p class="text-muted"><?= e($p['summary']) ?></p>
              <a class="read-more stretched-link"
                 href="<?= BASE_URL ?>/project.php?slug=<?= urlencode($p['slug']) ?>">
                View project <i class="bi bi-arrow-right"></i>
              </a>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>

  </div>
</section>

<?php require __DIR__ . '/includes/cta-band.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>