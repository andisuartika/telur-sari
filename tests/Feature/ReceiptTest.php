<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Support\ThermalReceipt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tahap 8: struk thermal nota penjualan dan kwitansi pembayaran. */
class ReceiptTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    private Batch $batch;

    private array $ajax = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::factory()->owner()->create());
        config(['telur.business.name' => 'Telur Sari', 'telur.business.phone' => '0812-0000-1111', 'telur.business.bank' => 'BRI 1234 a.n. Telur Sari']);

        $this->customer = Customer::firstWhere('name', 'Hotel SGR');
        $this->batch = app(PurchaseService::class)->record(
            ['supplier_id' => Supplier::first()->id, 'purchased_at' => '2026-12-01'],
            [['product_id' => Product::firstWhere('name', 'Telur Ayam Besar')->id, 'packs' => 100, 'price_per_pack' => 60000]],
        )->batches()->first();
    }

    private function sell(array $over = []): Sale
    {
        $this->postJson('/admin/penjualan', array_merge([
            'customer_id' => $this->customer->id,
            'sold_at' => now()->toDateString(),
            'lines' => [['batch_id' => $this->batch->id, 'unit' => 'pack', 'quantity' => 10, 'unit_price' => 65000]],
        ], $over), $this->ajax)->assertOk();

        return Sale::latest('id')->first();
    }

    public function test_struk_nota_berisi_barang_total_sisa_dan_krat(): void
    {
        $sale = $this->sell(['paid_amount' => 150000, 'payment_method' => 'cash', 'trays' => ['paper' => ['out' => 10, 'in' => 0]]]);

        $this->get("/admin/penjualan/{$sale->id}/struk")->assertOk()
            ->assertSee('TELUR SARI')->assertSee('Telp/WA 0812-0000-1111')->assertSee($sale->number)->assertSee('Hotel SGR')
            ->assertSee('Telur Ayam Besar')->assertSee('10 kerat x 65.000')->assertSee('650.000')
            ->assertSee('Rp650.000')->assertSee('Rp150.000')->assertSee('Rp500.000')->assertSee('BELUM LUNAS')
            ->assertSee('Transfer ke:')->assertSee('BRI 1234 a.n. Telur Sari')
            ->assertSee('Krat kertas')->assertSee('10 / 0')->assertSee('Saldo di pelanggan')
            ->assertSee('rawbt:base64,', false)->assertSee('Cetak via RawBT')
            ->assertDontSee('Laba')->assertDontSee('modal');

        $this->get("/admin/penjualan/{$sale->id}")->assertSee("/admin/penjualan/{$sale->id}/struk", false);
        $this->get('/admin/penjualan')->assertSee("/admin/penjualan/{$sale->id}/struk", false);
        $this->get('/admin/penjualan/9999/struk')->assertNotFound();
    }

    public function test_struk_lunas_dan_dibatalkan(): void
    {
        $paid = $this->sell(['paid_amount' => 650000, 'payment_method' => 'cash']);
        $this->get("/admin/penjualan/{$paid->id}/struk")->assertSee('LUNAS')->assertDontSee('SISA')->assertDontSee('Transfer ke');

        $void = $this->sell();
        $this->post("/admin/penjualan/{$void->id}/batal", ['reason' => 'salah input'])->assertRedirect();
        $this->get("/admin/penjualan/{$void->id}/struk")->assertSee('NOTA DIBATALKAN')->assertDontSee('BELUM DIBAYAR');
    }

    public function test_kwitansi_pembayaran_dengan_sisa_piutang(): void
    {
        $a = $this->sell();
        $this->sell(['lines' => [['batch_id' => $this->batch->id, 'unit' => 'pack', 'quantity' => 5, 'unit_price' => 65000]]]);
        $this->postJson('/admin/pembayaran', ['customer_id' => $this->customer->id, 'sale_id' => $a->id, 'amount' => 250000, 'paid_at' => now()->toDateString(), 'method' => 'transfer', 'note' => 'cicilan 1'], $this->ajax)->assertOk();
        $pay = Payment::first();

        $this->get("/admin/pembayaran/{$pay->id}/struk")->assertOk()
            ->assertSee('KWITANSI PEMBAYARAN')->assertSee('BYR-'.str_pad((string) $pay->id, 5, '0', STR_PAD_LEFT))
            ->assertSee('Transfer')->assertSee($a->number)->assertSee('Rp250.000')->assertSee('cicilan 1')
            ->assertSee('Rp725.000');   // 650.000 + 325.000 - 250.000

        $this->get('/admin/pembayaran')->assertSee("/admin/pembayaran/{$pay->id}/struk", false);
    }

    public function test_lebar_kertas_58_dan_80_mm(): void
    {
        $sale = $this->sell();

        $this->get("/admin/penjualan/{$sale->id}/struk")->assertSee('width: 32ch', false)->assertSee('size: 58mm auto', false);
        $this->get("/admin/penjualan/{$sale->id}/struk?lebar=80")->assertSee('width: 48ch', false)->assertSee('size: 80mm auto', false);
        $this->get("/admin/penjualan/{$sale->id}/struk?lebar=99")->assertSee('width: 32ch', false);

        config(['telur.receipt_paper' => 80]);
        $this->get("/admin/penjualan/{$sale->id}/struk")->assertSee('width: 48ch', false);
    }

    public function test_baris_struk_tidak_melebihi_lebar_dan_escpos_valid(): void
    {
        $r = (new ThermalReceipt(58))
            ->center('Toko Telur Sari Lovina Singaraja Buleleng Bali Utara', bold: true, big: true)
            ->field('Plg', 'Hotel Sangat Panjang Sekali Namanya Sampai Dua Baris')
            ->pair('Telur Ayam Kampung Super Pilihan Ukuran Jumbo', 'Rp1.250.000')
            ->text('Café Ñusa — “catatan”');

        foreach ($r->lines() as $line) {
            $this->assertLessThanOrEqual(32, mb_strlen($line['text']), $line['text']);
        }
        $this->assertStringContainsString('Cafe Nusa', $r->plain());
        $this->assertMatchesRegularExpression('/^[\x00-\x7F]*$/', $r->plain());
        $this->assertStringContainsString('Rp1.250.000', $r->plain());
        $this->assertSame('  10 kerat', mb_substr((new ThermalReceipt(58))->pair('  10 kerat', '1')->lines()[0]['text'], 0, 10));

        $bytes = $r->escpos();
        $this->assertStringStartsWith("\x1B@", $bytes);
        $this->assertStringEndsWith("\x1DV\x42\x00", $bytes);
        $this->assertSame($bytes, base64_decode(substr($r->rawbtUrl(), strlen('rawbt:base64,'))));
    }

    public function test_struk_mengikuti_izin_lihat_penjualan_dan_pembayaran(): void
    {
        $sale = $this->sell(['paid_amount' => 650000, 'payment_method' => 'cash']);
        $pay = Payment::first();

        $this->actingAs(User::factory()->withPermissions(['sales.view'])->create());
        $this->get("/admin/penjualan/{$sale->id}/struk")->assertOk();
        $this->get("/admin/pembayaran/{$pay->id}/struk")->assertForbidden();

        $this->actingAs(User::factory()->withPermissions(['products.view'], 'Gudang')->create());
        $this->get("/admin/penjualan/{$sale->id}/struk")->assertForbidden();
    }
}
