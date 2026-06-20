<?php

namespace App\Domain\Order;

use DomainException;

final class Money
{
    public function __construct(
        private readonly int $value
    ) {
        if ($value <= 0) {
            throw new DomainException(
                'Amount harus lebih besar dari 0'
            );
        }
    }

    public function value(): int
    {
        return $this->value;
    }

    public function equals(Money $other): bool
    {
        return $this->value === $other->value();
    }
}
