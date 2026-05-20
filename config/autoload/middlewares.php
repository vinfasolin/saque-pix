<?php

declare(strict_types=1);

use App\Middleware\RequestIdMiddleware;

return [
    'http' => [
        RequestIdMiddleware::class,
    ],
];
