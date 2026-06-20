<?php

namespace App\Domain\Order;

use DomainException;

final class Order
{
    private ?int $id = null;
    private string $customerName;
    private Money $amount;
    private OrderStatus $status;

    public function __construct(
        string $customerName,
        Money $amount,
        OrderStatus $status = OrderStatus::PENDING,
        ?int $id = null
    ) {
        if (empty(trim($customerName))) {
            throw new DomainException('Customer name cannot be empty');
        }

        $this->customerName = $customerName;
        $this->amount = $amount;
        $this->status = $status;
        $this->id = $id;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function customerName(): string
    {
        return $this->customerName;
    }

    public function amount(): Money
    {
        return $this->amount;
    }

    public function status(): OrderStatus
    {
        return $this->status;
    }

    public function pay(): void
    {
        if ($this->status !== OrderStatus::PENDING) {
            throw new DomainException('Order tidak dapat dibayar karena statusnya: ' . $this->status->value);
        }

        $this->status = OrderStatus::PAID;
    }

    public function ship(): void
    {
        if ($this->status !== OrderStatus::PAID) {
            throw new DomainException('Order harus dibayar terlebih dahulu sebelum dikirim');
        }

        $this->status = OrderStatus::SHIPPED;
    }
}
