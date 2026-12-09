<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        flash_set('danger', 'Invalid request. Please try again.');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT file_path, cover_image FROM resources WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $pdo->prepare('DELETE FROM resources WHERE id = ?')->execute([$id]);
            delete_storage_file($row['file_path']);
            delete_upload($row['cover_image']);
            flash_set('success', 'Resource deleted.');
        }
    }
    header('Location: resources.php');
    exit;
}

$types     = resource_types();
$resources = $pdo->query(
    'SELECT id, title, resource_type, file_path, file_size, external_url, download_count, sort_order, is_active
     FROM resources ORDER BY sort_order ASC, id DESC'
)->fetchAll();

$adminPageTitle = 'Resources';
$adminCurrent   = 'resources';
require __DIR__ . '/includes/admin-header.php';
?>

<?php flash_show(); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <span class="text-muted"><?= count($resources) ?> resource(s)</span>
  <a href="resource-form.php" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Add Resource</a>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th style="width:80px">Order</th>
          <th>Resource</th>
          <th>Content</th>
          <th>Downloads</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$resources): ?>
          <tr><td colspan="6" class="text-center text-muted py-4">No resources yet.</td></tr>
        <?php endif; ?>

        <?php foreach ($resources as $r): ?>
          <tr>
            <td><?= (int) $r['sort_order'] ?></td>
            <td>
              <?= e($r['title']) ?>
              <div class="small text-muted"><?= e($types[$r['resource_type']] ?? $r['resource_type']) ?></div>
            </td>
            <td class="text-nowrap">
              <?php if ($r['file_path']): ?>
                <span class="badge bg-danger"><i class="bi bi-file-earmark-pdf"></i> PDF <?= e(format_bytes($r['file_size'])) ?></span>
              <?php endif; ?>
              <?php if ($r['external_url']): ?>
                <span class="badge bg-primary"><i class="bi bi-link-45deg"></i> Link</span>
              <?php endif; ?>
            </td>
            <td><?= (int) $r['download_count'] ?></td>
            <td>
              <?php if ($r['is_active']): ?>
                <span class="badge bg-success">Published</span>
              <?php else: ?>
                <span class="badge bg-secondary">Hidden</span>
              <?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-secondary" href="resource-form.php?id=<?= (int) $r['id'] ?>">
                <i class="bi bi-pencil"></i> Edit
              </a>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this resource and its files? This cannot be undone.');">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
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