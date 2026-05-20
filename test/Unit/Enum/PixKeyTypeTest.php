<?php

declare(strict_types=1);

namespace HyperfTest\Unit\Enum;

use App\Enum\PixKeyType;
use PHPUnit\Framework\TestCase;

class PixKeyTypeTest extends TestCase
{
    public function testEmailPixKeyTypeValue(): void
    {
        $this->assertSame('email', PixKeyType::EMAIL->value);
    }

    public function testCanCreatePixKeyTypeFromValidValue(): void
    {
        $this->assertSame(PixKeyType::EMAIL, PixKeyType::from('email'));
    }

    public function testPixKeyTypeHasOnlyExpectedCases(): void
    {
        $cases = PixKeyType::cases();

        $this->assertCount(1, $cases);
        $this->assertSame(PixKeyType::EMAIL, $cases[0]);
    }
}