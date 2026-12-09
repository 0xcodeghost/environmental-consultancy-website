<?php
require_once __DIR__ . '/includes/db.php';

$services = $pdo->query(
    'SELECT title, slug, short_description, icon, image
     FROM services
     WHERE is_active = 1
     ORDER BY sort_order ASC, id ASC'
)->fetchAll();

$pageTitle   = 'Our Services';
$pageDesc    = 'Environmental impact assessment, monitoring, water resource assessment, ESG consultancy and more.';
$currentPage = 'services';
require __DIR__ . '/includes/header.php';

$bannerTitle    = 'Our Services';
$bannerSubtitle = 'Practical environmental and sustainability solutions for businesses, organizations and institutions.';
$crumbs         = ['Services' => null];
require __DIR__ . '/includes/page-banner.php';
?>

<section class="section">
  <div class="container">

    <?php if (!$services): ?>
      <p class="text-center text-muted">Our services will be published soon.</p>
    <?php endif; ?>

    <div class="row g-4">
      <?php foreach ($services as $s): ?>
        <div class="col-md-6 col-lg-4">
          <article class="service-card">
            <?php if ($s['image']): ?>
              <img class="service-thumb" src="<?= BASE_URL ?>/<?= e($s['image']) ?>"
                   alt="<?= e($s['title']) ?>" loading="lazy">
            <?php else: ?>
              <div class="service-icon"><i class="bi <?= e($s['icon']) ?>"></i></div>
            <?php endif; ?>

            <h3><?= e($s['title']) ?></h3>
            <p class="text-muted"><?= e($s['short_description']) ?></p>
            <a class="read-more stretched-link"
               href="<?= BASE_URL ?>/service.php?slug=<?= urlencode($s['slug']) ?>">
              Learn more <i class="bi bi-arrow-right"></i>
            </a>
          </article>
        </div>
      <?php endforeach; ?>
    </div>

  </div>
</section>

<?php require __DIR__ . '/includes/testimonials.php'; ?>
<?php require __DIR__ . '/includes/cta-band.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>