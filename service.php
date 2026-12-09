<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$slug = get_str('slug');

$stmt = $pdo->prepare('SELECT * FROM services WHERE slug = ? AND is_active = 1 LIMIT 1');
$stmt->execute([$slug]);
$service = $stmt->fetch();

$allServices = $pdo->query(
    'SELECT title, slug FROM services WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
)->fetchAll();

$currentPage = 'services';

// Not found: show a friendly 404 page
if (!$service) {
    http_response_code(404);
    $pageTitle = 'Service Not Found';
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="section text-center">
      <div class="container">
        <h1>Service Not Found</h1>
        <p class="text-muted">This service does not exist or is no longer available.</p>
        <a href="<?= BASE_URL ?>/services.php" class="btn btn-brand">View All Services</a>
      </div>
    </section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $service['title'];
$pageDesc  = $service['short_description'];
require __DIR__ . '/includes/header.php';

$bannerTitle = $service['title'];
$crumbs      = [
    'Services'        => BASE_URL . '/services.php',
    $service['title'] => null,
];
require __DIR__ . '/includes/page-banner.php';
?>

<section class="section">
  <div class="container">
    <div class="row g-5">

      <div class="col-lg-8">
        <?php if ($service['image']): ?>
          <img class="service-detail-img mb-4" src="<?= BASE_URL ?>/<?= e($service['image']) ?>"
               alt="<?= e($service['title']) ?>">
        <?php endif; ?>

        <div class="service-icon"><i class="bi <?= e($service['icon']) ?>"></i></div>
        <h2 class="h3 mb-3"><?= e($service['title']) ?></h2>
        <div class="mb-4"><?= nl2br(e($service['description'])) ?></div>

        <a href="<?= BASE_URL ?>/contact.php?service=<?= urlencode($service['slug']) ?>" class="btn btn-brand btn-lg">
          Request a Consultation
        </a>
      </div>

      <div class="col-lg-4">
        <div class="side-box">
          <h5 class="mb-3">All Services</h5>
          <div class="side-list">
            <?php foreach ($allServices as $item): ?>
              <a href="<?= BASE_URL ?>/service.php?slug=<?= urlencode($item['slug']) ?>"
                 class="<?= $item['slug'] === $service['slug'] ? 'current' : '' ?>">
                <?= e($item['title']) ?>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/cta-band.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>