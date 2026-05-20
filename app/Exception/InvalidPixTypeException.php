<?php

declare(strict_types=1);

namespace App\Exception;

class InvalidPixTypeException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Atualmente só é permitido saque PIX para chave do tipo e-mail.', 422, 'INVALID_PIX_TYPE');
    }
}
