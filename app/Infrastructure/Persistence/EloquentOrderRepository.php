<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Order\Order;
use App\Domain\Order\Money;
use App\Domain\Order\OrderStatus;
use ReflectionProperty;

class EloquentOrderRepository
{
    public function find(int $id): ?Order
    {
        $model = OrderModel::find($id);

        if (!$model) {
            return null;
        }

        return new Order(
            customerName: $model->customer_name,
            amount: new Money($model->amount),
            status: OrderStatus::from($model->status),
            id: $model->id
        );
    }

    public function save(Order $order): void
    {
        if ($order->id() !== null) {
            $model = OrderModel::findOrFail($order->id());
        } else {
            $model = new OrderModel();
        }

        $model->customer_name = $order->customerName();
        $model->amount = $order->amount()->value();
        $model->status = $order->status()->value;
        $model->save();

        // Hydrate the generated database ID back into the Domain Entity using Reflection
        if ($order->id() === null) {
            $reflection = new ReflectionProperty(Order::class, 'id');
            $reflection->setAccessible(true);
            $reflection->setValue($order, $model->id);
        }
    }
}
