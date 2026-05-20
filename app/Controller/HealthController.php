<?php

declare(strict_types=1);

namespace App\Controller;

use Hyperf\HttpServer\Contract\ResponseInterface;
use Psr\Http\Message\ResponseInterface as PsrResponseInterface;

class HealthController
{
    public function __construct(private readonly ResponseInterface $response)
    {
    }

    public function index(): PsrResponseInterface
    {
        return $this->response->json([
            'ok' => true,
            'service' => 'saque-pix',
            'framework' => 'hyperf-3',
            'time' => date('c'),
        ]);
    }
}
