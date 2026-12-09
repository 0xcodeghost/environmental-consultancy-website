<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

// Handle delete (POST only, with CSRF token)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        flash_set('danger', 'Invalid request. Please try again.');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT image FROM services WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([$id]);
            delete_upload($row['image']);
            flash_set('success', 'Service deleted.');
        }
    }
    header('Location: services.php');
    exit;
}

$services = $pdo->query(
    'SELECT id, title, icon, sort_order, is_active FROM services ORDER BY sort_order ASC, id ASC'
)->fetchAll();

$adminPageTitle = 'Services';
$adminCurrent   = 'services';
require __DIR__ . '/includes/admin-header.php';
?>

<?php flash_show(); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <span class="text-muted"><?= count($services) ?> service(s)</span>
  <a href="service-form.php" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Add New Service</a>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th style="width:80px">Order</th>
          <th>Service</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$services): ?>
          <tr><td colspan="4" class="text-center text-muted py-4">No services yet.</td></tr>
        <?php endif; ?>

        <?php foreach ($services as $s): ?>
          <tr>
            <td><?= (int) $s['sort_order'] ?></td>
            <td><i class="bi <?= e($s['icon']) ?> me-2 text-success"></i><?= e($s['title']) ?></td>
            <td>
              <?php if ($s['is_active']): ?>
                <span class="badge bg-success">Published</span>
              <?php else: ?>
                <span class="badge bg-secondary">Hidden</span>
              <?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-secondary" href="service-form.php?id=<?= (int) $s['id'] ?>">
                <i class="bi bi-pencil"></i> Edit
              </a>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this service? This cannot be undone.');">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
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