<?php

declare(strict_types=1);

namespace App\Repository;

use App\Exception\AccountNotFoundException;
use App\Model\Account;

class AccountRepository
{
    public function findOrFail(string $accountId): Account
    {
        $account = Account::query()
            ->where('id', $accountId)
            ->first();

        if (! $account instanceof Account) {
            throw new AccountNotFoundException();
        }

        return $account;
    }

    public function lockByIdOrFail(string $accountId): Account
    {
        $account = Account::query()
            ->where('id', $accountId)
            ->lockForUpdate()
            ->first();

        if (! $account instanceof Account) {
            throw new AccountNotFoundException();
        }

        return $account;
    }

    public function save(Account $account): Account
    {
        $account->save();

        return $account;
    }
}