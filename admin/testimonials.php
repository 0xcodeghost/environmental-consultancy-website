<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        flash_set('danger', 'Invalid request. Please try again.');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT photo FROM testimonials WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $pdo->prepare('DELETE FROM testimonials WHERE id = ?')->execute([$id]);
            delete_upload($row['photo']);
            flash_set('success', 'Testimonial deleted.');
        }
    }
    header('Location: testimonials.php');
    exit;
}

$items = $pdo->query(
    'SELECT id, client_name, client_role, quote, sort_order, is_active
     FROM testimonials ORDER BY sort_order ASC, id DESC'
)->fetchAll();

$adminPageTitle = 'Testimonials';
$adminCurrent   = 'testimonials';
require __DIR__ . '/includes/admin-header.php';
?>

<?php flash_show(); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <span class="text-muted"><?= count($items) ?> testimonial(s)</span>
  <a href="testimonial-form.php" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Add Testimonial</a>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th style="width:80px">Order</th>
          <th>Client</th>
          <th>Quote</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$items): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">No testimonials yet.</td></tr>
        <?php endif; ?>

        <?php foreach ($items as $t): ?>
          <tr>
            <td><?= (int) $t['sort_order'] ?></td>
            <td>
              <?= e($t['client_name']) ?>
              <div class="small text-muted"><?= e($t['client_role']) ?></div>
            </td>
            <td class="small text-muted"><?= e(mb_strimwidth($t['quote'], 0, 80, '...')) ?></td>
            <td>
              <?php if ($t['is_active']): ?>
                <span class="badge bg-success">Published</span>
              <?php else: ?>
                <span class="badge bg-secondary">Hidden</span>
              <?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-secondary" href="testimonial-form.php?id=<?= (int) $t['id'] ?>">
                <i class="bi bi-pencil"></i> Edit
              </a>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this testimonial? This cannot be undone.');">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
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