<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$id   = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM inquiries WHERE id = ?');
$stmt->execute([$id]);
$inq = $stmt->fetch();

if (!$inq) {
    flash_set('danger', 'Inquiry not found.');
    header('Location: inquiries.php');
    exit;
}

$statuses = inquiry_statuses();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        flash_set('danger', 'Invalid request. Please try again.');
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $pdo->prepare('DELETE FROM inquiries WHERE id = ?')->execute([$id]);
        flash_set('success', 'Inquiry deleted.');
        header('Location: inquiries.php');
        exit;
    } elseif (($_POST['action'] ?? '') === 'status' && isset($statuses[$_POST['status'] ?? ''])) {
        $newStatus = $_POST['status'];
        $pdo->prepare('UPDATE inquiries SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
        flash_set('success', 'Marked as ' . strtolower($statuses[$newStatus]) . '.');
        // "Mark as unread" goes back to the list (opening the page again would mark it read)
        header('Location: ' . ($newStatus === 'new' ? 'inquiries.php' : 'inquiry-view.php?id=' . $id));
        exit;
    }
    header('Location: inquiry-view.php?id=' . $id);
    exit;
}

// Opening a new inquiry marks it as read
if ($inq['status'] === 'new') {
    $pdo->prepare("UPDATE inquiries SET status = 'read' WHERE id = ?")->execute([$id]);
    $inq['status'] = 'read';
}

$waNumber = whatsapp_number($inq['phone']);
$mailto   = 'mailto:' . $inq['email']
          . '?subject=' . rawurlencode('Re: Your inquiry to ' . SITE_NAME)
          . '&body=' . rawurlencode('Dear ' . $inq['name'] . ",\n\nThank you for contacting " . SITE_NAME . ".\n\n");
$waLink   = $waNumber
          ? 'https://wa.me/' . $waNumber . '?text=' . rawurlencode('Hello ' . $inq['name'] . ', thank you for contacting ' . SITE_NAME . '.')
          : null;

$adminPageTitle = 'Inquiry';
$adminCurrent   = 'inquiries';
require __DIR__ . '/includes/admin-header.php';
?>

<?php flash_show(); ?>

<div class="mb-3">
  <a href="inquiries.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back to Inbox</a>
</div>

<div class="row g-4">

  <div class="col-lg-8">
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
          <div>
            <h5 class="mb-1"><?= e($inq['name']) ?></h5>
            <span class="badge cat-badge"><?= $inq['inquiry_type'] === 'consultation' ? 'Consultation request' : 'General inquiry' ?></span>
            <?= inquiry_badge($inq['status']) ?>
          </div>
          <span class="text-muted small"><?= e(date('d M Y, H:i', strtotime($inq['created_at']))) ?></span>
        </div>

        <?php if ($inq['service_title']): ?>
          <p class="mb-3"><strong>Service:</strong> <?= e($inq['service_title']) ?></p>
        <?php endif; ?>

        <div class="p-3 rounded" style="background:#f4f7f5;"><?= nl2br(e($inq['message'])) ?></div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-body p-4">
        <h6 class="mb-3">Contact details</h6>
        <p class="mb-2"><i class="bi bi-envelope me-2 text-success"></i><a href="<?= e($mailto) ?>"><?= e($inq['email']) ?></a></p>
        <?php if ($inq['phone']): ?>
          <p class="mb-2"><i class="bi bi-telephone me-2 text-success"></i><a href="<?= e(tel_href($inq['phone'])) ?>"><?= e($inq['phone']) ?></a></p>
        <?php endif; ?>
        <?php if ($inq['organization']): ?>
          <p class="mb-3"><i class="bi bi-building me-2 text-success"></i><?= e($inq['organization']) ?></p>
        <?php endif; ?>

        <a href="<?= e($mailto) ?>" class="btn btn-brand w-100 mb-2"><i class="bi bi-reply"></i> Reply by Email</a>
        <?php if ($waLink): ?>
          <a href="<?= e($waLink) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp w-100">
            <i class="bi bi-whatsapp"></i> Reply on WhatsApp
          </a>
        <?php endif; ?>
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <h6 class="mb-3">Status</h6>
        <form method="post" class="d-grid gap-2">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="status">
          <?php foreach ($statuses as $key => $label): ?>
            <?php if ($key !== $inq['status']): ?>
              <button type="submit" name="status" value="<?= e($key) ?>" class="btn btn-sm btn-outline-secondary">
                Mark as <?= e(strtolower($label)) ?>
              </button>
            <?php endif; ?>
          <?php endforeach; ?>
        </form>

        <hr>

        <form method="post" onsubmit="return confirm('Delete this inquiry permanently?');">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="delete">
          <button type="submit" class="btn btn-sm btn-outline-danger w-100"><i class="bi bi-trash"></i> Delete</button>
        </form>

        <p class="small text-muted mt-3 mb-0">IP address: <?= e($inq['ip_address'] ?: '-') ?></p>
      </div>
    </div>
  </div>

</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>