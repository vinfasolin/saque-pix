<?php

declare(strict_types=1);

namespace App\Exception;

class AccountNotFoundException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Conta não encontrada.', 404, 'ACCOUNT_NOT_FOUND');
    }
}
