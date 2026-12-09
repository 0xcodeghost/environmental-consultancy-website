<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$types = resource_types();

// Types that have at least one published resource
$present = array_column(
    $pdo->query('SELECT DISTINCT resource_type FROM resources WHERE is_active = 1')->fetchAll(),
    'resource_type'
);

$selected = get_str('type');
if ($selected !== '' && !(isset($types[$selected]) && in_array($selected, $present, true))) {
    header('Location: ' . BASE_URL . '/resources.php');
    exit;
}

$sql    = 'SELECT id, title, resource_type, description, file_path, file_size, external_url, cover_image
           FROM resources WHERE is_active = 1';
$params = [];
if ($selected !== '') {
    $sql     .= ' AND resource_type = ?';
    $params[] = $selected;
}
$sql .= ' ORDER BY sort_order ASC, id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$resources = $stmt->fetchAll();

$pageTitle   = 'Resources & Knowledge';
$pageDesc    = 'Sustainability guides, reports and educational material to download.';
$currentPage = 'resources';
require __DIR__ . '/includes/header.php';

$bannerTitle    = 'Resources & Knowledge';
$bannerSubtitle = 'Guides, reports and educational material for your sustainability work.';
$crumbs         = ['Resources' => null];
require __DIR__ . '/includes/page-banner.php';
?>

<section class="section">
  <div class="container">

    <?php if (count($present) > 1): ?>
      <div class="filter-pills">
        <a href="<?= BASE_URL ?>/resources.php" class="<?= $selected === '' ? 'active' : '' ?>">All</a>
        <?php foreach ($types as $value => $label): ?>
          <?php if (in_array($value, $present, true)): ?>
            <a href="<?= BASE_URL ?>/resources.php?type=<?= urlencode($value) ?>"
               class="<?= $selected === $value ? 'active' : '' ?>"><?= e($label) ?></a>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (!$resources): ?>
      <p class="text-center text-muted">Our resources will be published soon.</p>
    <?php endif; ?>

    <div class="row g-4">
      <?php foreach ($resources as $r): ?>
        <?php
          $icon = $r['file_path'] ? 'bi-file-earmark-pdf' : ($r['external_url'] ? 'bi-link-45deg' : 'bi-journal-text');
        ?>
        <div class="col-md-6 col-lg-4">
          <article class="post-card reveal">
            <?php if ($r['cover_image']): ?>
              <img class="post-thumb" src="<?= BASE_URL ?>/<?= e($r['cover_image']) ?>" alt="<?= e($r['title']) ?>" loading="lazy">
            <?php else: ?>
              <div class="post-thumb post-thumb-empty"><i class="bi <?= $icon ?>"></i></div>
            <?php endif; ?>

            <div class="post-body">
              <div class="post-meta">
                <span class="badge cat-badge"><?= e($types[$r['resource_type']] ?? 'Resource') ?></span>
                <?php if ($r['file_path']): ?>
                  <span class="file-meta"><i class="bi bi-file-earmark-pdf"></i>PDF <?= e(format_bytes($r['file_size'])) ?></span>
                <?php endif; ?>
              </div>

              <h3><?= e($r['title']) ?></h3>
              <p class="text-muted"><?= e($r['description']) ?></p>

              <div class="resource-actions">
                <?php if ($r['file_path']): ?>
                  <a class="btn btn-brand btn-sm" href="<?= BASE_URL ?>/download.php?id=<?= (int) $r['id'] ?>">
                    <i class="bi bi-download"></i> Download PDF
                  </a>
                <?php endif; ?>
                <?php if ($r['external_url']): ?>
                  <a class="btn btn-outline-brand btn-sm" href="<?= e($r['external_url']) ?>" target="_blank" rel="noopener noreferrer">
                    <i class="bi bi-box-arrow-up-right"></i> Open link
                  </a>
                <?php endif; ?>
              </div>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>

  </div>
</section>

<?php require __DIR__ . '/includes/cta-band.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>