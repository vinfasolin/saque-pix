<?php

declare(strict_types=1);

namespace App\Exception;

class UnsupportedWithdrawMethodException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Método de saque não suportado.', 422, 'UNSUPPORTED_WITHDRAW_METHOD');
    }
}
