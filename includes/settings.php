<?php
// Reads one setting. All settings are loaded once per page, then cached.
function setting(string $key, string $default = ''): string {
    static $cache = null;

    if ($cache === null) {
        global $pdo;
        $cache = [];
        try {
            foreach ($pdo->query('SELECT setting_key, setting_value FROM settings') as $row) {
                $cache[$row['setting_key']] = (string) $row['setting_value'];
            }
        } catch (PDOException $e) {
            // The table may not exist yet: use defaults
        }
    }

    return array_key_exists($key, $cache) ? $cache[$key] : $default;
}