<?php

declare(strict_types=1);

namespace App\Service\Withdraw;

use App\Enum\WithdrawErrorReason;
use App\Model\AccountWithdraw;
use App\Repository\AccountRepository;
use App\Repository\AccountWithdrawRepository;
use App\Service\Notification\WithdrawNotificationService;
use App\Support\Money;
use Hyperf\DbConnection\Db;
use Hyperf\Logger\LoggerFactory;
use Psr\Log\LoggerInterface;

class ProcessWithdrawService
{
    private LoggerInterface $logger;

    public function __construct(
        private readonly AccountRepository $accountRepository,
        private readonly AccountWithdrawRepository $withdrawRepository,
        private readonly WithdrawNotificationService $notificationService,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->get('withdraw');
    }

    public function process(string $withdrawId): ?AccountWithdraw
    {
        $shouldNotify = false;

        $withdraw = Db::transaction(function () use ($withdrawId, &$shouldNotify) {
            $withdraw = AccountWithdraw::query()
                ->where('id', $withdrawId)
                ->where('done', false)
                ->lockForUpdate()
                ->first();

            if (! $withdraw instanceof AccountWithdraw) {
                return AccountWithdraw::query()->with(['pix'])->where('id', $withdrawId)->first();
            }

            $account = $this->accountRepository->lockByIdOrFail($withdraw->account_id);

            if (! Money::greaterThanOrEqual((string) $account->balance, (string) $withdraw->amount)) {
                $withdraw->done = true;
                $withdraw->error = true;
                $withdraw->error_reason = WithdrawErrorReason::INSUFFICIENT_BALANCE->value;
                $withdraw->processed_at = date('Y-m-d H:i:s');
                $withdraw->save();

                $this->logger->warning('withdraw_processing_failed_insufficient_balance', [
                    'withdraw_id' => $withdraw->id,
                    'account_id' => $withdraw->account_id,
                    'amount' => (string) $withdraw->amount,
                ]);

                return $withdraw;
            }

            $account->balance = Money::subtract((string) $account->balance, (string) $withdraw->amount);
            $this->accountRepository->save($account);

            $withdraw->done = true;
            $withdraw->error = false;
            $withdraw->error_reason = null;
            $withdraw->processed_at = date('Y-m-d H:i:s');
            $withdraw->save();

            $shouldNotify = true;

            $this->logger->info('withdraw_processed_successfully', [
                'withdraw_id' => $withdraw->id,
                'account_id' => $withdraw->account_id,
                'amount' => (string) $withdraw->amount,
            ]);

            return $withdraw;
        });

        if ($withdraw instanceof AccountWithdraw && $shouldNotify) {
            $this->notificationService->sendWithdrawProcessedEmail($withdraw->id);
        }

        return $withdraw instanceof AccountWithdraw
            ? $this->withdrawRepository->findWithPixOrFail($withdraw->id)
            : null;
    }
}
