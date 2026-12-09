<?php
require_once __DIR__ . '/includes/config.php';

$now = date('Y-m-d H:i:s');

$services = $pdo->query(
    'SELECT title, slug, short_description, icon
     FROM services WHERE is_active = 1 ORDER BY sort_order ASC, id ASC LIMIT 6'
)->fetchAll();

$projects = $pdo->query(
    'SELECT title, slug, category, status, summary, image
     FROM projects WHERE is_active = 1 AND is_featured = 1
     ORDER BY sort_order ASC, id DESC LIMIT 3'
)->fetchAll();

$stmt = $pdo->prepare(
    "SELECT p.title, p.slug, p.excerpt, p.featured_image, p.published_at, c.name AS category
     FROM blog_posts p
     LEFT JOIN blog_categories c ON c.id = p.category_id
     WHERE p.status = 'published' AND p.published_at <= ?
     ORDER BY p.published_at DESC, p.id DESC LIMIT 3"
);
$stmt->execute([$now]);
$posts = $stmt->fetchAll();

$heroTitle  = setting('home_hero_title', 'Practical environmental and sustainability solutions');
$heroText   = setting('home_hero_text');
$introTitle = setting('home_intro_title', 'Environmental consulting you can rely on');
$introText  = setting('home_intro_text');

// Hero photo: used only if the file exists
$heroStyle = '';
if (file_exists(__DIR__ . '/assets/images/hero.jpg')) {
    $heroStyle = "background-image: linear-gradient(105deg, rgba(14,42,63,.92) 0%, rgba(27,77,62,.80) 55%, rgba(27,77,62,.55) 100%), url('"
               . BASE_URL . "/assets/images/hero.jpg');";
}
$hasIntroImage = file_exists(__DIR__ . '/assets/images/intro.jpg');

// PLACEHOLDER content: confirm the wording with the owner before launch
$whyItems = [
    ['bi-bullseye',       'Focused approach',   'We start by understanding your project, your sector and your goals.'],
    ['bi-clipboard-data', 'Clear reporting',    'Findings and recommendations are explained in plain language.'],
    ['bi-people',         'Practical guidance', 'Our advice is designed to be realistic and easy to apply.'],
    ['bi-shield-check',   'Compliance in mind', 'We keep applicable environmental requirements in view at every stage.'],
];

$pageTitle   = setting('tagline') ?: 'Environmental Consultancy & Sustainability Solutions';
$currentPage = 'home';
// Information for Google (shown only for data that exists in Settings)
$jsonLd = [
    '@context' => 'https://schema.org',
    '@type'    => 'Organization',
    'name'     => SITE_NAME,
    'url'      => site_origin() . BASE_URL . '/',
];
if (is_file(__DIR__ . '/assets/images/logo.png')) {
    $jsonLd['logo'] = site_origin() . BASE_URL . '/assets/images/logo.png';
}
if (setting('phone')) {
    $jsonLd['telephone'] = setting('phone');
}
if (setting('email')) {
    $jsonLd['email'] = setting('email');
}
if (setting('address')) {
    $jsonLd['address'] = [
        '@type'          => 'PostalAddress',
        'streetAddress'  => str_replace(["\r", "\n"], ' ', setting('address')),
        'addressCountry' => 'PK',
    ];
}
if ($socialForLd = social_links()) {
    $jsonLd['sameAs'] = array_column($socialForLd, 2);
}
require __DIR__ . '/includes/header.php';
?>

<!-- 1. Hero -->
<section class="hero-home" style="<?= e($heroStyle) ?>">
  <div class="container">
    <span class="eyebrow">Environmental &amp; sustainability consultancy</span>
    <h1 class="display-title"><?= e($heroTitle) ?></h1>
    <?php if ($heroText): ?>
      <p class="hero-lead"><?= e($heroText) ?></p>
    <?php endif; ?>
    <div class="hero-actions">
      <a href="<?= BASE_URL ?>/contact.php" class="btn btn-light btn-lg">Get a Consultation</a>
      <a href="<?= BASE_URL ?>/services.php" class="btn btn-outline-light btn-lg">Our Services</a>
    </div>
  </div>
</section>

<!-- 2. Partners strip (hidden if there are no partners) -->
<?php require __DIR__ . '/includes/partners-strip.php'; ?>

