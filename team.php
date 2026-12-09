<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$members = $pdo->query(
    'SELECT full_name, role_title, bio, photo, linkedin_url
     FROM team_members WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
)->fetchAll();

$pageTitle   = 'Our Team';
$pageDesc    = 'Meet the professionals behind our environmental consultancy services.';
$currentPage = 'about';
require __DIR__ . '/includes/header.php';

$bannerTitle    = 'Our Team';
$bannerSubtitle = 'The professionals behind our work.';
$crumbs         = ['Our Team' => null];
require __DIR__ . '/includes/page-banner.php';
?>

<section class="section pb-0">
  <div class="container">
    <div class="section-head reveal mb-0">
      <span class="eyebrow">Our people</span>
      <h2 class="display-title">
        The people behind
        <span class="light">your environmental projects</span>
      </h2>
      <p class="mt-3">Meet the people who deliver our environmental and sustainability consulting services.</p>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="profile-list">

      <?php if (!$members): ?>
        <p class="text-center text-muted">Our team profiles will be published soon.</p>
      <?php endif; ?>

      <?php foreach ($members as $m): ?>
        <article class="profile-card reveal">
          <?php if ($m['photo']): ?>
            <img class="profile-photo" src="<?= BASE_URL ?>/<?= e($m['photo']) ?>"
                 alt="<?= e($m['full_name']) ?>" width="180" height="180" loading="lazy">
          <?php else: ?>
            <div class="profile-photo profile-photo-empty"><i class="bi bi-person"></i></div>
          <?php endif; ?>

          <div>
            <div class="profile-role"><?= e($m['role_title']) ?></div>
            <h3 class="profile-name"><?= e($m['full_name']) ?></h3>

            <?php if ($m['bio']): ?>
              <div class="profile-bio"><?= nl2br(e($m['bio'])) ?></div>
            <?php endif; ?>

            <?php if ($m['linkedin_url']): ?>
              <a class="profile-link" href="<?= e($m['linkedin_url']) ?>" target="_blank" rel="noopener noreferrer">
                <i class="bi bi-linkedin"></i> LinkedIn
              </a>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>

    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/cta-band.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>