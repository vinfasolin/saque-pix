<?php

declare(strict_types=1);

namespace App\Enum;

enum WithdrawErrorReason: string
{
    case INSUFFICIENT_BALANCE = 'INSUFFICIENT_BALANCE';
}
