<?php

declare(strict_types=1);

namespace App\Domain\Product\ValueObjects;

use App\Domain\Product\Exceptions\InvalidVariationAttributeException;

final class Size
{
    private function __construct(public readonly string $value) {}

    public static function fromString(string $value): self
    {
        $normalized = strtoupper(trim($value));

        if ($normalized === '') {
            throw new InvalidVariationAttributeException('Size cannot be empty.');
        }
        if (mb_strlen($normalized) > 20) {
            throw new InvalidVariationAttributeException('Size is too long (max 20 chars).');
        }

        return new self($normalized);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
