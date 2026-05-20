<?php

declare(strict_types=1);

namespace App\Service\Withdraw;

use App\Repository\AccountWithdrawRepository;
use Hyperf\Logger\LoggerFactory;
use Psr\Log\LoggerInterface;
use Throwable;

class ProcessScheduledWithdrawsService
{
    private LoggerInterface $logger;

    public function __construct(
        private readonly AccountWithdrawRepository $withdrawRepository,
        private readonly ProcessWithdrawService $processWithdrawService,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->get('withdraw');
    }

    public function processDue(): int
    {
        $limit = (int) env('SCHEDULED_WITHDRAW_BATCH_SIZE', 50);
        $withdrawIds = $this->withdrawRepository->dueScheduledIds($limit);

        $this->logger->info('scheduled_withdraw_cron_started', [
            'count' => count($withdrawIds),
            'limit' => $limit,
        ]);

        $processed = 0;

        foreach ($withdrawIds as $withdrawId) {
            try {
                $this->processWithdrawService->process((string) $withdrawId);
                ++$processed;
            } catch (Throwable $exception) {
                $this->logger->error('scheduled_withdraw_processing_error', [
                    'withdraw_id' => $withdrawId,
                    'exception' => $exception::class,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        $this->logger->info('scheduled_withdraw_cron_finished', [
            'processed' => $processed,
        ]);

        return $processed;
    }
}
