<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\AccountWithdrawRepository;
use App\Request\CreateAccountWithdrawRequest;
use App\Service\Withdraw\CreateWithdrawService;
use App\Service\Withdraw\WithdrawResponseFactory;
use Hyperf\HttpServer\Contract\ResponseInterface;
use Psr\Http\Message\ResponseInterface as PsrResponseInterface;

class AccountWithdrawController
{
    public function __construct(
        private readonly ResponseInterface $response,
        private readonly CreateWithdrawService $createWithdrawService,
        private readonly AccountWithdrawRepository $withdrawRepository,
        private readonly WithdrawResponseFactory $responseFactory,
    ) {
    }

    public function withdraw(string $accountId, CreateAccountWithdrawRequest $request): PsrResponseInterface
    {
        $withdraw = $this->createWithdrawService->create($accountId, $request->validated());

        return $this->response
            ->json(['data' => $this->responseFactory->make($withdraw)])
            ->withStatus(201);
    }

    public function index(string $accountId): PsrResponseInterface
    {
        $withdraws = $this->withdrawRepository->listByAccount($accountId, 50);

        return $this->response->json([
            'data' => array_map(
                fn ($withdraw) => $this->responseFactory->make($withdraw),
                $withdraws->all()
            ),
        ]);
    }

    public function show(string $accountId, string $withdrawId): PsrResponseInterface
    {
        $withdraw = $this->withdrawRepository->findByAccountOrFail($accountId, $withdrawId);

        return $this->response->json(['data' => $this->responseFactory->make($withdraw)]);
    }
}
