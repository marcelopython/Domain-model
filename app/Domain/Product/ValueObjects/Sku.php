<?php

declare(strict_types=1);

namespace App\Domain\Product\ValueObjects;

use App\Domain\Product\Exceptions\InvalidSkuException;

final class Sku
{
    private const PATTERN = '/^[A-Z0-9][A-Z0-9\-]{2,29}$/';

    private function __construct(public readonly string $value) {}

    public static function fromString(string $value): self
    {
        $normalized = strtoupper(trim($value));

        if (! preg_match(self::PATTERN, $normalized)) {
            throw new InvalidSkuException(
                "SKU '{$value}' is invalid. Use 3-30 chars, A-Z, 0-9 and '-'."
            );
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
