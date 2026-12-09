<?php
// Usage (command line only):
//   php database/create-admin.php <username> "<Full Name>" "<password>"

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this script from the command line.');
}

require __DIR__ . '/../includes/db.php';

[$script, $username, $fullName, $password] = array_pad($argv, 4, null);

if (!$username || !$fullName || !$password) {
    fwrite(STDERR, "Usage: php database/create-admin.php <username> \"<Full Name>\" \"<password>\"\n");
    exit(1);
}
if (strlen($password) < 10) {
    fwrite(STDERR, "The password must be at least 10 characters.\n");
    exit(1);
}

$stmt = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE username = ?');
$stmt->execute([$username]);
if ((int) $stmt->fetchColumn() > 0) {
    fwrite(STDERR, "This username already exists.\n");
    exit(1);
}

$pdo->prepare('INSERT INTO admins (username, password_hash, full_name) VALUES (?, ?, ?)')
    ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName]);

echo "Admin '$username' created.\n";