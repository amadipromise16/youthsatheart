<?php
declare(strict_types=1);

return [
    'driver'       => (string)env('MAIL_DRIVER', 'smtp'),
    'from_address' => (string)env('MAIL_FROM_ADDRESS', 'no-reply@youthsatheart.org'),
    'from_name'    => (string)env('MAIL_FROM_NAME', 'Youths at Heart Corporation'),
    'smtp' => [
        'host'       => (string)env('SMTP_HOST', 'smtp.hostinger.com'),
        'port'       => (int)env('SMTP_PORT', 465),
        'encryption' => (string)env('SMTP_ENCRYPTION', 'ssl'),
        'username'   => (string)env('SMTP_USERNAME', ''),
        'password'   => (string)env('SMTP_PASSWORD', ''),
        'timeout'    => 15,
    ],
    'resend_api_key' => (string)env('RESEND_API_KEY', ''),
];
