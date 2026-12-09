<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        flash_set('danger', 'Invalid request. Please try again.');
    } elseif (($_POST['action'] ?? '') === 'add') {
        $name = trim($_POST['name'] ?? '');

        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            flash_set('danger', 'Category name must be between 2 and 100 characters.');
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM blog_categories WHERE name = ?');
            $stmt->execute([$name]);
            if ((int) $stmt->fetchColumn() > 0) {
                flash_set('danger', 'This category already exists.');
            } else {
                $slug = unique_slug($pdo, 'blog_categories', slugify($name));
                $pdo->prepare('INSERT INTO blog_categories (name, slug) VALUES (?, ?)')->execute([$name, $slug]);
                flash_set('success', 'Category added.');
            }
        }
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM blog_categories WHERE id = ?')->execute([$id]);
        flash_set('success', 'Category deleted. Its posts are now uncategorized.');
    }

    header('Location: blog-categories.php');
    exit;
}

$categories = $pdo->query(
    'SELECT c.id, c.name, COUNT(p.id) AS total
     FROM blog_categories c
     LEFT JOIN blog_posts p ON p.category_id = c.id
     GROUP BY c.id, c.name
     ORDER BY c.name ASC'
)->fetchAll();

$adminPageTitle = 'Blog Categories';
$adminCurrent   = 'blog';
require __DIR__ . '/includes/admin-header.php';
?>

<?php flash_show(); ?>

<div class="mb-3">
  <a href="blog.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to Blog Posts</a>
</div>

<div class="row g-4">
  <div class="col-lg-4">
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <h5 class="mb-3">Add Category</h5>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="add">
          <div class="mb-3">
            <label class="form-label" for="name">Category name</label>
            <input type="text" class="form-control" id="name" name="name" maxlength="100" required>
          </div>
          <button type="submit" class="btn btn-brand w-100"><i class="bi bi-plus-lg"></i> Add</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="table-responsive">
        <table class="table align-middle mb-0">
          <thead>
            <tr><th>Category</th><th>Posts</th><th class="text-end">Action</th></tr>
          </thead>
          <tbody>
            <?php if (!$categories): ?>
              <tr><td colspan="3" class="text-center text-muted py-4">No categories yet.</td></tr>
            <?php endif; ?>
            <?php foreach ($categories as $c): ?>
              <tr>
                <td><?= e($c['name']) ?></td>
                <td><?= (int) $c['total'] ?></td>
                <td class="text-end">
                  <form method="post" class="d-inline" onsubmit="return confirm('Delete this category? Its posts will become uncategorized.');">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Delete</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>