<!-- 3. Introduction -->
<section class="section">
  <div class="container">
    <div class="row g-5 align-items-center">
      <div class="col-lg-6 reveal">
        <span class="eyebrow">Who we are</span>
        <h2 class="display-title"><?= e($introTitle) ?></h2>
        <div class="mt-3"><?= paragraphs($introText) ?></div>

        <?php if ($services): ?>
          <ul class="check-list">
            <?php foreach (array_slice($services, 0, 4) as $s): ?>
              <li><i class="bi bi-check-circle-fill"></i><span><?= e($s['title']) ?></span></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>

        <a href="<?= BASE_URL ?>/about.php" class="btn btn-brand">Learn More About Us</a>
      </div>

      <div class="col-lg-6 reveal">
        <div class="intro-visual">
          <?php if ($hasIntroImage): ?>
            <img class="image-frame" src="<?= BASE_URL ?>/assets/images/intro.jpg" alt="" width="1200" height="900" loading="lazy">
          <?php else: ?>
            <div class="image-frame image-placeholder"><i class="bi bi-tree"></i></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- 4. Featured services -->
<?php if ($services): ?>
<section class="section section-light">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">What we do</span>
      <h2>Our services</h2>
      <p>Environmental and sustainability services for businesses, organizations and institutions.</p>
    </div>

    <div class="row g-4">
      <?php foreach ($services as $s): ?>
        <div class="col-md-6 col-lg-4">
          <article class="service-card reveal">
            <div class="service-icon"><i class="bi <?= e($s['icon']) ?>"></i></div>
            <h3><?= e($s['title']) ?></h3>
            <p class="text-muted"><?= e($s['short_description']) ?></p>
            <a class="read-more stretched-link" href="<?= BASE_URL ?>/service.php?slug=<?= urlencode($s['slug']) ?>">
              Learn more <i class="bi bi-arrow-right"></i>
            </a>
          </article>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="text-center mt-5">
      <a href="<?= BASE_URL ?>/services.php" class="btn btn-outline-brand">View All Services</a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 5. Why choose us -->
<section class="section section-dark">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Why choose us</span>
      <h2>A partner for your environmental work</h2>
    </div>

    <div class="row g-4">
      <?php foreach ($whyItems as [$icon, $title, $text]): ?>
        <div class="col-md-6 col-lg-3">
          <div class="feature-item reveal">
            <div class="feature-icon"><i class="bi <?= e($icon) ?>"></i></div>
            <h3><?= e($title) ?></h3>
            <p><?= e($text) ?></p>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 6. Featured projects (hidden if none are marked Featured) -->
<?php if ($projects): ?>
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Our work</span>
      <h2>Featured projects</h2>
    </div>

    <div class="row g-4">
      <?php foreach ($projects as $p): ?>
        <div class="col-md-6 col-lg-4">
          <article class="project-card reveal">
            <?php if ($p['image']): ?>
              <img class="project-thumb" src="<?= BASE_URL ?>/<?= e($p['image']) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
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
              <a class="read-more stretched-link" href="<?= BASE_URL ?>/project.php?slug=<?= urlencode($p['slug']) ?>">
                View project <i class="bi bi-arrow-right"></i>
              </a>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="text-center mt-5">
      <a href="<?= BASE_URL ?>/projects.php" class="btn btn-outline-brand">View All Projects</a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 7. Testimonials (hidden if none are published) -->
<?php require __DIR__ . '/includes/testimonials.php'; ?>

<!-- 8. Latest articles (hidden if none) -->
<?php if ($posts): ?>
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Knowledge</span>
      <h2>Latest articles</h2>
    </div>

    <div class="row g-4">
      <?php foreach ($posts as $p): ?>
        <div class="col-md-6 col-lg-4">
          <article class="post-card reveal">
            <?php if ($p['featured_image']): ?>
              <img class="post-thumb" src="<?= BASE_URL ?>/<?= e($p['featured_image']) ?>" alt="<?= e($p['title']) ?>" loading="lazy">
            <?php else: ?>
              <div class="post-thumb post-thumb-empty"><i class="bi bi-journal-text"></i></div>
            <?php endif; ?>
            <div class="post-body">
              <div class="post-meta">
                <?php if ($p['category']): ?><span class="badge cat-badge"><?= e($p['category']) ?></span><?php endif; ?>
                <span><i class="bi bi-calendar3"></i><?= e(post_date($p['published_at'])) ?></span>
              </div>
              <h3><?= e($p['title']) ?></h3>
              <p class="text-muted"><?= e($p['excerpt']) ?></p>
              <a class="read-more stretched-link" href="<?= post_url($p['slug']) ?>">
                Read article <i class="bi bi-arrow-right"></i>
              </a>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="text-center mt-5">
      <a href="<?= BASE_URL ?>/blog.php" class="btn btn-outline-brand">Visit the Blog</a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- 9. Call to action -->
<?php require __DIR__ . '/includes/cta-band.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>