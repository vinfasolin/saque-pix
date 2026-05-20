<?php

declare(strict_types=1);

$getEnv = static function (string $key, mixed $default = null): mixed {
    $value = getenv($key);

    if ($value === false || $value === '') {
        return $default;
    }

    return $value;
};

$getEnvBool = static function (string $key, bool $default = false) use ($getEnv): bool {
    return filter_var($getEnv($key, $default), FILTER_VALIDATE_BOOLEAN);
};

$getEnvInt = static function (string $key, int $default) use ($getEnv): int {
    return (int) $getEnv($key, $default);
};

$getEnvFloat = static function (string $key, float $default) use ($getEnv): float {
    return (float) $getEnv($key, $default);
};

$options = [
    \PDO::ATTR_CASE => \PDO::CASE_NATURAL,
    \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
    \PDO::ATTR_ORACLE_NULLS => \PDO::NULL_NATURAL,
    \PDO::ATTR_STRINGIFY_FETCHES => false,
    \PDO::ATTR_EMULATE_PREPARES => false,
];

$sslCa = $getEnv('DB_SSL_CA', '');

if (is_string($sslCa) && $sslCa !== '') {
    $options[\PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
    $options[\PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = $getEnvBool(
        'DB_SSL_VERIFY_SERVER_CERT',
        false
    );
}

return [
    'default' => [
        'driver' => $getEnv('DB_DRIVER', 'mysql'),
        'host' => $getEnv('DB_HOST', 'mysql'),
        'database' => $getEnv('DB_DATABASE', 'saque_pix'),
        'port' => $getEnvInt('DB_PORT', 3306),
        'username' => $getEnv('DB_USERNAME', 'saque_pix_user'),
        'password' => $getEnv('DB_PASSWORD', ''),
        'charset' => $getEnv('DB_CHARSET', 'utf8mb4'),
        'collation' => $getEnv('DB_COLLATION', 'utf8mb4_unicode_ci'),
        'prefix' => $getEnv('DB_PREFIX', ''),
        'pool' => [
            'min_connections' => $getEnvInt('DB_POOL_MIN_CONNECTIONS', 1),
            'max_connections' => $getEnvInt('DB_POOL_MAX_CONNECTIONS', 10),
            'connect_timeout' => $getEnvFloat('DB_POOL_CONNECT_TIMEOUT', 10.0),
            'wait_timeout' => $getEnvFloat('DB_POOL_WAIT_TIMEOUT', 3.0),
            'heartbeat' => -1,
            'max_idle_time' => $getEnvFloat('DB_POOL_MAX_IDLE_TIME', 60.0),
        ],
        'options' => $options,
        'commands' => [
            'gen:model' => [
                'path' => 'app/Model',
                'force_casts' => true,
                'inheritance' => 'Model',
            ],
        ],
    ],
];