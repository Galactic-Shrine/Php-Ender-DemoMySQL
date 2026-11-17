<?php
declare(strict_types=1);
return ['doctrine' => [
    'label' => 'MySQL',
    'connection' => ['driver' => 'pdo_mysql', 'host' => '%env(DB_HOST)%', 'port' => '%env(DB_PORT)%',
        'dbname' => '%env(DB_NAME)%', 'user' => '%env(DB_USER)%', 'password' => '%env(DB_PASSWORD)%', 'charset' => 'utf8mb4'],
]];
