<?php

declare(strict_types=1);

use App\Controller\AccountWithdrawController;
use App\Controller\HealthController;
use Hyperf\HttpServer\Router\Router;

Router::get('/health', [HealthController::class, 'index']);
Router::post('/account/{accountId}/balance/withdraw', [AccountWithdrawController::class, 'withdraw']);

// Rotas auxiliares úteis para avaliação manual do case.
Router::get('/account/{accountId}/withdraws', [AccountWithdrawController::class, 'index']);
Router::get('/account/{accountId}/withdraws/{withdrawId}', [AccountWithdrawController::class, 'show']);
