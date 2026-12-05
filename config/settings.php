<?php
if (!function_exists('setting')) {

    function settings_schema(): array {
        return [
            'store_name'          => ['CreativeKit3A', 'text',   'Store name'],
            'support_email'       => ['salesandmarketing@creativekit3a.com', 'email', 'Support email'],
            'registration_open'   => ['1', 'bool',   'Customer registration'],
            'maintenance_mode'    => ['0', 'bool',   'Maintenance mode'],
            'maintenance_message' => ['The quote desk is closed for maintenance. Please check back shortly.', 'text', 'Maintenance message'],
            'quote_min_qty'       => ['10', 'int',   'Minimum quote quantity'],
            'session_hours'       => ['8',  'int',   'Staff session length (hours)'],
        ];
    }

    function settings_all(): array {
        static $cache = null;
        if ($cache !== null) return $cache;
        $cache = array_map(fn($row) => $row[0], settings_schema());
        $pdo = function_exists('get_db') ? get_db() : null;
        if ($pdo) {
            try {
                foreach ($pdo->query('SELECT setting_key, setting_value FROM system_settings') as $r) {
                    $cache[$r['setting_key']] = $r['setting_value'];
                }
            } catch (PDOException $e) {
            }
        }
        return $cache;
    }

    function setting(string $key): string {
        return (string)(settings_all()[$key] ?? '');
    }

    function setting_on(string $key): bool {
        return setting($key) === '1';
    }
}
