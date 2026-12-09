<?php
require_once __DIR__ . '/../../includes/config.php';   // also loads db, settings and functions
require_once __DIR__ . '/../../includes/session.php';

function is_logged_in(): bool {
    return !empty($_SESSION['admin_id']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }

    // Idle timeout: 30 minutes without activity logs the admin out
    if (time() - (int) ($_SESSION['last_active'] ?? 0) > 1800) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . BASE_URL . '/admin/login.php?expired=1');
        exit;
    }
    $_SESSION['last_active'] = time();
}