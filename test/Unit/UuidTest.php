<?php

declare(strict_types=1);

namespace HyperfTest\Unit;

use App\Support\Uuid;
use PHPUnit\Framework\TestCase;

class UuidTest extends TestCase
{
    public function testV4ReturnsValidUuidString(): void
    {
        $uuid = Uuid::v4();

        $this->assertIsString($uuid);
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $uuid
        );
    }

    public function testV4ReturnsDifferentValues(): void
    {
        $firstUuid = Uuid::v4();
        $secondUuid = Uuid::v4();

        $this->assertNotSame($firstUuid, $secondUuid);
    }
}