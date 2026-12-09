<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        flash_set('danger', 'Invalid request. Please try again.');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT image FROM projects WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $pdo->prepare('DELETE FROM projects WHERE id = ?')->execute([$id]);
            delete_upload($row['image']);
            flash_set('success', 'Project deleted.');
        }
    }
    header('Location: projects.php');
    exit;
}

$projects = $pdo->query(
    'SELECT id, title, category, status, is_featured, is_active, sort_order
     FROM projects ORDER BY sort_order ASC, id DESC'
)->fetchAll();

$adminPageTitle = 'Projects';
$adminCurrent   = 'projects';
require __DIR__ . '/includes/admin-header.php';
?>

<?php flash_show(); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <span class="text-muted"><?= count($projects) ?> project(s)</span>
  <a href="project-form.php" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Add New Project</a>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th style="width:80px">Order</th>
          <th>Project</th>
          <th>Status</th>
          <th>Visibility</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$projects): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">No projects yet.</td></tr>
        <?php endif; ?>

        <?php foreach ($projects as $p): ?>
          <tr>
            <td><?= (int) $p['sort_order'] ?></td>
            <td>
              <?= e($p['title']) ?>
              <div class="small text-muted"><?= e($p['category']) ?></div>
            </td>
            <td>
              <?php if ($p['status'] === 'completed'): ?>
                <span class="badge bg-primary">Completed</span>
              <?php else: ?>
                <span class="badge bg-warning text-dark">Ongoing</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($p['is_active']): ?>
                <span class="badge bg-success">Published</span>
              <?php else: ?>
                <span class="badge bg-secondary">Hidden</span>
              <?php endif; ?>
              <?php if ($p['is_featured']): ?>
                <span class="badge bg-info text-dark"><i class="bi bi-star-fill"></i> Featured</span>
              <?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-secondary" href="project-form.php?id=<?= (int) $p['id'] ?>">
                <i class="bi bi-pencil"></i> Edit
              </a>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this project? This cannot be undone.');">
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