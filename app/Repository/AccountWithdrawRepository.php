<?php

declare(strict_types=1);

namespace App\Repository;

use App\Exception\BusinessException;
use App\Model\AccountWithdraw;
use Hyperf\Database\Model\Collection;

class AccountWithdrawRepository
{
    public function create(array $data): AccountWithdraw
    {
        return AccountWithdraw::query()->create($data);
    }

    public function findWithPixOrFail(string $withdrawId): AccountWithdraw
    {
        $withdraw = AccountWithdraw::query()
            ->with(['pix'])
            ->where('id', $withdrawId)
            ->first();

        if (! $withdraw instanceof AccountWithdraw) {
            throw new class () extends BusinessException {
                public function __construct()
                {
                    parent::__construct('Saque não encontrado.', 404, 'WITHDRAW_NOT_FOUND');
                }
            };
        }

        return $withdraw;
    }

    public function findByAccountOrFail(string $accountId, string $withdrawId): AccountWithdraw
    {
        $withdraw = AccountWithdraw::query()
            ->with(['pix'])
            ->where('account_id', $accountId)
            ->where('id', $withdrawId)
            ->first();

        if (! $withdraw instanceof AccountWithdraw) {
            throw new class () extends BusinessException {
                public function __construct()
                {
                    parent::__construct('Saque não encontrado para esta conta.', 404, 'WITHDRAW_NOT_FOUND');
                }
            };
        }

        return $withdraw;
    }

    public function listByAccount(string $accountId, int $limit = 50): Collection
    {
        return AccountWithdraw::query()
            ->with(['pix']) // evita N+1 ao listar saques com dados PIX
            ->where('account_id', $accountId)
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();
    }

    public function dueScheduledIds(int $limit = 50): array
    {
        return AccountWithdraw::query()
            ->where('scheduled', true)
            ->where('done', false)
            ->where('scheduled_for', '<=', date('Y-m-d H:i:s'))
            ->orderBy('scheduled_for')
            ->limit($limit)
            ->pluck('id')
            ->all();
    }
}
