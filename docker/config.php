<?php
// Konfigurasi untuk Docker / Coolify.
// Semua nilai dibaca daripada pembolehubah persekitaran (Environment Variables)
// yang ditetapkan dalam Coolify. Tiada kata laluan disimpan dalam kod.

return [
    'db' => [
        'host'     => getenv('DB_HOST') ?: 'mysql',
        'dbname'   => getenv('DB_DATABASE') ?: 'ink_inventory',
        'username' => getenv('DB_USERNAME') ?: 'ink',
        'password' => getenv('DB_PASSWORD') ?: '',
    ],
    'smtp' => [
        'host'       => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
        'username'   => getenv('SMTP_USERNAME') ?: '',
        'password'   => getenv('SMTP_PASSWORD') ?: '',
        'encryption' => getenv('SMTP_ENCRYPTION') ?: 'starttls',
        'port'       => (int) (getenv('SMTP_PORT') ?: 587),
        'from_email' => getenv('SMTP_FROM_EMAIL') ?: '',
        'from_name'  => getenv('SMTP_FROM_NAME') ?: 'Sistem Dakwat MDM',
    ],
];
