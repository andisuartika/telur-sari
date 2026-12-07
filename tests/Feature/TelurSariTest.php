<?php

namespace Tests\Feature;

use App\Enums\AdjustmentReason;
use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Enums\SaleUnit;
use App\Enums\TrayType;
use App\Exceptions\BusinessRuleException;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\EggType;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\Supplier;
use App\Services\PaymentService;
use App\Services\PurchaseService;
use App\Services\ReportService;
use App\Services\SaleService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TelurSariTest extends TestCase
{
    use RefreshDatabase;

    private Customer $hotel;

    private EggType $besar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->hotel = Customer::firstWhere('name', 'Hotel The Lovina');
        $this->besar = EggType::firstWhere('name', 'Telur Ayam Besar');
    }

    private function buy(int $trays, int $price, string $date = '2026-12-01'): Batch
    {
        return app(PurchaseService::class)->record(
            ['supplier_id' => Supplier::first()->id, 'purchased_at' => $date],
            [['egg_type_id' => $this->besar->id, 'trays' => $trays, 'price_per_tray' => $price]],
        )->batches()->first();
    }

    private function sell(Batch $batch, int $qty, int $price, SaleUnit $unit = SaleUnit::Tray, string $date = '2026-12-04', ?int $paid = null): Sale
    {
        return app(SaleService::class)->record(
            ['customer_id' => $this->hotel->id, 'sold_at' => $date],
            [['batch_id' => $batch->id, 'quantity' => $qty, 'unit' => $unit, 'unit_price' => $price]],
            $paid ? ['amount' => $paid, 'method' => PaymentMethod::Cash] : null,
        );
    }

    public function test_sale_from_two_chosen_batches_uses_each_batch_cost(): void
    {
        $first = $this->buy(80, 43000);
        $second = $this->buy(100, 44000, '2026-12-03');

        $sale = app(SaleService::class)->record(
            ['customer_id' => $this->hotel->id, 'sold_at' => '2026-12-04'],
            [
                ['batch_id' => $first->id, 'quantity' => 80, 'unit' => SaleUnit::Tray, 'unit_price' => 47000],
                ['batch_id' => $second->id, 'quantity' => 20, 'unit' => SaleUnit::Tray, 'unit_price' => 47000],
            ],
        );

        $this->assertSame(4_320_000, (int) $sale->items()->sum('cost'));
        $this->assertSame(4_700_000, $sale->total);
        $this->assertSame(0, $first->refresh()->qty_remaining);
        $this->assertSame(2400, $second->refresh()->qty_remaining);
        $this->assertSame('2026-12-11', $sale->due_at->toDateString());
    }

    public function test_selling_egg_by_egg_leaves_no_rounding_difference(): void
    {
        $batch = $this->buy(1, 43000);

        for ($i = 0; $i < 30; $i++) {
            $this->sell($batch, 1, 1600, SaleUnit::Egg);
        }

        $this->assertSame(43000, (int) $batch->saleItems()->sum('cost'));
        $this->assertSame(0, $batch->refresh()->cost_remaining);
    }

    public function test_cannot_oversell_and_nothing_is_saved(): void
    {
        $batch = $this->buy(1, 43000);

        try {
            $this->sell($batch, 2, 47000);
            $this->fail('Seharusnya ditolak');
        } catch (BusinessRuleException) {
            $this->assertSame(0, Sale::count());
            $this->assertSame(30, $batch->refresh()->qty_remaining);
        }
    }

    public function test_down_payment_then_one_transfer_settles_oldest_invoices_first(): void
    {
        $batch = $this->buy(80, 43000);
        $old = $this->sell($batch, 20, 47000, date: '2026-12-02', paid: 300_000);
        $new = $this->sell($batch, 10, 47000, date: '2026-12-04');

        $this->assertSame(SaleStatus::Partial, $old->status);
        $this->assertSame(1_110_000, $this->hotel->outstanding());

        app(PaymentService::class)->receive($this->hotel->id, 800_000, PaymentMethod::Transfer, '2026-12-07');

        $this->assertSame(SaleStatus::Paid, $old->refresh()->status);
        $this->assertSame(160_000, $new->refresh()->paid_amount);
        $this->assertSame(310_000, $this->hotel->outstanding());
    }

    public function test_overpayment_is_rejected(): void
    {
        $this->sell($this->buy(1, 43000), 1, 47000);

        $this->expectException(BusinessRuleException::class);
        app(PaymentService::class)->receive($this->hotel->id, 50_000, PaymentMethod::Cash, '2026-12-07');
    }

    public function test_void_requires_payment_voided_first_then_restores_stock_and_trays(): void
    {
        $batch = $this->buy(10, 43000);
        $sale = app(SaleService::class)->record(
            ['customer_id' => $this->hotel->id, 'sold_at' => '2026-12-04'],
            [['batch_id' => $batch->id, 'quantity' => 10, 'unit' => SaleUnit::Tray, 'unit_price' => 47000]],
            ['amount' => 470_000, 'method' => PaymentMethod::Cash],
            [['type' => TrayType::Paper, 'qty_out' => 10, 'qty_in' => 4]],
        );
        $this->assertSame(6, $this->hotel->trayBalance(TrayType::Paper));

        try {
            app(SaleService::class)->void($sale, 'salah input');
            $this->fail('Seharusnya ditolak');
        } catch (BusinessRuleException) {
        }

        app(PaymentService::class)->void(Payment::first(), 'salah input');
        app(SaleService::class)->void($sale, 'salah input');

        $this->assertSame(300, $batch->refresh()->qty_remaining);
        $this->assertSame(430_000, $batch->cost_remaining);
        $this->assertSame(0, $this->hotel->trayBalance(TrayType::Paper));
        $this->assertSame(0, $this->hotel->outstanding());
    }

    public function test_cracked_eggs_reduce_stock_and_profit(): void
    {
        $batch = $this->buy(10, 43000);
        $this->sell($batch, 5, 47000, paid: 235_000);
        app(StockService::class)->adjust($batch, -30, AdjustmentReason::Cracked, '2026-12-05');

        $report = app(ReportService::class)->summary('2026-12-01', '2026-12-31');

        $this->assertSame(120, $batch->refresh()->qty_remaining);
        $this->assertSame(235_000, $report['revenue']);
        $this->assertSame(215_000, $report['cogs']);
        $this->assertSame(43_000, $report['losses']);
        $this->assertSame(-23_000, $report['net_profit']);
        $this->assertSame(235_000 - 430_000, $report['cash_flow']);
    }

    public function test_credit_sale_is_not_counted_as_cash(): void
    {
        $this->sell($this->buy(20, 43000), 20, 47000);

        $report = app(ReportService::class)->summary('2026-12-01', '2026-12-31');

        $this->assertSame(940_000, $report['revenue']);
        $this->assertSame(0, $report['cash_in']);
    }

    public function test_purchase_can_only_be_voided_while_untouched(): void
    {
        $used = $this->buy(2, 43000);
        $unused = $this->buy(2, 43000);
        $this->sell($used, 1, 47000);

        app(PurchaseService::class)->void($unused->purchase, 'salah input');
        $this->assertSame(0, $unused->refresh()->qty_remaining);

        $this->expectException(BusinessRuleException::class);
        app(PurchaseService::class)->void($used->purchase, 'salah input');
    }

    public function test_voided_purchase_stock_cannot_be_revived_by_adjustment(): void
    {
        $batch = $this->buy(2, 43000);
        app(PurchaseService::class)->void($batch->purchase, 'salah input');

        $this->expectException(BusinessRuleException::class);
        app(StockService::class)->adjust($batch->refresh(), 5, AdjustmentReason::Opname, '2026-12-07');
    }

    public function test_opening_balance_is_stock_but_not_a_purchase(): void
    {
        app(PurchaseService::class)->openingBalance(
            ['egg_type_id' => $this->besar->id, 'trays' => 6, 'price_per_tray' => 43000], '2026-12-07');

        $this->assertSame(180, $this->besar->stock());
        $this->assertSame(0, app(ReportService::class)->summary('2026-12-01', '2026-12-31')['purchases']);
    }
}
