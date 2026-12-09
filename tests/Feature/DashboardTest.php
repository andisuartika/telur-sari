<?php

namespace Tests\Feature;

use App\Enums\SaleUnit;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Support\Format;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_format_stok_dan_rupiah(): void
    {
        $this->assertSame('0 kerat', Format::stock(0, 30, 'kerat', 'butir'));
        $this->assertSame('2 kerat', Format::stock(60, 30, 'kerat', 'butir'));
        $this->assertSame('5 butir', Format::stock(5, 30, 'kerat', 'butir'));
        $this->assertSame('2 kerat 5 butir', Format::stock(65, 30, 'kerat', 'butir'));
        $this->assertSame('1.250 kg', Format::stock(1250, 1, 'karung', 'kg'));
        $this->assertSame('2 karung 5 kg', Format::stock(105, 50, 'karung', 'kg'));
        $this->assertSame('Rp1.250.000', Format::rupiah(1250000));
        $this->assertSame('-Rp500', Format::rupiah(-500));
    }

    public function test_dashboard_kosong_tidak_error(): void
    {
        $this->actingAs(User::factory()->owner()->create())->get('/admin')
            ->assertOk()->assertSee('Tidak ada piutang')->assertSee('Habis');
    }

    public function test_stok_dan_piutang_jatuh_tempo_tampil(): void
    {
        $type = Product::firstWhere('name', 'Telur Ayam Besar');
        $batch = app(PurchaseService::class)->record(
            ['supplier_id' => Supplier::first()->id, 'purchased_at' => today()->subDays(20)->toDateString()],
            [['product_id' => $type->id, 'packs' => 10, 'price_per_pack' => 43000]],
        )->batches()->first();

        // Tempo 7 hari dari 15 hari lalu: sudah lewat jatuh tempo, belum dibayar.
        $sale = app(SaleService::class)->record(
            ['customer_id' => Customer::firstWhere('name', 'Konsinyasi')->id, 'sold_at' => today()->subDays(15)->toDateString()],
            [['batch_id' => $batch->id, 'quantity' => 4, 'unit' => SaleUnit::Pack, 'unit_price' => 50000]],
        );

        $overview = app(DashboardService::class)->overview();

        $this->assertSame(6 * 43000, $overview['stock_cost']);
        $this->assertSame(200000, $overview['receivable']['total']);
        $this->assertSame(200000, $overview['receivable']['overdue_total']);
        $this->assertCount(1, $overview['receivable']['overdue']);

        $this->actingAs(User::factory()->owner()->create())->get('/admin')
            ->assertOk()
            ->assertSee('6 kerat')
            ->assertSee($sale->number)
            ->assertSee('Rp200.000')
            ->assertSee('Lewat 8 hari');
    }
}
