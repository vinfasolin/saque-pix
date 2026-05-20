<?php

declare(strict_types=1);

use App\Crontab\ProcessScheduledWithdrawsCrontab;
use Hyperf\Crontab\Crontab;

$getEnv = static function (string $key, mixed $default = null): mixed {
    $value = getenv($key);

    if ($value === false || $value === '') {
        return $default;
    }

    return $value;
};

return [
    'enable' => filter_var($getEnv('CRONTAB_ENABLE', true), FILTER_VALIDATE_BOOLEAN),

    'crontab' => [
        (new Crontab())
            ->setName('process_scheduled_withdraws')
            ->setType('callback')
            ->setRule('*/5 * * * * *')
            ->setCallback([ProcessScheduledWithdrawsCrontab::class, 'execute'])
            ->setMemo('Processa saques PIX agendados pendentes a cada 5 segundos')
            ->setEnable(true),
    ],
];