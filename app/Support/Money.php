<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

class Money
{
    private const MONEY_PATTERN = '/^\d{1,13}(\.\d{1,2})?$/';

    public static function normalize(string|int|float $value): string
    {
        $value = trim((string) $value);

        if (! preg_match(self::MONEY_PATTERN, $value)) {
            throw new InvalidArgumentException(
                'Valor monetário inválido. Use ponto como separador decimal, no máximo 13 dígitos inteiros e 2 casas decimais.'
            );
        }

        return bcadd($value, '0', 2);
    }

    public static function greaterThanOrEqual(string|int|float $left, string|int|float $right): bool
    {
        return bccomp(self::normalize($left), self::normalize($right), 2) >= 0;
    }

    public static function subtract(string|int|float $left, string|int|float $right): string
    {
        $result = bcsub(self::normalize($left), self::normalize($right), 2);

        if (bccomp($result, '0.00', 2) < 0) {
            throw new InvalidArgumentException('Resultado monetário não pode ser negativo.');
        }

        return $result;
    }
}