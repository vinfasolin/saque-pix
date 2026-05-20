<?php

declare(strict_types=1);

use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Level;

$getEnv = static function (string $key, mixed $default = null): mixed {
    $value = getenv($key);

    if ($value === false || $value === '') {
        return $default;
    }

    return $value;
};

$level = Level::fromName(strtoupper((string) $getEnv('LOG_LEVEL', 'info')));

return [
    'default' => [
        'handler' => [
            'class' => StreamHandler::class,
            'constructor' => [
                'stream' => BASE_PATH . '/runtime/logs/hyperf.log',
                'level' => $level,
            ],
            'formatter' => [
                'class' => JsonFormatter::class,
                'constructor' => [],
            ],
        ],
    ],
];