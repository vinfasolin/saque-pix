<?php

declare(strict_types=1);

if (! function_exists('env')) {
    /**
     * Lê variáveis de ambiente de forma segura para os arquivos de configuração.
     *
     * Mantém compatibilidade com o padrão comum do Hyperf/Laravel sem depender
     * de helpers externos estarem carregados antes da configuração da aplicação.
     */
    function env(string $key, mixed $default = null): mixed
    {
        $value = getenv($key);

        if ($value === false || $value === '') {
            return $default;
        }

        $lowerValue = strtolower((string) $value);

        return match ($lowerValue) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => $value,
        };
    }
}