<?php

namespace App\Models;

use App\Casts\MoneyCast;
use App\Enums\OrderStatus;
use App\Domain\ValueObjects\Money;
use DomainException;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $table = 'orders';

    protected $fillable = [
        'customer_name',
        'amount',
    ];

    protected $casts = [
        'amount' => MoneyCast::class,
        'status' => OrderStatus::class,
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * Domain Method: Pay the order.
     */
    public function pay(): void
    {
        if ($this->status !== OrderStatus::PENDING) {
            throw new DomainException('Order tidak dapat dibayar karena statusnya: ' . $this->status->value);
        }

        $this->status = OrderStatus::PAID;
        $this->save();
    }

    /**
     * Domain Method: Ship the order.
     */
    public function ship(): void
    {
        if ($this->status !== OrderStatus::PAID) {
            throw new DomainException('Order harus dibayar terlebih dahulu sebelum dikirim');
        }

        $this->status = OrderStatus::SHIPPED;
        $this->save();
    }

    protected static function booted(): void
    {
        static::saving(function (Order $order) {
            // Guard amount invariant
            $amount = $order->amount;
            $amountValue = $amount instanceof Money ? $amount->value() : (int) $amount;

            if ($amountValue <= 0) {
                throw new DomainException('Amount harus lebih besar dari 0');
            }

            // Guard status transitions
            if ($order->isDirty('status')) {
                $originalStatus = $order->getOriginal('status');
                $newStatus = $order->status;

                if ($originalStatus !== null) {
                    $originalStatus = $originalStatus instanceof OrderStatus 
                        ? $originalStatus 
                        : OrderStatus::from($originalStatus);

                    // PENDING -> SHIPPED is illegal (must be PAID first)
                    if ($originalStatus === OrderStatus::PENDING && $newStatus === OrderStatus::SHIPPED) {
                        throw new DomainException('Order pending tidak bisa langsung dikirim, harus dibayar terlebih dahulu');
                    }

                    // PAID -> PENDING is illegal
                    if ($originalStatus === OrderStatus::PAID && $newStatus === OrderStatus::PENDING) {
                        throw new DomainException('Order yang sudah dibayar tidak bisa kembali ke status pending');
                    }

                    // SHIPPED state is final, cannot transition out of it
                    if ($originalStatus === OrderStatus::SHIPPED) {
                        throw new DomainException('Order yang sudah dikirim tidak bisa diubah statusnya lagi');
                    }
                } else {
                    // If creating, the status should default to pending (or must be pending)
                    if ($newStatus !== OrderStatus::PENDING) {
                        throw new DomainException('Order baru harus berstatus pending');
                    }
                }
            }
        });
    }
}
