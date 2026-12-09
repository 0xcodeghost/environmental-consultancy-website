<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$slug = get_str('slug');
$now  = date('Y-m-d H:i:s');

$stmt = $pdo->prepare(
    "SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM blog_posts p
     LEFT JOIN blog_categories c ON c.id = p.category_id
     WHERE p.slug = ? AND p.status = 'published' AND p.published_at <= ?
     LIMIT 1"
);
$stmt->execute([$slug, $now]);
$post = $stmt->fetch();

$currentPage = 'blog';

if (!$post) {
    http_response_code(404);
    $pageTitle = 'Article Not Found';
    require __DIR__ . '/includes/header.php';
    ?>
    <section class="section text-center">
      <div class="container">
        <h1>Article Not Found</h1>
        <p class="text-muted">This article does not exist or is no longer available.</p>
        <a href="<?= BASE_URL ?>/blog.php" class="btn btn-brand">Back to the Blog</a>
      </div>
    </section>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Related: same category first, then newest
$stmt = $pdo->prepare(
    "SELECT p.title, p.slug, p.excerpt, p.featured_image, p.published_at, c.name AS category
     FROM blog_posts p
     LEFT JOIN blog_categories c ON c.id = p.category_id
     WHERE p.status = 'published' AND p.published_at <= ? AND p.id <> ?
     ORDER BY (p.category_id <=> ?) DESC, p.published_at DESC
     LIMIT 3"
);
$stmt->execute([$now, $post['id'], $post['category_id']]);
$related = $stmt->fetchAll();

// Full address of this page (for sharing)
$scheme  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$origin  = $scheme . '://' . $_SERVER['HTTP_HOST'];
$postUrl = $origin . post_url($post['slug']);
$shareText = urlencode($post['title'] . ' ' . $postUrl);

// Open Graph tags (nice previews on WhatsApp, Facebook, LinkedIn)
$extraHead  = '<meta property="og:type" content="article">' . "\n";
$extraHead .= '<meta property="og:title" content="' . e($post['title']) . '">' . "\n";
$extraHead .= '<meta property="og:description" content="' . e($post['excerpt']) . '">' . "\n";
$extraHead .= '<meta property="og:url" content="' . e($postUrl) . '">' . "\n";
if ($post['featured_image']) {
    $extraHead .= '<meta property="og:image" content="' . e($origin . BASE_URL . '/' . $post['featured_image']) . '">' . "\n";
}

$content = sanitize_html($post['content']); // cleaned again on output, for safety

$pageTitle = $post['title'];
$pageDesc  = $post['excerpt'];
require __DIR__ . '/includes/header.php';

$bannerTitle = $post['title'];
$crumbs      = [
    'Blog'          => BASE_URL . '/blog.php',
    $post['title']  => null,
];
$bannerClass = 'banner-compact';
require __DIR__ . '/includes/page-banner.php';
?>

<section class="section">
  <div class="container">
    <article class="article">

      <div class="article-meta">
        <?php if ($post['category_name']): ?>
          <a class="badge cat-badge text-decoration-none"
             href="<?= BASE_URL ?>/blog.php?category=<?= urlencode($post['category_slug']) ?>">
            <?= e($post['category_name']) ?>
          </a>
        <?php endif; ?>
        <span><i class="bi bi-calendar3"></i><?= e(post_date($post['published_at'])) ?></span>
        <span><i class="bi bi-clock"></i><?= reading_time($content) ?> min read</span>
        <?php if ($post['author_name']): ?>
          <span><i class="bi bi-person"></i><?= e($post['author_name']) ?></span>
        <?php endif; ?>
      </div>

      <?php if ($post['featured_image']): ?>
        <img class="article-hero" src="<?= BASE_URL ?>/<?= e($post['featured_image']) ?>" alt="<?= e($post['title']) ?>">
      <?php endif; ?>

      <div class="article-content">
        <?= $content ?>
      </div>

      <div class="share-row">
        <strong class="me-2">Share:</strong>
        <a class="share-btn" href="https://wa.me/?text=<?= $shareText ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on WhatsApp"><i class="bi bi-whatsapp"></i></a>
        <a class="share-btn" href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($postUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on Facebook"><i class="bi bi-facebook"></i></a>
        <a class="share-btn" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($postUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Share on LinkedIn"><i class="bi bi-linkedin"></i></a>
        <button type="button" class="share-btn" data-copy="<?= e($postUrl) ?>" aria-label="Copy link"><i class="bi bi-link-45deg"></i></button>
      </div>

      <div class="mt-4">
        <a href="<?= BASE_URL ?>/blog.php" class="btn btn-outline-brand"><i class="bi bi-arrow-left"></i> Back to the Blog</a>
      </div>

    </article>
  </div>
</section>

<?php if ($related): ?>
  <section class="section section-light">
    <div class="container">
      <div class="section-head reveal">
        <span class="eyebrow">Keep reading</span>
        <h2>More articles</h2>
      </div>

      <div class="row g-4">
        <?php foreach ($related as $r): ?>
          <div class="col-md-6 col-lg-4">
            <article class="post-card reveal">
              <?php if ($r['featured_image']): ?>
                <img class="post-thumb" src="<?= BASE_URL ?>/<?= e($r['featured_image']) ?>" alt="<?= e($r['title']) ?>" loading="lazy">
              <?php else: ?>
                <div class="post-thumb post-thumb-empty"><i class="bi bi-journal-text"></i></div>
              <?php endif; ?>
              <div class="post-body">
                <div class="post-meta">
                  <?php if ($r['category']): ?>
                    <span class="badge cat-badge"><?= e($r['category']) ?></span>
                  <?php endif; ?>
                  <span><i class="bi bi-calendar3"></i><?= e(post_date($r['published_at'])) ?></span>
                </div>
                <h3><?= e($r['title']) ?></h3>
                <p class="text-muted"><?= e($r['excerpt']) ?></p>
                <a class="read-more stretched-link" href="<?= post_url($r['slug']) ?>">
                  Read article <i class="bi bi-arrow-right"></i>
                </a>
              </div>
            </article>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/cta-band.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>