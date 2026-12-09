<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        flash_set('danger', 'Invalid request. Please try again.');
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT photo FROM team_members WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            $pdo->prepare('DELETE FROM team_members WHERE id = ?')->execute([$id]);
            delete_upload($row['photo']);
            flash_set('success', 'Team member deleted.');
        }
    }
    header('Location: team.php');
    exit;
}

$members = $pdo->query(
    'SELECT id, full_name, role_title, photo, sort_order, is_active
     FROM team_members ORDER BY sort_order ASC, id ASC'
)->fetchAll();

$adminPageTitle = 'Team';
$adminCurrent   = 'team';
require __DIR__ . '/includes/admin-header.php';
?>

<?php flash_show(); ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <span class="text-muted"><?= count($members) ?> member(s)</span>
  <a href="team-form.php" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Add Team Member</a>
</div>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th style="width:80px">Order</th>
          <th>Member</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$members): ?>
          <tr><td colspan="4" class="text-center text-muted py-4">No team members yet.</td></tr>
        <?php endif; ?>

        <?php foreach ($members as $m): ?>
          <tr>
            <td><?= (int) $m['sort_order'] ?></td>
            <td>
              <?php if ($m['photo']): ?>
                <img class="admin-thumb" src="<?= BASE_URL ?>/<?= e($m['photo']) ?>" alt="">
              <?php else: ?>
                <span class="admin-thumb admin-thumb-empty"><i class="bi bi-person"></i></span>
              <?php endif; ?>
              <?= e($m['full_name']) ?>
              <span class="small text-muted d-block d-sm-inline ms-sm-2"><?= e($m['role_title']) ?></span>
            </td>
            <td>
              <?php if ($m['is_active']): ?>
                <span class="badge bg-success">Published</span>
              <?php else: ?>
                <span class="badge bg-secondary">Hidden</span>
              <?php endif; ?>
            </td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm btn-outline-secondary" href="team-form.php?id=<?= (int) $m['id'] ?>">
                <i class="bi bi-pencil"></i> Edit
              </a>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this team member? This cannot be undone.');">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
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