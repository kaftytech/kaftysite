<?php
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

return [
    'smtp_host'       => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
    'smtp_port'       => (int) (getenv('SMTP_PORT') ?: 587),
    'smtp_encryption' => getenv('SMTP_ENCRYPTION') ?: 'tls',
    'smtp_user'       => getenv('SMTP_USER') ?: 'your-email@gmail.com',
    'smtp_pass'       => getenv('SMTP_PASS') ?: 'your-gmail-app-password',
    'mail_from'       => getenv('MAIL_FROM') ?: 'your-email@gmail.com',
    'mail_from_name'  => getenv('MAIL_FROM_NAME') ?: 'Kafty Technologies Website',
    'mail_to'         => getenv('MAIL_TO') ?: 'recipient@gmail.com',
];
