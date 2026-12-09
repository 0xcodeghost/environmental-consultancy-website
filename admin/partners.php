<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        flash_set('danger', 'Invalid request. Please try again.');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT logo FROM partners WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $pdo->prepare('DELETE FROM partners WHERE id = ?')->execute([$id]);
            delete_upload($row['logo']);
            flash_set('success', 'Entry deleted.');
        }
    }
    header('Location: partners.php');
    exit;
}

$types    = partner_types();
$partners = $pdo->query(
    'SELECT id, name, type, logo, sort_order, is_active
     FROM partners ORDER BY sort_order ASC, id ASC'
)->fetchAll();

$adminPageTitle = 'Partners & Certifications';
$adminCurrent   = 'partners';
require __DIR__ . '/includes/admin-header.php';
?>

<?php flash_show(); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <span class="text-muted"><?= count($partners) ?> entr<?= count($partners) === 1 ? 'y' : 'ies' ?></span>
  <a href="partner-form.php" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Add New</a>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th style="width:80px">Order</th>
          <th>Name</th>
          <th>Type</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$partners): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">Nothing added yet.</td></tr>
        <?php endif; ?>

        <?php foreach ($partners as $p): ?>
          <tr>
            <td><?= (int) $p['sort_order'] ?></td>
            <td>
              <?php if ($p['logo']): ?>
                <img class="admin-thumb admin-thumb-logo" src="<?= BASE_URL ?>/<?= e($p['logo']) ?>" alt="">
              <?php else: ?>
                <span class="admin-thumb admin-thumb-logo admin-thumb-empty"><i class="bi bi-building"></i></span>
              <?php endif; ?>
              <?= e($p['name']) ?>
            </td>
            <td><span class="badge cat-badge"><?= e($types[$p['type']] ?? $p['type']) ?></span></td>
            <td>
              <?php if ($p['is_active']): ?>
                <span class="badge bg-success">Published</span>
              <?php else: ?>
                <span class="badge bg-secondary">Hidden</span>
              <?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-secondary" href="partner-form.php?id=<?= (int) $p['id'] ?>">
                <i class="bi bi-pencil"></i> Edit
              </a>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this entry? This cannot be undone.');">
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