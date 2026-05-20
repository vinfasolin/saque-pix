<?php

declare(strict_types=1);

namespace App\Service\Notification;

use App\Model\AccountWithdraw;
use App\Support\Money;
use Hyperf\Logger\LoggerFactory;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Throwable;

class WithdrawNotificationService
{
    private LoggerInterface $logger;

    public function __construct(LoggerFactory $loggerFactory)
    {
        $this->logger = $loggerFactory->get('withdraw');
    }

    public function sendWithdrawProcessedEmail(string $withdrawId): void
    {
        $withdraw = AccountWithdraw::query()
            ->with(['pix'])
            ->where('id', $withdrawId)
            ->first();

        if (! $withdraw instanceof AccountWithdraw || ! $withdraw->pix) {
            return;
        }

        if (! $withdraw->done || $withdraw->error || $withdraw->email_sent) {
            return;
        }

        try {
            $host = (string) env('MAIL_HOST', 'mailhog');
            $port = (int) env('MAIL_PORT', 1025);
            $username = (string) env('MAIL_USERNAME', '');
            $password = (string) env('MAIL_PASSWORD', '');

            $transport = new EsmtpTransport($host, $port, false);

            if ($username !== '') {
                $transport->setUsername($username);
                $transport->setPassword($password);
            }

            $mailer = new Mailer($transport);

            $fromAddress = (string) env('MAIL_FROM_ADDRESS', 'no-reply@saque-pix.test');
            $fromName = (string) env('MAIL_FROM_NAME', 'Saque Pix');

            $processedAt = $withdraw->processed_at?->format('Y-m-d H:i:s') ?? date('Y-m-d H:i:s');
            $amount = $this->formatAmountForBrazilianCurrency((string) $withdraw->amount);

            $body = implode("\n", [
                'Saque PIX efetuado com sucesso.',
                '',
                'Data/hora do saque: ' . $processedAt,
                'Valor sacado: R$ ' . $amount,
                'Tipo da chave PIX: ' . $withdraw->pix->type,
                'Chave PIX: ' . $withdraw->pix->key,
            ]);

            $email = (new Email())
                ->from(new Address($fromAddress, $fromName))
                ->to($withdraw->pix->key)
                ->subject('Saque PIX efetuado')
                ->text($body);

            $mailer->send($email);

            $withdraw->email_sent = true;
            $withdraw->email_error = null;
            $withdraw->save();

            $this->logger->info('withdraw_email_sent', [
                'withdraw_id' => $withdraw->id,
                'to' => $withdraw->pix->key,
            ]);
        } catch (Throwable $exception) {
            $withdraw->email_sent = false;
            $withdraw->email_error = mb_substr($exception->getMessage(), 0, 255);
            $withdraw->save();

            $this->logger->error('withdraw_email_failed', [
                'withdraw_id' => $withdraw->id,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function formatAmountForBrazilianCurrency(string $amount): string
    {
        $normalized = Money::normalize($amount);
        [$integer, $decimal] = explode('.', $normalized);

        return number_format((int) $integer, 0, '', '.') . ',' . $decimal;
    }
}