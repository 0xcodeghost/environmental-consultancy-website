<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error       = '';
$ip          = substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45);
$maxPerIp    = 5;                                        // failed attempts allowed from one address
$maxPerUser  = 10;                                       // failed attempts allowed for one username
$windowStart = date('Y-m-d H:i:s', time() - 900);        // the last 15 minutes

if (isset($_GET['expired'])) {
    $error = 'Your session expired. Please log in again.';
}

// Tidy up old records
$pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')
    ->execute([date('Y-m-d H:i:s', time() - 86400)]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at > ?');
    $stmt->execute([$ip, $windowStart]);
    $ipFails = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE username = ? AND attempted_at > ?');
    $stmt->execute([mb_substr($username, 0, 50), $windowStart]);
    $userFails = (int) $stmt->fetchColumn();

    if ($ipFails >= $maxPerIp || $userFails >= $maxPerUser) {
        $error = 'Too many failed attempts. Please wait 15 minutes and try again.';

    } elseif (!csrf_check($_POST['csrf'] ?? null)) {
        $error = 'Invalid request. Please refresh the page and try again.';

    } else {
        $stmt = $pdo->prepare('SELECT id, full_name, password_hash FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin) {
            $ok = password_verify($password, $admin['password_hash']);
        } else {
            // Do the same amount of work, so the response time does not reveal whether the username exists
            password_hash($password, PASSWORD_DEFAULT);
            $ok = false;
        }

        if ($ok) {
            $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = ?')->execute([$ip]);
            session_regenerate_id(true);
            $_SESSION['admin_id']    = $admin['id'];
            $_SESSION['admin_name']  = $admin['full_name'];
            $_SESSION['last_active'] = time();
            header('Location: index.php');
            exit;
        }

        $pdo->prepare('INSERT INTO login_attempts (ip_address, username, attempted_at) VALUES (?, ?, ?)')
            ->execute([$ip, mb_substr($username, 0, 50), date('Y-m-d H:i:s')]);
        usleep(500000);
        $error = 'Incorrect username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin Login | <?= e(SITE_NAME) ?></title>
    <?= favicon_links() ?>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="login-page">
  <div class="container px-3">
    <div class="card login-card mx-auto">
      <div class="card-body p-4 p-md-5">
                <?= site_logo('logo.png', 'login-logo', SITE_NAME) ?>
        <h3 class="text-center mb-1">Admin Login</h3>
        <p class="text-center text-muted mb-4"><?= e(SITE_NAME) ?></p>

        <?php if ($error): ?>
          <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

          <div class="mb-3">
            <label class="form-label" for="username">Username</label>
            <input type="text" class="form-control" id="username" name="username" autocomplete="username" required autofocus>
          </div>

          <div class="mb-4">
            <label class="form-label" for="password">Password</label>
            <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
          </div>

          <button type="submit" class="btn btn-brand w-100">Log In</button>
        </form>
      </div>
    </div>
  </div>
</body>
</html>