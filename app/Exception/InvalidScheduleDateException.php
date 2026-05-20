<?php

declare(strict_types=1);

namespace App\Exception;

class InvalidScheduleDateException extends BusinessException
{
    public function __construct()
    {
        parent::__construct('Não é permitido agendar saque para uma data no passado.', 422, 'INVALID_SCHEDULE_DATE');
    }
}
