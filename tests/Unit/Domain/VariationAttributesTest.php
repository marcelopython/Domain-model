<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Product\Exceptions\InvalidVariationAttributeException;
use App\Domain\Product\ValueObjects\Color;
use App\Domain\Product\ValueObjects\Size;
use App\Domain\Product\ValueObjects\VariationAttributes;
use PHPUnit\Framework\TestCase;

final class VariationAttributesTest extends TestCase
{
    public function test_it_creates_with_color_only(): void
    {
        $attrs = VariationAttributes::of(Color::fromString('Red'), null);

        $this->assertSame('Red', (string) $attrs->color);
        $this->assertNull($attrs->size);
        $this->assertSame('Red', $attrs->label());
    }

    public function test_it_creates_with_size_only(): void
    {
        $attrs = VariationAttributes::of(null, Size::fromString('m'));

        $this->assertSame('M', (string) $attrs->size);
        $this->assertSame('M', $attrs->label());
    }

    public function test_it_combines_color_and_size(): void
    {
        $attrs = VariationAttributes::fromStrings('Blue', 'G');

        $this->assertSame('Blue / G', $attrs->label());
    }

    public function test_it_rejects_both_null(): void
    {
        $this->expectException(InvalidVariationAttributeException::class);
        VariationAttributes::of(null, null);
    }

    public function test_it_rejects_empty_color_string_treating_as_null_and_no_size(): void
    {
        $this->expectException(InvalidVariationAttributeException::class);
        VariationAttributes::fromStrings('', '');
    }

    public function test_equality_is_case_insensitive_for_color(): void
    {
        $a = VariationAttributes::fromStrings('RED', 'P');
        $b = VariationAttributes::fromStrings('red', 'p');

        $this->assertTrue($a->equals($b));
    }

    public function test_partial_attributes_are_not_equal_to_full(): void
    {
        $a = VariationAttributes::fromStrings('Red', null);
        $b = VariationAttributes::fromStrings('Red', 'M');

        $this->assertFalse($a->equals($b));
    }
}
