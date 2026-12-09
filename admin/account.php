<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$stmt = $pdo->prepare('SELECT id, username, full_name, password_hash FROM admins WHERE id = ?');
$stmt->execute([(int) $_SESSION['admin_id']]);
$admin = $stmt->fetch();

if (!$admin) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

$errors   = [];
$fullName = $admin['full_name'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $errors[] = 'Invalid request. Please refresh the page and try again.';

    } elseif (($_POST['action'] ?? '') === 'profile') {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
            $errors[] = 'Display name must be between 2 and 100 characters.';
        } else {
            $pdo->prepare('UPDATE admins SET full_name = ? WHERE id = ?')->execute([$fullName, $admin['id']]);
            $_SESSION['admin_name'] = $fullName;
            flash_set('success', 'Display name updated.');
            header('Location: account.php');
            exit;
        }

    } elseif (($_POST['action'] ?? '') === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($current, $admin['password_hash'])) {
            $errors[] = 'Your current password is not correct.';
        } elseif (strlen($new) < 10) {
            $errors[] = 'The new password must be at least 10 characters long.';
        } elseif (strlen($new) > 72) {
            $errors[] = 'The new password must be 72 characters or fewer.';
        } elseif (!preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) {
            $errors[] = 'The new password must contain letters and at least one number.';
        } elseif ($new === $current) {
            $errors[] = 'The new password must be different from the current one.';
        } elseif (strcasecmp($new, $admin['username']) === 0) {
            $errors[] = 'The password must not be the same as the username.';
        } elseif ($new !== $confirm) {
            $errors[] = 'The two new passwords do not match.';
        } else {
            $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
            session_regenerate_id(true);
            flash_set('success', 'Password changed successfully.');
            header('Location: account.php');
            exit;
        }
    }
}

$adminPageTitle = 'My Account';
$adminCurrent   = 'account';
require __DIR__ . '/includes/admin-header.php';
?>

<?php flash_show(); ?>

<?php if ($errors): ?>
  <div class="alert alert-danger">
    <ul class="mb-0">
      <?php foreach ($errors as $err): ?>
        <li><?= e($err) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="row g-4">
  <div class="col-lg-6">
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <h5 class="mb-3">Profile</h5>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="profile">

          <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" class="form-control" value="<?= e($admin['username']) ?>" disabled>
          </div>
          <div class="mb-3">
            <label class="form-label" for="full_name">Display name</label>
            <input type="text" class="form-control" id="full_name" name="full_name" maxlength="100"
                   value="<?= e($fullName) ?>" required>
          </div>
          <button type="submit" class="btn btn-brand"><i class="bi bi-check-lg"></i> Save</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card border-0 shadow-sm">
      <div class="card-body p-4">
        <h5 class="mb-3">Change password</h5>
        <form method="post" autocomplete="off">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="password">

          <div class="mb-3">
            <label class="form-label" for="current_password">Current password</label>
            <input type="password" class="form-control" id="current_password" name="current_password" autocomplete="current-password" required>
          </div>
          <div class="mb-3">
            <label class="form-label" for="new_password">New password</label>
            <input type="password" class="form-control" id="new_password" name="new_password" autocomplete="new-password" minlength="10" required>
            <div class="form-text">At least 10 characters, with letters and numbers.</div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="confirm_password">Repeat new password</label>
            <input type="password" class="form-control" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
          </div>
          <button type="submit" class="btn btn-brand"><i class="bi bi-key"></i> Change Password</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/admin-footer.php'; ?>