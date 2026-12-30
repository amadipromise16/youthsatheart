<?php
declare(strict_types=1);

return [
    'name'        => (string)env('APP_NAME', 'Youths at Heart Corporation'),
    'slogan'      => 'Rooted in culture. Rising with purpose.',
    'env'         => (string)env('APP_ENV', 'production'),
    'debug'       => (bool)env('APP_DEBUG', false),
    'url'         => rtrim((string)env('APP_URL', 'https://youthsatheart.org'), '/'),
    'force_https' => (bool)env('FORCE_HTTPS', true),
    'key'         => (string)env('APP_KEY', ''),
    'org_email'   => (string)env('ORG_EMAIL', 'info@youthsatheart.org'),
    'admin_notification_email' => (string)env('ADMIN_NOTIFICATION_EMAIL', (string)env('ORG_EMAIL', 'youthatheart@gmail.com')),
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string)env('ALLOWED_ORIGINS', ''))))),
    'password_reset_ttl_minutes' => max(10, (int)env('PASSWORD_RESET_TTL_MINUTES', 30)),
    'org_phone'   => (string)env('ORG_PHONE', '469-364-0694'),
    'org_address' => (string)env('ORG_MAILING_ADDRESS', 'P.O. Box 550221, Dallas, TX 75355-0221'),
    'newsletter_double_opt_in'   => (bool)env('NEWSLETTER_DOUBLE_OPT_IN', true),
    'newsletter_token_ttl_hours' => (int)env('NEWSLETTER_TOKEN_TTL_HOURS', 48),
];
