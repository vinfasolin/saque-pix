<?php

declare(strict_types=1);

namespace App\Service\Withdraw;

use App\Model\AccountWithdraw;
use App\Support\Money;

class WithdrawResponseFactory
{
    public function make(AccountWithdraw $withdraw): array
    {
        if (! $withdraw->relationLoaded('pix')) {
            $withdraw->load(['pix']);
        }

        return [
            'id' => $withdraw->id,
            'account_id' => $withdraw->account_id,
            'method' => $withdraw->method,
            'amount' => Money::normalize((string) $withdraw->amount),
            'scheduled' => (bool) $withdraw->scheduled,
            'scheduled_for' => $withdraw->scheduled_for?->format('Y-m-d H:i:s'),
            'done' => (bool) $withdraw->done,
            'error' => (bool) $withdraw->error,
            'error_reason' => $withdraw->error_reason,
            'processed_at' => $withdraw->processed_at?->format('Y-m-d H:i:s'),
            'email_sent' => (bool) $withdraw->email_sent,
            'email_error' => $withdraw->email_error,
            'pix' => $withdraw->pix ? [
                'type' => $withdraw->pix->type,
                'key' => $withdraw->pix->key,
            ] : null,
            'created_at' => $withdraw->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $withdraw->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}