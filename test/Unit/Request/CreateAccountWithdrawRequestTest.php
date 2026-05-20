<?php

declare(strict_types=1);

namespace HyperfTest\Unit\Request;

use App\Request\CreateAccountWithdrawRequest;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class CreateAccountWithdrawRequestTest extends TestCase
{
    public function testAuthorizeReturnsTrue(): void
    {
        $request = $this->makeRequest();

        $this->assertTrue($request->authorize());
    }

    public function testRulesContainRequiredWithdrawPayloadValidation(): void
    {
        $request = $this->makeRequest();

        $rules = $request->rules();

        $this->assertArrayHasKey('method', $rules);
        $this->assertArrayHasKey('pix', $rules);
        $this->assertArrayHasKey('pix.type', $rules);
        $this->assertArrayHasKey('pix.key', $rules);
        $this->assertArrayHasKey('amount', $rules);
        $this->assertArrayHasKey('schedule', $rules);

        $this->assertContains('required', $rules['method']);
        $this->assertContains('string', $rules['method']);

        $this->assertContains('required', $rules['pix']);
        $this->assertContains('array', $rules['pix']);

        $this->assertContains('required', $rules['pix.type']);
        $this->assertContains('string', $rules['pix.type']);

        $this->assertContains('required', $rules['pix.key']);
        $this->assertContains('string', $rules['pix.key']);
        $this->assertContains('email', $rules['pix.key']);
        $this->assertContains('max:255', $rules['pix.key']);

        $this->assertContains('required', $rules['amount']);
        $this->assertContains('numeric', $rules['amount']);
        $this->assertContains('gt:0', $rules['amount']);
        $this->assertContains('regex:/^\d{1,13}(\.\d{1,2})?$/', $rules['amount']);

        $this->assertContains('nullable', $rules['schedule']);
        $this->assertContains('date_format:Y-m-d H:i', $rules['schedule']);
        $this->assertContains('after:now', $rules['schedule']);
    }

    public function testRulesRestrictWithdrawMethodToPixAndPixTypeToEmail(): void
    {
        $request = $this->makeRequest();

        $rules = $request->rules();

        $methodRules = $this->stringifyRules($rules['method']);
        $pixTypeRules = $this->stringifyRules($rules['pix.type']);

        $this->assertStringContainsString('PIX', $methodRules);
        $this->assertStringContainsString('email', $pixTypeRules);
    }

    public function testMessagesContainBusinessFriendlyValidationMessages(): void
    {
        $request = $this->makeRequest();

        $messages = $request->messages();

        $this->assertSame('Atualmente só existe a opção de saque via PIX.', $messages['method.in']);
        $this->assertSame('Atualmente só é permitido PIX com chave do tipo email.', $messages['pix.type.in']);
        $this->assertSame('A chave PIX deve ser um e-mail válido.', $messages['pix.key.email']);
        $this->assertSame('O valor do saque deve ser maior que zero.', $messages['amount.gt']);
        $this->assertSame(
            'O valor do saque deve ter no máximo 13 dígitos inteiros e 2 casas decimais.',
            $messages['amount.regex']
        );
        $this->assertSame('O agendamento deve usar o formato YYYY-MM-DD HH:mm.', $messages['schedule.date_format']);
        $this->assertSame('Não é permitido agendar saque para uma data no passado.', $messages['schedule.after']);
    }

    private function makeRequest(): CreateAccountWithdrawRequest
    {
        $reflection = new ReflectionClass(CreateAccountWithdrawRequest::class);

        /** @var CreateAccountWithdrawRequest $request */
        $request = $reflection->newInstanceWithoutConstructor();

        return $request;
    }

    /**
     * @param array<int, mixed> $rules
     */
    private function stringifyRules(array $rules): string
    {
        return implode('|', array_map(
            static function (mixed $rule): string {
                if (is_object($rule) && method_exists($rule, '__toString')) {
                    return (string) $rule;
                }

                if (is_object($rule)) {
                    return $rule::class;
                }

                return (string) $rule;
            },
            $rules
        ));
    }
}