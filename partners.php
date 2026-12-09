<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$rows = $pdo->query(
    'SELECT name, type, description, logo, website_url
     FROM partners WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
)->fetchAll();

$groups = [];
foreach ($rows as $row) {
    $groups[$row['type']][] = $row;
}

// type => [eyebrow, heading, intro, fallback icon]
$sections = [
    'partner'       => ['Collaboration', 'Our Partners', 'Organizations we collaborate with.', 'bi-building'],
    'certification' => ['Credentials', 'Certifications', 'Registrations and credentials held by the company.', 'bi-patch-check'],
    'affiliation'   => ['Networks', 'Affiliations', 'Professional bodies and networks we are part of.', 'bi-diagram-3'],
];

$pageTitle   = 'Our Partners';
$pageDesc    = 'Our partners, certifications and affiliations.';
$currentPage = 'about';
require __DIR__ . '/includes/header.php';

$bannerTitle    = 'Partners & Certifications';
$bannerSubtitle = 'The organizations we work with and the credentials we hold.';
$crumbs         = ['Our Partners' => null];
require __DIR__ . '/includes/page-banner.php';
?>

<?php if (!$rows): ?>
  <section class="section">
    <div class="container text-center text-muted">
      <p>Our partners and certifications will be published soon.</p>
    </div>
  </section>
<?php endif; ?>

<?php $i = 0; ?>
<?php foreach ($sections as $type => [$eyebrow, $heading, $intro, $icon]): ?>
  <?php if (empty($groups[$type])) { continue; } ?>

  <section class="section <?= ($i++ % 2) ? 'section-light' : '' ?>">
    <div class="container">

      <div class="section-head reveal">
        <span class="eyebrow"><?= e($eyebrow) ?></span>
        <h2><?= e($heading) ?></h2>
        <p><?= e($intro) ?></p>
      </div>

      <div class="row g-4 justify-content-center">
        <?php foreach ($groups[$type] as $item): ?>
          <div class="col-sm-6 col-lg-4">
            <div class="logo-tile reveal">
              <div class="logo-box">
                <?php if ($item['logo']): ?>
                  <img src="<?= BASE_URL ?>/<?= e($item['logo']) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
                <?php else: ?>
                  <div class="logo-fallback"><i class="bi <?= e($icon) ?>"></i></div>
                <?php endif; ?>
              </div>

              <h3><?= e($item['name']) ?></h3>

              <?php if ($item['description']): ?>
                <p class="text-muted small mb-2"><?= e($item['description']) ?></p>
              <?php endif; ?>

              <?php if ($item['website_url']): ?>
                <a href="<?= e($item['website_url']) ?>" target="_blank" rel="noopener noreferrer" class="small mt-auto">
                  Visit website <i class="bi bi-box-arrow-up-right"></i>
                </a>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    </div>
  </section>
<?php endforeach; ?>

<?php require __DIR__ . '/includes/cta-band.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>