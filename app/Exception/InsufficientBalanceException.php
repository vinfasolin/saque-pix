<?php

declare(strict_types=1);

namespace App\Exception;

class InsufficientBalanceException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Saldo insuficiente para realizar o saque.', 409, 'INSUFFICIENT_BALANCE');
    }
}
