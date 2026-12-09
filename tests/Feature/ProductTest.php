<?php

namespace Tests\Feature;

use App\Enums\SaleUnit;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\ReportService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Sistem tidak terikat telur: produk lain dengan satuan dan kemasan sendiri. */
class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function beras(): Product
    {
        return Product::create(['name' => 'Beras Premium', 'unit' => 'kg', 'pack_unit' => 'karung', 'units_per_pack' => 50]);
    }

    public function test_produk_baru_dibuat_dari_form_dengan_satuannya(): void
    {
        foreach (['liter', 'dus'] as $name) {
            Unit::create(['name' => $name]);
        }

        $this->actingAs(User::factory()->owner()->create())
            ->post('/admin/master/products', ['name' => 'Minyak Goreng', 'unit' => 'liter', 'pack_unit' => 'dus', 'units_per_pack' => 12, 'is_active' => '1'])
            ->assertRedirect('/admin/master/products');

        $minyak = Product::firstWhere('name', 'Minyak Goreng');
        $this->assertSame('1 dus = 12 liter', $minyak->packRule());
        $this->assertSame('2 dus 5 liter', $minyak->format(29));
    }

    public function test_isi_per_kemasan_wajib_dan_minimal_satu(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/admin/master/products', ['name' => 'X', 'unit' => 'kg', 'pack_unit' => 'sak', 'units_per_pack' => 0])
            ->assertSessionHasErrors('units_per_pack');
    }

    public function test_beli_jual_dan_laba_produk_non_telur(): void
    {
        $beras = $this->beras();

        $batch = app(PurchaseService::class)->record(
            ['supplier_id' => Supplier::first()->id, 'purchased_at' => '2026-12-01'],
            [['product_id' => $beras->id, 'packs' => 10, 'price_per_pack' => 600000]],
        )->batches()->first();

        $this->assertSame(500, $batch->qty_in);        // 10 karung x 50 kg
        $this->assertSame(6000000, $batch->total_cost);

        // Jual 2 karung (Rp650.000) dan 5 kg eceran (Rp14.000/kg).
        $sale = app(SaleService::class)->record(
            ['customer_id' => Customer::first()->id, 'sold_at' => '2026-12-02'],
            [
                ['batch_id' => $batch->id, 'quantity' => 2, 'unit' => SaleUnit::Pack, 'unit_price' => 650000],
                ['batch_id' => $batch->id, 'quantity' => 5, 'unit' => SaleUnit::Base, 'unit_price' => 14000],
            ],
        );

        $this->assertSame(1300000 + 70000, $sale->total);
        $this->assertSame(500 - 100 - 5, $batch->fresh()->qty_remaining);
        $this->assertSame('7 karung 45 kg', $beras->format($batch->fresh()->qty_remaining));

        // HPP: 105 kg x Rp12.000/kg = Rp1.260.000.
        $summary = app(ReportService::class)->summary('2026-12-01', '2026-12-31');
        $this->assertSame(1370000 - 1260000, $summary['gross_profit']);
    }

    public function test_stok_produk_tanpa_kemasan_tidak_boleh_minus(): void
    {
        $sak = Product::create(['name' => 'Gula', 'unit' => 'kg', 'pack_unit' => 'kg', 'units_per_pack' => 1]);
        $batch = app(PurchaseService::class)->record(
            ['supplier_id' => Supplier::first()->id, 'purchased_at' => '2026-12-01'],
            [['product_id' => $sak->id, 'packs' => 20, 'price_per_pack' => 15000]],
        )->batches()->first();

        $this->expectException(BusinessRuleException::class);
        $this->expectExceptionMessage('Tersisa 20 kg');

        app(SaleService::class)->record(
            ['customer_id' => Customer::first()->id, 'sold_at' => '2026-12-02'],
            [['batch_id' => $batch->id, 'quantity' => 21, 'unit' => SaleUnit::Base, 'unit_price' => 18000]],
        );
    }

    public function test_batch_menyimpan_isi_kemasan_saat_dibeli(): void
    {
        $beras = $this->beras();
        $purchases = app(PurchaseService::class);
        $header = ['supplier_id' => Supplier::first()->id, 'purchased_at' => '2026-12-01'];

        $batch = $purchases->record($header, [['product_id' => $beras->id, 'packs' => 2, 'price_per_pack' => 600000]])->batches()->first();

        $beras->update(['units_per_pack' => 25]); // pemasok ganti ukuran karung

        $this->assertSame(50, $batch->fresh()->units_per_pack);
        $this->assertSame(100, $batch->fresh()->qty_in);
    }
}
