<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$now     = date('Y-m-d H:i:s');   // PHP clock (Asia/Karachi), not the database clock
$perPage = 9;
$page    = max(1, (int) ($_GET['page'] ?? 1));

// Categories that have at least one visible post
$stmt = $pdo->prepare(
    "SELECT c.name, c.slug
     FROM blog_categories c
     INNER JOIN blog_posts p ON p.category_id = c.id
        AND p.status = 'published' AND p.published_at <= ?
     GROUP BY c.id, c.name, c.slug
     ORDER BY c.name ASC"
);
$stmt->execute([$now]);
$categories = $stmt->fetchAll();

// Selected category (must be a real one, otherwise go back to the full list)
$selectedSlug     = get_str('category');
$selectedCategory = null;
foreach ($categories as $c) {
    if ($c['slug'] === $selectedSlug) {
        $selectedCategory = $c;
    }
}
if ($selectedSlug !== '' && !$selectedCategory) {
    header('Location: ' . BASE_URL . '/blog.php');
    exit;
}

// Featured post (only on the unfiltered list)
$featured = null;
if (!$selectedCategory) {
    $stmt = $pdo->prepare(
        "SELECT p.id, p.title, p.slug, p.excerpt, p.featured_image, p.published_at, c.name AS category
         FROM blog_posts p
         LEFT JOIN blog_categories c ON c.id = p.category_id
         WHERE p.status = 'published' AND p.published_at <= ? AND p.is_featured = 1
         ORDER BY p.published_at DESC LIMIT 1"
    );
    $stmt->execute([$now]);
    $featured = $stmt->fetch() ?: null;
}

// Build the filter for the grid
$where  = "p.status = 'published' AND p.published_at <= ?";
$params = [$now];

if ($selectedCategory) {
    $where   .= ' AND c.slug = ?';
    $params[] = $selectedCategory['slug'];
} elseif ($featured) {
    $where   .= ' AND p.id <> ?';          // the featured post has its own big card
    $params[] = $featured['id'];
}

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM blog_posts p
     LEFT JOIN blog_categories c ON c.id = p.category_id
     WHERE $where"
);
$stmt->execute($params);
$totalPosts = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalPosts / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT p.title, p.slug, p.excerpt, p.featured_image, p.published_at, c.name AS category
     FROM blog_posts p
     LEFT JOIN blog_categories c ON c.id = p.category_id
     WHERE $where
     ORDER BY p.published_at DESC, p.id DESC
     LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$posts = $stmt->fetchAll();

// Page links keep the selected category
$pageUrl = function (int $n) use ($selectedCategory) {
    $q = [];
    if ($selectedCategory) { $q['category'] = $selectedCategory['slug']; }
    if ($n > 1)            { $q['page'] = $n; }
    return BASE_URL . '/blog.php' . ($q ? '?' . http_build_query($q) : '');
};

$pageTitle   = $selectedCategory ? $selectedCategory['name'] . ' | Blog' : 'Blog';
$pageDesc    = 'Articles on environmental consulting, sustainability and compliance.';
$currentPage = 'blog';
require __DIR__ . '/includes/header.php';

$bannerTitle    = 'Blog';
$bannerSubtitle = 'Insights on environmental consulting and sustainability.';
$crumbs         = $selectedCategory
    ? ['Blog' => BASE_URL . '/blog.php', $selectedCategory['name'] => null]
    : ['Blog' => null];
require __DIR__ . '/includes/page-banner.php';
?>

<section class="section">
  <div class="container">

    <?php if ($categories): ?>
      <div class="filter-pills">
        <a href="<?= BASE_URL ?>/blog.php" class="<?= !$selectedCategory ? 'active' : '' ?>">All</a>
        <?php foreach ($categories as $c): ?>
          <a href="<?= BASE_URL ?>/blog.php?category=<?= urlencode($c['slug']) ?>"
             class="<?= $selectedCategory && $selectedCategory['slug'] === $c['slug'] ? 'active' : '' ?>">
            <?= e($c['name']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($featured && $page === 1): ?>
      <article class="featured-post reveal">
        <?php if ($featured['featured_image']): ?>
          <img class="post-thumb" src="<?= BASE_URL ?>/<?= e($featured['featured_image']) ?>"
               alt="<?= e($featured['title']) ?>">
        <?php else: ?>
          <div class="post-thumb post-thumb-empty"><i class="bi bi-journal-text"></i></div>
        <?php endif; ?>

        <div class="featured-body">
          <span class="eyebrow">Featured article</span>
          <div class="post-meta">
            <?php if ($featured['category']): ?>
              <span class="badge cat-badge"><?= e($featured['category']) ?></span>
            <?php endif; ?>
            <span><i class="bi bi-calendar3"></i><?= e(post_date($featured['published_at'])) ?></span>
          </div>
          <h2><?= e($featured['title']) ?></h2>
          <p class="text-muted"><?= e($featured['excerpt']) ?></p>
          <div>
            <a class="btn btn-brand stretched-link" href="<?= post_url($featured['slug']) ?>">Read article</a>
          </div>
        </div>
      </article>
    <?php endif; ?>

    <?php if (!$posts && !($featured && $page === 1)): ?>
      <div class="text-center text-muted py-4">
        <p>No articles have been published yet.</p>
      </div>
    <?php endif; ?>

    <div class="row g-4">
      <?php foreach ($posts as $p): ?>
        <div class="col-md-6 col-lg-4">
          <article class="post-card reveal">
            <?php if ($p['featured_image']): ?>
              <img class="post-thumb" src="<?= BASE_URL ?>/<?= e($p['featured_image']) ?>"
                   alt="<?= e($p['title']) ?>" loading="lazy">
            <?php else: ?>
              <div class="post-thumb post-thumb-empty"><i class="bi bi-journal-text"></i></div>
            <?php endif; ?>

            <div class="post-body">
              <div class="post-meta">
                <?php if ($p['category']): ?>
                  <span class="badge cat-badge"><?= e($p['category']) ?></span>
                <?php endif; ?>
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

    <?php if ($totalPages > 1): ?>
      <nav class="mt-5" aria-label="Blog pages">
        <ul class="pagination justify-content-center">
          <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $pageUrl(max(1, $page - 1)) ?>" aria-label="Previous">&laquo;</a>
          </li>
          <?php for ($n = max(1, $page - 2); $n <= min($totalPages, $page + 2); $n++): ?>
            <li class="page-item <?= $n === $page ? 'active' : '' ?>">
              <a class="page-link" href="<?= $pageUrl($n) ?>"><?= $n ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
            <a class="page-link" href="<?= $pageUrl(min($totalPages, $page + 1)) ?>" aria-label="Next">&raquo;</a>
          </li>
        </ul>
      </nav>
    <?php endif; ?>

  </div>
</section>

<?php require __DIR__ . '/includes/cta-band.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>