<?php

declare(strict_types=1);

use App\Exception\Handler\BusinessExceptionHandler;
use Hyperf\HttpServer\Exception\Handler\HttpExceptionHandler;
use Hyperf\Validation\ValidationExceptionHandler;

return [
    'handler' => [
        'http' => [
            BusinessExceptionHandler::class,
            ValidationExceptionHandler::class,
            HttpExceptionHandler::class,
        ],
    ],
];
