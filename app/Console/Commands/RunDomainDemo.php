<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\AnemicOrder;
use App\Models\Order as RichOrder;
use App\Domain\ValueObjects\Money as RichMoney;
use App\Enums\OrderStatus as RichOrderStatus;
use App\Domain\Order\Order as DddOrder;
use App\Domain\Order\Money as DddMoney;
use App\Domain\Order\OrderStatus as DddOrderStatus;
use App\Infrastructure\Persistence\EloquentOrderRepository;
use DomainException;
use Exception;

class RunDomainDemo extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'demo:run';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run a demonstration of Invariant and Temporal State protection in Laravel models.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->title('DEMO: INVARIANT & TEMPORAL STATE DI LARAVEL');
        $this->info('Jangan Biarkan Eloquent Menjadi Anemic Model');
        $this->newLine();

        $this->runAnemicDemo();
        $this->runRichEloquentDemo();
        $this->runDddDemo();

        $this->newLine();
        $this->info('Demo selesai. Coba jalankan "php artisan test" untuk melihat unit tests!');
    }

    private function title(string $text): void
    {
        $this->line(str_repeat('=', strlen($text)));
        $this->info($text);
        $this->line(str_repeat('=', strlen($text)));
    }

    private function sectionHeader(string $text): void
    {
        $this->newLine();
        $this->comment('--- ' . $text . ' ---');
    }

    private function runAnemicDemo(): void
    {
        $this->sectionHeader('1. ANEMIC MODEL DEMO (The vulnerable way)');

        // Case A: Invariant violation
        $this->warn('A. Invariant Violation: Membuat Order dengan amount negatif (-1000)');
        $order = AnemicOrder::create([
            'customer_name' => 'Budi',
            'amount' => -1000,
            'status' => 'pending',
        ]);
        $this->error('   [FAIL] Order berhasil dibuat! ID: ' . $order->id . ', Amount: ' . $order->amount . ', Status: ' . $order->status);
        $this->line('   Amount negatif berhasil masuk ke DB. Invariant rusak!');

        // Case B: Temporal State violation
        $this->warn('B. Temporal State Violation: Mengubah status langsung menjadi "shipped" tanpa bayar');
        $order->status = 'shipped';
        $order->save();
        $this->error('   [FAIL] Status berhasil diubah menjadi: ' . $order->status);
        $this->line('   Order dikirim tanpa pembayaran. Alur bisnis rusak!');
    }

    private function runRichEloquentDemo(): void
    {
        $this->sectionHeader('2. RICH ELOQUENT MODEL DEMO (Using Value Objects & Encapsulation)');

        // Case A: Invariant protection
        $this->warn('A. Invariant Protection: Mencoba membuat Order dengan amount negatif (-5000)');
        try {
            RichOrder::create([
                'customer_name' => 'Budi',
                'amount' => -5000,
            ]);
            $this->error('   [FAIL] Order berhasil dibuat dengan amount negatif!');
        } catch (DomainException $e) {
            $this->info('   [SUCCESS] Gagal membuat order: ' . $e->getMessage());
        }

        // Case B: Temporal state protection (Mass-assignment prevention)
        $this->warn('B. Temporal State Protection: Mencoba mass-assignment status = "shipped"');
        $order = RichOrder::create([
            'customer_name' => 'Budi',
            'amount' => 15000,
        ]);
        $this->info('   Order dibuat dengan ID: ' . $order->id . ', Amount: ' . $order->amount->value() . ', Status: ' . $order->status->value);

        $order->update(['status' => 'shipped']);
        $order->refresh();
        if ($order->status === RichOrderStatus::SHIPPED) {
            $this->error('   [FAIL] Status berhasil di-update secara mass-assign!');
        } else {
            $this->info('   [SUCCESS] Update status via mass-assignment diabaikan (status tetap: ' . $order->status->value . ')');
        }

        // Case C: Illegal transitions
        $this->warn('C. Temporal State Protection: Mencoba mengubah status langsung ke "shipped" via model property');
        try {
            $order->status = RichOrderStatus::SHIPPED;
            $order->save();
            $this->error('   [FAIL] Status berhasil disimpan langsung ke "shipped"!');
        } catch (DomainException $e) {
            $this->info('   [SUCCESS] Transisi dicegah: ' . $e->getMessage());
        }

        // Case D: Valid transitions
        $this->warn('D. Happy Path: Melakukan Pembayaran dan Pengiriman melalui Domain Method');
        try {
            $order->refresh();
            $this->line('   Membayar order...');
            $order->pay();
            $this->info('   Status setelah bayar: ' . $order->status->value);

            $this->line('   Mengirim order...');
            $order->ship();
            $this->info('   [SUCCESS] Status setelah dikirim: ' . $order->status->value);
        } catch (Exception $e) {
            $this->error('   [FAIL] Terjadi error: ' . $e->getMessage());
        }
    }

    private function runDddDemo(): void
    {
        $this->sectionHeader('3. PURE DOMAIN-DRIVEN DESIGN DEMO (Decoupled Domain Entity)');

        $repo = new EloquentOrderRepository();

        // Case A: Constructor invariants
        $this->warn('A. Invariant Protection: Mencoba membuat Domain Entity dengan amount negatif');
        try {
            new DddOrder('Budi', new DddMoney(-200));
            $this->error('   [FAIL] Entity berhasil dibuat dengan amount negatif!');
        } catch (DomainException $e) {
            $this->info('   [SUCCESS] Gagal membuat Entity: ' . $e->getMessage());
        }

        // Case B: Safe transitions on entity
        $this->warn('B. Temporal State & Repository: Happy Path (Create -> Pay -> Ship -> Save)');
        try {
            // Create entity
            $orderEntity = new DddOrder('Siti', new DddMoney(35000));
            $this->line('   Domain Entity dibuat (customer: ' . $orderEntity->customerName() . ', amount: ' . $orderEntity->amount()->value() . ', status: ' . $orderEntity->status()->value . ')');

            // Save new entity
            $repo->save($orderEntity);
            $this->info('   Saved to repository! Generated ID: ' . $orderEntity->id());

            // Pay
            $this->line('   Membayar domain entity...');
            $orderEntity->pay();

            // Ship
            $this->line('   Mengirim domain entity...');
            $orderEntity->ship();

            // Save update
            $repo->save($orderEntity);
            $this->info('   [SUCCESS] Saved updated state to repository! Final Status in DB: ' . $repo->find($orderEntity->id())->status()->value);

        } catch (Exception $e) {
            $this->error('   [FAIL] Terjadi error: ' . $e->getMessage());
        }
    }
}
