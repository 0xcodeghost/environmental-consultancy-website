<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$statuses = inquiry_statuses();
$filter   = get_str('status');
if (!isset($statuses[$filter])) {
    $filter = '';
}

$counts = array_fill_keys(array_keys($statuses), 0);
foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM inquiries GROUP BY status') as $row) {
    $counts[$row['status']] = (int) $row['total'];
}
$all = array_sum($counts) - $counts['spam'];

$perPage    = 20;
$total      = $filter === '' ? $all : $counts[$filter];
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min(max(1, (int) ($_GET['page'] ?? 1)), $totalPages);
$offset     = ($page - 1) * $perPage;

$sql    = 'SELECT id, inquiry_type, name, email, service_title, message, status, created_at FROM inquiries';
$params = [];
if ($filter !== '') {
    $sql     .= ' WHERE status = ?';
    $params[] = $filter;
} else {
    $sql     .= " WHERE status <> 'spam'";
}
$sql .= " ORDER BY created_at DESC, id DESC LIMIT $perPage OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageLink = function (int $n) use ($filter) {
    $q = [];
    if ($filter !== '') { $q['status'] = $filter; }
    if ($n > 1)         { $q['page'] = $n; }
    return 'inquiries.php' . ($q ? '?' . http_build_query($q) : '');
};

$adminPageTitle = 'Inquiries';
$adminCurrent   = 'inquiries';
require __DIR__ . '/includes/admin-header.php';
?>

<?php flash_show(); ?>

<ul class="nav nav-pills mb-3 gap-1">
  <li class="nav-item">
    <a class="nav-link <?= $filter === '' ? 'active' : '' ?>" href="inquiries.php">All <span class="badge bg-light text-dark"><?= $all ?></span></a>
  </li>
  <?php foreach ($statuses as $key => $label): ?>
    <li class="nav-item">
      <a class="nav-link <?= $filter === $key ? 'active' : '' ?>" href="inquiries.php?status=<?= e($key) ?>">
        <?= e($label) ?> <span class="badge bg-light text-dark"><?= $counts[$key] ?></span>
      </a>
    </li>
  <?php endforeach; ?>
</ul>

<div class="card border-0 shadow-sm">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead>
        <tr>
          <th>Received</th>
          <th>From</th>
          <th>Subject</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="5" class="text-center text-muted py-4">No inquiries here yet.</td></tr>
        <?php endif; ?>

        <?php foreach ($rows as $r): ?>
          <tr class="<?= $r['status'] === 'new' ? 'fw-semibold' : '' ?>">
            <td class="text-nowrap small"><?= e(date('d M Y, H:i', strtotime($r['created_at']))) ?></td>
            <td>
              <?= e($r['name']) ?>
              <div class="small text-muted fw-normal"><?= e($r['email']) ?></div>
            </td>
            <td>
              <span class="badge cat-badge"><?= $r['inquiry_type'] === 'consultation' ? 'Consultation' : 'General' ?></span>
              <div class="small text-muted fw-normal">
                <?= e($r['service_title'] ?: mb_strimwidth($r['message'], 0, 60, '...')) ?>
              </div>
            </td>
            <td><?= inquiry_badge($r['status']) ?></td>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-secondary" href="inquiry-view.php?id=<?= (int) $r['id'] ?>">
                <i class="bi bi-eye"></i> View
              </a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($totalPages > 1): ?>
  <nav class="mt-4" aria-label="Pages">
    <ul class="pagination justify-content-center">
      <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $pageLink(max(1, $page - 1)) ?>">&laquo;</a></li>
      <?php for ($n = max(1, $page - 2); $n <= min($totalPages, $page + 2); $n++): ?>
        <li class="page-item <?= $n === $page ? 'active' : '' ?>"><a class="page-link" href="<?= $pageLink($n) ?>"><?= $n ?></a></li>
      <?php endfor; ?>
      <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>"><a class="page-link" href="<?= $pageLink(min($totalPages, $page + 1)) ?>">&raquo;</a></li>
    </ul>
  </nav>
<?php endif; ?>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>