<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Product\Exceptions\InvalidSkuException;
use App\Domain\Product\ValueObjects\Sku;
use PHPUnit\Framework\TestCase;

final class SkuTest extends TestCase
{
    public function test_it_creates_a_valid_sku_uppercased_and_trimmed(): void
    {
        $sku = Sku::fromString('  abc-123  ');

        $this->assertSame('ABC-123', (string) $sku);
    }

    public function test_it_rejects_short_sku(): void
    {
        $this->expectException(InvalidSkuException::class);
        Sku::fromString('AB');
    }

    public function test_it_rejects_sku_with_invalid_chars(): void
    {
        $this->expectException(InvalidSkuException::class);
        Sku::fromString('abc_123');
    }

    public function test_two_skus_with_same_value_are_equal(): void
    {
        $a = Sku::fromString('SKU-001');
        $b = Sku::fromString('sku-001');

        $this->assertTrue($a->equals($b));
    }
}
