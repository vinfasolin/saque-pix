<?php

declare(strict_types=1);

$getEnv = static function (string $key, mixed $default = null): mixed {
    $value = getenv($key);

    if ($value === false || $value === '') {
        return $default;
    }

    return $value;
};

return [
    'app_name' => $getEnv('APP_NAME', 'saque-pix'),
    'app_env' => $getEnv('APP_ENV', 'dev'),
    'timezone' => $getEnv('APP_TIMEZONE', 'America/Sao_Paulo'),
    'scan' => [
        'paths' => [
            BASE_PATH . '/app',
        ],
        'ignore_annotations' => [],
    ],
];