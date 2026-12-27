<?php
declare(strict_types=1);

return [
    'driver'      => (string)env('DB_DRIVER', 'mysql'),
    'host'        => (string)env('DB_HOST', '127.0.0.1'),
    'port'        => (int)env('DB_PORT', 3306),
    'database'    => (string)env('DB_DATABASE', ''),
    'username'    => (string)env('DB_USERNAME', ''),
    'password'    => (string)env('DB_PASSWORD', ''),
    'charset'     => (string)env('DB_CHARSET', 'utf8mb4'),
    'sqlite_path' => (string)env('DB_SQLITE_PATH', APP_ROOT . '/database/test.sqlite'),
];
