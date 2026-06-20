<?php

use App\Models\AnemicOrder;
use App\Models\Order as RichOrder;
use App\Domain\ValueObjects\Money as RichMoney;
use App\Enums\OrderStatus as RichOrderStatus;
use App\Domain\Order\Order as DddOrder;
use App\Domain\Order\Money as DddMoney;
use App\Domain\Order\OrderStatus as DddOrderStatus;
use App\Infrastructure\Persistence\EloquentOrderRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Anemic Order Model', function () {
    it('allows invalid invariants (negative amount)', function () {
        $order = AnemicOrder::create([
            'customer_name' => 'Budi',
            'amount' => -1000,
            'status' => 'pending',
        ]);

        expect($order->amount)->toBe(-1000);
    });

    it('allows illegal temporal state transitions (shipped directly from pending)', function () {
        $order = AnemicOrder::create([
            'customer_name' => 'Budi',
            'amount' => 1000,
            'status' => 'pending',
        ]);

        $order->status = 'shipped';
        $order->save();

        expect($order->fresh()->status)->toBe('shipped');
    });
});

describe('Rich Eloquent Order Model', function () {
    it('guards invariants (throws exception for negative amount)', function () {
        expect(fn () => RichOrder::create([
            'customer_name' => 'Budi',
            'amount' => -5000,
        ]))->toThrow(DomainException::class, 'Amount harus lebih besar dari 0');
    });

    it('ignores status mass-assignment', function () {
        $order = RichOrder::create([
            'customer_name' => 'Budi',
            'amount' => 10000,
            'status' => 'shipped', // Attempting to sneak status in
        ]);

        expect($order->status)->toBe(RichOrderStatus::PENDING);
    });

    it('prevents illegal status transition to shipped via direct setting', function () {
        $order = RichOrder::create([
            'customer_name' => 'Budi',
            'amount' => 10000,
        ]);

        $order->status = RichOrderStatus::SHIPPED;
        expect(fn () => $order->save())
            ->toThrow(DomainException::class, 'Order pending tidak bisa langsung dikirim, harus dibayar terlebih dahulu');
    });

    it('allows valid status transitions (pending -> paid -> shipped) using domain methods', function () {
        $order = RichOrder::create([
            'customer_name' => 'Budi',
            'amount' => 10000,
        ]);

        expect($order->status)->toBe(RichOrderStatus::PENDING);

        $order->pay();
        expect($order->fresh()->status)->toBe(RichOrderStatus::PAID);

        $order->ship();
        expect($order->fresh()->status)->toBe(RichOrderStatus::SHIPPED);
    });
});

describe('Pure Domain-Driven Design Order Entity', function () {
    it('guards invariants on construction', function () {
        expect(fn () => new DddOrder('Siti', new DddMoney(-200)))
            ->toThrow(DomainException::class, 'Amount harus lebih besar dari 0');
    });

    it('guards state transitions inside domain logic', function () {
        $order = new DddOrder('Siti', new DddMoney(25000));

        // Cant ship immediately
        expect(fn () => $order->ship())
            ->toThrow(DomainException::class, 'Order harus dibayar terlebih dahulu sebelum dikirim');

        // Pay
        $order->pay();
        expect($order->status())->toBe(DddOrderStatus::PAID);

        // Now can ship
        $order->ship();
        expect($order->status())->toBe(DddOrderStatus::SHIPPED);
    });

    it('persists changes via Eloquent repository', function () {
        $repo = new EloquentOrderRepository();
        $order = new DddOrder('Siti', new DddMoney(25000));

        $repo->save($order);
        $orderId = $order->id();
        expect($orderId)->toBeInt();

        $loadedOrder = $repo->find($orderId);
        expect($loadedOrder->customerName())->toBe('Siti')
            ->and($loadedOrder->amount()->value())->toBe(25000)
            ->and($loadedOrder->status())->toBe(DddOrderStatus::PENDING);

        // Update state and save
        $loadedOrder->pay();
        $repo->save($loadedOrder);

        $updatedOrder = $repo->find($orderId);
        expect($updatedOrder->status())->toBe(DddOrderStatus::PAID);
    });
});
