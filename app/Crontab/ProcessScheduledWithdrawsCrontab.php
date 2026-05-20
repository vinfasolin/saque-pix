<?php

declare(strict_types=1);

namespace App\Crontab;

use App\Service\Withdraw\ProcessScheduledWithdrawsService;

class ProcessScheduledWithdrawsCrontab
{
    public function __construct(
        private readonly ProcessScheduledWithdrawsService $service
    ) {
    }

    public function execute(): void
    {
        $this->service->processDue();
    }
}