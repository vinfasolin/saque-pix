<?php

declare(strict_types=1);

namespace HyperfTest\Unit\Enum;

use App\Enum\WithdrawMethod;
use PHPUnit\Framework\TestCase;

class WithdrawMethodTest extends TestCase
{
    public function testPixMethodValue(): void
    {
        $this->assertSame('PIX', WithdrawMethod::PIX->value);
    }

    public function testCanCreateWithdrawMethodFromValidValue(): void
    {
        $this->assertSame(WithdrawMethod::PIX, WithdrawMethod::from('PIX'));
    }

    public function testWithdrawMethodHasOnlyExpectedCases(): void
    {
        $cases = WithdrawMethod::cases();

        $this->assertCount(1, $cases);
        $this->assertSame(WithdrawMethod::PIX, $cases[0]);
    }
}