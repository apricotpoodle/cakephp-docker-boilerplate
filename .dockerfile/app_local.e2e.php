<?php
declare(strict_types=1);

use Cake\Core\env;

return [
    'debug' => false,
    'Security' => [
        'salt' => env('E2E_SECURITY_SALT'),
    ],
    'Datasources' => [
        'default' => [
            'host' => env('E2E_MYSQL_HOST', 'mysql'),
            'username' => env('E2E_MYSQL_USER'),
            'password' => env('E2E_MYSQL_PASSWORD'),
            'database' => env('E2E_MYSQL_DATABASE'),
            'url' => null,
        ],
    ],
    'EmailTransport' => [
        'default' => [
            'className' => 'Cake\\Mailer\\Transport\\SmtpTransport',
            'host' => 'mailpit',
            'port' => 1025,
            'timeout' => 10,
            'username' => null,
            'password' => null,
            'client' => null,
            'tls' => false,
            'keepAlive' => false,
        ],
    ],
];
