<?php

declare(strict_types=1);

namespace App\Domain\Product\ValueObjects;

use App\Domain\Product\Exceptions\InvalidVariationAttributeException;

final class Color
{
    private function __construct(public readonly string $value) {}

    public static function fromString(string $value): self
    {
        $normalized = trim($value);

        if ($normalized === '') {
            throw new InvalidVariationAttributeException('Color cannot be empty.');
        }
        if (mb_strlen($normalized) > 50) {
            throw new InvalidVariationAttributeException('Color is too long (max 50 chars).');
        }

        return new self($normalized);
    }

    public function equals(self $other): bool
    {
        return mb_strtolower($this->value) === mb_strtolower($other->value);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
