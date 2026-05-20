<?php

declare(strict_types=1);

namespace App\Service\Withdraw;

use App\Enum\PixKeyType;
use App\Enum\WithdrawMethod;
use App\Exception\InsufficientBalanceException;
use App\Exception\InvalidPixTypeException;
use App\Exception\InvalidScheduleDateException;
use App\Exception\UnsupportedWithdrawMethodException;
use App\Model\AccountWithdraw;
use App\Repository\AccountRepository;
use App\Repository\AccountWithdrawPixRepository;
use App\Repository\AccountWithdrawRepository;
use App\Service\Notification\WithdrawNotificationService;
use App\Support\Money;
use App\Support\Uuid;
use Carbon\Carbon;
use Hyperf\Context\Context;
use Hyperf\DbConnection\Db;
use Hyperf\Logger\LoggerFactory;
use Psr\Log\LoggerInterface;

class CreateWithdrawService
{
    private LoggerInterface $logger;

    public function __construct(
        private readonly AccountRepository $accountRepository,
        private readonly AccountWithdrawRepository $withdrawRepository,
        private readonly AccountWithdrawPixRepository $pixRepository,
        private readonly WithdrawNotificationService $notificationService,
        LoggerFactory $loggerFactory,
    ) {
        $this->logger = $loggerFactory->get('withdraw');
    }

    public function create(string $accountId, array $payload): AccountWithdraw
    {
        $method = strtoupper((string) $payload['method']);
        if ($method !== WithdrawMethod::PIX->value) {
            throw new UnsupportedWithdrawMethodException();
        }

        $pixType = strtolower((string) $payload['pix']['type']);
        if ($pixType !== PixKeyType::EMAIL->value) {
            throw new InvalidPixTypeException();
        }

        $amount = Money::normalize((string) $payload['amount']);
        $schedule = $payload['schedule'] ?? null;

        $this->logger->info('withdraw_create_requested', [
            'request_id' => Context::get('request_id'),
            'account_id' => $accountId,
            'amount' => $amount,
            'method' => $method,
            'scheduled' => $schedule !== null,
        ]);

        if ($schedule !== null && trim((string) $schedule) !== '') {
            return $this->schedule($accountId, $method, $pixType, (string) $payload['pix']['key'], $amount, (string) $schedule);
        }

        return $this->immediate($accountId, $method, $pixType, (string) $payload['pix']['key'], $amount);
    }

    private function schedule(string $accountId, string $method, string $pixType, string $pixKey, string $amount, string $schedule): AccountWithdraw
    {
        $scheduledFor = Carbon::createFromFormat('Y-m-d H:i', $schedule, env('APP_TIMEZONE', 'America/Sao_Paulo'));

        if ($scheduledFor === false || $scheduledFor->lessThanOrEqualTo(Carbon::now(env('APP_TIMEZONE', 'America/Sao_Paulo')))) {
            throw new InvalidScheduleDateException();
        }

        $withdraw = Db::transaction(function () use ($accountId, $method, $pixType, $pixKey, $amount, $scheduledFor) {
            // Garante que a conta existe. Não bloqueia saldo porque saque agendado não reserva saldo.
            $this->accountRepository->findOrFail($accountId);

            $withdraw = $this->withdrawRepository->create([
                'id' => Uuid::v4(),
                'account_id' => $accountId,
                'method' => $method,
                'amount' => $amount,
                'scheduled' => true,
                'scheduled_for' => $scheduledFor->format('Y-m-d H:i:s'),
                'done' => false,
                'error' => false,
                'error_reason' => null,
                'processed_at' => null,
                'email_sent' => false,
                'email_error' => null,
            ]);

            $this->pixRepository->create([
                'account_withdraw_id' => $withdraw->id,
                'type' => $pixType,
                'key' => $pixKey,
            ]);

            return $withdraw;
        });

        $this->logger->info('withdraw_scheduled_created', [
            'request_id' => Context::get('request_id'),
            'withdraw_id' => $withdraw->id,
            'account_id' => $accountId,
            'scheduled_for' => $scheduledFor->format('Y-m-d H:i:s'),
        ]);

        return $this->withdrawRepository->findWithPixOrFail($withdraw->id);
    }

    private function immediate(string $accountId, string $method, string $pixType, string $pixKey, string $amount): AccountWithdraw
    {
        $withdraw = Db::transaction(function () use ($accountId, $method, $pixType, $pixKey, $amount) {
            $account = $this->accountRepository->lockByIdOrFail($accountId);

            if (! Money::greaterThanOrEqual((string) $account->balance, $amount)) {
                throw new InsufficientBalanceException();
            }

            $withdraw = $this->withdrawRepository->create([
                'id' => Uuid::v4(),
                'account_id' => $accountId,
                'method' => $method,
                'amount' => $amount,
                'scheduled' => false,
                'scheduled_for' => null,
                'done' => false,
                'error' => false,
                'error_reason' => null,
                'processed_at' => null,
                'email_sent' => false,
                'email_error' => null,
            ]);

            $this->pixRepository->create([
                'account_withdraw_id' => $withdraw->id,
                'type' => $pixType,
                'key' => $pixKey,
            ]);

            $account->balance = Money::subtract((string) $account->balance, $amount);
            $this->accountRepository->save($account);

            $withdraw->done = true;
            $withdraw->error = false;
            $withdraw->error_reason = null;
            $withdraw->processed_at = date('Y-m-d H:i:s');
            $withdraw->save();

            return $withdraw;
        });

        // Envio externo fora da transação para não manter lock aberto esperando SMTP.
        $this->notificationService->sendWithdrawProcessedEmail($withdraw->id);

        $this->logger->info('withdraw_immediate_processed', [
            'request_id' => Context::get('request_id'),
            'withdraw_id' => $withdraw->id,
            'account_id' => $accountId,
            'amount' => $amount,
        ]);

        return $this->withdrawRepository->findWithPixOrFail($withdraw->id);
    }
}
