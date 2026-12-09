<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        flash_set('danger', 'Invalid request. Please try again.');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT featured_image FROM blog_posts WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $pdo->prepare('DELETE FROM blog_posts WHERE id = ?')->execute([$id]);
            delete_upload($row['featured_image']);
            flash_set('success', 'Post deleted.');
        }
    }
    header('Location: blog.php');
    exit;
}

$now   = date('Y-m-d H:i:s');
$posts = $pdo->query(
    'SELECT p.id, p.title, p.status, p.published_at, p.is_featured, c.name AS category
     FROM blog_posts p
     LEFT JOIN blog_categories c ON c.id = p.category_id
     ORDER BY p.created_at DESC'
)->fetchAll();

$adminPageTitle = 'Blog Posts';
$adminCurrent   = 'blog';
require __DIR__ . '/includes/admin-header.php';
?>

<?php flash_show(); ?>

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
  <span class="text-muted"><?= count($posts) ?> post(s)</span>
  <div class="d-flex gap-2">
    <a href="blog-categories.php" class="btn btn-outline-secondary"><i class="bi bi-tags"></i> Categories</a>
    <a href="blog-form.php" class="btn btn-brand"><i class="bi bi-plus-lg"></i> New Post</a>
  </div>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th>Post</th>
          <th>Status</th>
          <th>Date</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$posts): ?>
          <tr><td colspan="4" class="text-center text-muted py-4">No blog posts yet.</td></tr>
        <?php endif; ?>

        <?php foreach ($posts as $p): ?>
          <tr>
            <td>
              <?= e($p['title']) ?>
              <?php if ($p['is_featured']): ?>
                <i class="bi bi-star-fill text-warning" title="Featured"></i>
              <?php endif; ?>
              <div class="small text-muted"><?= e($p['category'] ?? 'Uncategorized') ?></div>
            </td>
            <td>
              <?php if ($p['status'] === 'draft'): ?>
                <span class="badge bg-secondary">Draft</span>
              <?php elseif ($p['published_at'] > $now): ?>
                <span class="badge bg-info text-dark">Scheduled</span>
              <?php else: ?>
                <span class="badge bg-success">Published</span>
              <?php endif; ?>
            </td>
            <td class="text-nowrap small text-muted">
              <?= $p['published_at'] ? e(date('d M Y, H:i', strtotime($p['published_at']))) : '—' ?>
            </td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-secondary" href="blog-form.php?id=<?= (int) $p['id'] ?>">
                <i class="bi bi-pencil"></i> Edit
              </a>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this post? This cannot be undone.');">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>