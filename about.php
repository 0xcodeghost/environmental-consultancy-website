<?php
require_once __DIR__ . '/includes/config.php';

$services = $pdo->query(
    'SELECT title, slug, icon FROM services WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
)->fetchAll();

$team = $pdo->query(
    'SELECT full_name, role_title, photo
     FROM team_members WHERE is_active = 1 ORDER BY sort_order ASC, id ASC LIMIT 4'
)->fetchAll();

$aboutIntro = setting('about_intro');
$mission    = setting('mission');
$vision     = setting('vision');
$hasImage   = file_exists(__DIR__ . '/assets/images/about.jpg');

// PLACEHOLDER content: confirm the wording with the owner before launch
$values = [
    ['bi-patch-check', 'Integrity',      'We are honest about what we find and what we recommend.'],
    ['bi-graph-up',    'Evidence-based', 'Our advice is based on data, field observation and accepted methods.'],
    ['bi-tools',       'Practicality',   'We give recommendations that organizations can actually apply.'],
    ['bi-globe',       'Responsibility', 'We work for results that protect people and the environment.'],
];

$pageTitle   = 'About Us';
$pageDesc    = 'Learn about our environmental consultancy, our mission, values and areas of expertise.';
$currentPage = 'about';
require __DIR__ . '/includes/header.php';

$bannerTitle    = 'About Us';
$bannerSubtitle = 'Who we are and how we work.';
$crumbs         = ['About Us' => null];
require __DIR__ . '/includes/page-banner.php';
?>

<!-- Introduction -->
<section class="section">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6 reveal">
        <span class="eyebrow">Our company</span>
        <h2 class="display-title">
          <?= e(SITE_NAME) ?>
          <?php if (setting('tagline')): ?><span class="light"><?= e(setting('tagline')) ?></span><?php endif; ?>
        </h2>
        <div class="mt-3"><?= paragraphs($aboutIntro) ?></div>
        <a href="<?= BASE_URL ?>/contact.php" class="btn btn-brand mt-2">Talk to Us</a>
      </div>

      <div class="col-lg-6 reveal">
        <div class="intro-visual">
          <?php if ($hasImage): ?>
            <img class="image-frame" src="<?= BASE_URL ?>/assets/images/about.jpg" alt="" width="1200" height="900" loading="lazy">
          <?php else: ?>
            <div class="image-frame image-placeholder"><i class="bi bi-tree"></i></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Mission and vision -->
<?php if ($mission !== '' || $vision !== ''): ?>
<section class="section section-light">
  <div class="container">
    <div class="row g-4 justify-content-center">
      <?php if ($mission !== ''): ?>
        <div class="col-md-6">
          <div class="mv-card reveal">
            <div class="service-icon"><i class="bi bi-bullseye"></i></div>
            <h3>Our Mission</h3>
            <p class="mb-0"><?= e($mission) ?></p>
          </div>
        </div>
      <?php endif; ?>
      <?php if ($vision !== ''): ?>
        <div class="col-md-6">
          <div class="mv-card reveal">
            <div class="service-icon"><i class="bi bi-eye"></i></div>
            <h3>Our Vision</h3>
            <p class="mb-0"><?= e($vision) ?></p>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Values -->
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">How we work</span>
      <h2>Our values</h2>
    </div>

    <div class="row g-4">
      <?php foreach ($values as [$icon, $title, $text]): ?>
        <div class="col-sm-6 col-lg-3">
          <div class="value-card reveal">
            <div class="service-icon"><i class="bi <?= e($icon) ?>"></i></div>
            <h3><?= e($title) ?></h3>
            <p class="text-muted mb-0"><?= e($text) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Areas of expertise (from the Services table) -->
<?php if ($services): ?>
<section class="section section-light">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Expertise</span>
      <h2>Areas of expertise</h2>
      <p>The services we offer to businesses, organizations and institutions.</p>
    </div>

    <div class="expertise-grid reveal">
      <?php foreach ($services as $s): ?>
        <a href="<?= BASE_URL ?>/service.php?slug=<?= urlencode($s['slug']) ?>">
          <i class="bi <?= e($s['icon']) ?>"></i><span><?= e($s['title']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Team preview (hidden if there are no team members) -->
<?php if ($team): ?>
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Our people</span>
      <h2>Meet the team</h2>
    </div>

    <div class="row g-4 justify-content-center">
      <?php foreach ($team as $m): ?>
        <div class="col-6 col-md-3">
          <div class="mini-profile reveal">
            <?php if ($m['photo']): ?>
              <img class="profile-photo" src="<?= BASE_URL ?>/<?= e($m['photo']) ?>" alt="<?= e($m['full_name']) ?>" loading="lazy">
            <?php else: ?>
              <div class="profile-photo profile-photo-empty"><i class="bi bi-person"></i></div>
            <?php endif; ?>
            <h3><?= e($m['full_name']) ?></h3>
            <small><?= e($m['role_title']) ?></small>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="text-center mt-5">
      <a href="<?= BASE_URL ?>/team.php" class="btn btn-outline-brand">Meet the Full Team</a>
    </div>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/includes/partners-strip.php'; ?>
<?php require __DIR__ . '/includes/cta-band.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>