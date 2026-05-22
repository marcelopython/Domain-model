<?php

declare(strict_types=1);

namespace App\Domain\Product\ValueObjects;

use App\Domain\Product\Exceptions\InvalidVariationAttributeException;

final class VariationAttributes
{
    private function __construct(
        public readonly ?Color $color,
        public readonly ?Size $size,
    ) {
        if ($color === null && $size === null) {
            throw new InvalidVariationAttributeException(
                'A variation requires at least one attribute (color or size).'
            );
        }
    }

    public static function of(?Color $color, ?Size $size): self
    {
        return new self($color, $size);
    }

    public static function fromStrings(?string $color, ?string $size): self
    {
        return new self(
            $color !== null && $color !== '' ? Color::fromString($color) : null,
            $size !== null && $size !== '' ? Size::fromString($size) : null,
        );
    }

    public function equals(self $other): bool
    {
        return $this->colorMatches($other) && $this->sizeMatches($other);
    }

    public function label(): string
    {
        return trim(implode(' / ', array_filter([
            $this->color?->value,
            $this->size?->value,
        ])));
    }

    private function colorMatches(self $other): bool
    {
        if ($this->color === null xor $other->color === null) {
            return false;
        }
        return $this->color === null || $this->color->equals($other->color);
    }

    private function sizeMatches(self $other): bool
    {
        if ($this->size === null xor $other->size === null) {
            return false;
        }
        return $this->size === null || $this->size->equals($other->size);
    }
}
