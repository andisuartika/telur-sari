<?php

namespace Tests\Feature;

use App\Enums\SaleStatus;
use App\Enums\TrayType;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\TrayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ubah nota penjualan: stok, krat, dan pembayaran tetap konsisten. */
class SaleEditTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    private Batch $batch;   // 100 kerat (3.000 butir), modal Rp60.000/kerat

    private Batch $other;   // 50 kerat, modal Rp62.000/kerat

    private array $ajax = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::factory()->owner()->create());

        $this->customer = Customer::firstWhere('name', 'Hotel SGR');
        $product = Product::firstWhere('name', 'Telur Ayam Besar');
        $batches = app(PurchaseService::class)->record(
            ['supplier_id' => Supplier::first()->id, 'purchased_at' => '2026-12-01'],
            [
                ['product_id' => $product->id, 'packs' => 100, 'price_per_pack' => 60000],
                ['product_id' => $product->id, 'packs' => 50, 'price_per_pack' => 62000],
            ],
        )->batches()->orderBy('id')->get();
        [$this->batch, $this->other] = [$batches[0], $batches[1]];
    }

    private function body(array $over = []): array
    {
        return array_merge([
            'customer_id' => $this->customer->id,
            'sold_at' => now()->toDateString(),
            'lines' => [['batch_id' => $this->batch->id, 'unit' => 'pack', 'quantity' => 10, 'unit_price' => 65000]],
        ], $over);
    }

    private function sell(array $over = []): Sale
    {
        $this->postJson('/admin/penjualan', $this->body($over), $this->ajax)->assertOk();

        return Sale::latest('id')->first();
    }

    public function test_ubah_jumlah_harga_dan_batch_mengembalikan_lalu_mengambil_stok(): void
    {
        $sale = $this->sell();
        $number = $sale->number;
        $this->assertSame(2700, $this->batch->fresh()->qty_remaining);

        $this->postJson("/admin/penjualan/{$sale->id}/ubah", $this->body([
            'note' => 'revisi',
            'lines' => [
                ['batch_id' => $this->batch->id, 'unit' => 'pack', 'quantity' => 4, 'unit_price' => 66000],
                ['batch_id' => $this->other->id, 'unit' => 'base', 'quantity' => 30, 'unit_price' => 2300],
            ],
        ]), $this->ajax)->assertOk()->assertJson(['redirect' => url("/admin/penjualan/{$sale->id}")]);

        $sale->refresh();
        $this->assertSame($number, $sale->number);
        $this->assertSame(4 * 66000 + 30 * 2300, $sale->total);
        $this->assertSame('revisi', $sale->note);
        $this->assertCount(2, $sale->items);
        $this->assertSame(3000 - 120, $this->batch->fresh()->qty_remaining);
        $this->assertSame(1500 - 30, $this->other->fresh()->qty_remaining);
        $this->assertSame(240000 + 62000, (int) $sale->items->sum('cost'));   // modal ikut batch baru
        $this->assertSame(SaleStatus::Unpaid, $sale->status);
        $this->assertSame('Nota '.$number.' diperbarui.', session('success'));
    }

    public function test_stok_kurang_membatalkan_semua_perubahan(): void
    {
        $sale = $this->sell();

        $this->postJson("/admin/penjualan/{$sale->id}/ubah", $this->body([
            'lines' => [['batch_id' => $this->other->id, 'unit' => 'pack', 'quantity' => 51, 'unit_price' => 65000]],
        ]), $this->ajax)->assertStatus(422)->assertJsonPath('message', fn ($m) => str_starts_with($m, 'Stok batch tidak cukup'));

        $this->assertSame(650000, $sale->fresh()->total);
        $this->assertSame(2700, $this->batch->fresh()->qty_remaining);
        $this->assertSame(1500, $this->other->fresh()->qty_remaining);
        $this->assertSame($this->batch->id, $sale->items()->first()->batch_id);
    }

    public function test_boleh_memakai_lagi_stok_yang_diambil_nota_ini(): void
    {
        // Batch kedua habis dijual nota ini; mengubah jumlahnya tetap boleh karena stoknya dikembalikan dulu.
        $sale = $this->sell(['lines' => [['batch_id' => $this->other->id, 'unit' => 'pack', 'quantity' => 50, 'unit_price' => 65000]]]);
        $this->assertSame(0, $this->other->fresh()->qty_remaining);

        $this->get("/admin/penjualan/{$sale->id}/ubah", $this->ajax)->assertOk()
            ->assertSee('Ubah nota '.$sale->number)->assertSee('data-remaining="1500"', false)->assertSee('Simpan perubahan');

        $this->postJson("/admin/penjualan/{$sale->id}/ubah", $this->body([
            'lines' => [['batch_id' => $this->other->id, 'unit' => 'pack', 'quantity' => 45, 'unit_price' => 65000]],
        ]), $this->ajax)->assertOk();
        $this->assertSame(150, $this->other->fresh()->qty_remaining);
    }

    public function test_nota_yang_sudah_dibayar(): void
    {
        $sale = $this->sell(['paid_amount' => 300000, 'payment_method' => 'cash']);
        $other = Customer::firstWhere('name', 'Krisna 1');

        $this->get("/admin/penjualan/{$sale->id}/ubah", $this->ajax)
            ->assertSee('Sudah dibayar')->assertSee('Rp300.000')->assertSee('Tidak bisa diganti karena nota ini sudah dibayar')
            ->assertDontSee('name="paid_amount"', false)->assertDontSee('>Krisna 1<', false);

        $this->postJson("/admin/penjualan/{$sale->id}/ubah", $this->body(['customer_id' => $other->id]), $this->ajax)
            ->assertStatus(422)->assertJsonPath('message', 'Pelanggan tidak bisa diganti karena nota ini sudah dibayar. Batalkan dulu pembayarannya.');

        $this->postJson("/admin/penjualan/{$sale->id}/ubah", $this->body([
            'lines' => [['batch_id' => $this->batch->id, 'unit' => 'pack', 'quantity' => 4, 'unit_price' => 65000]],
        ]), $this->ajax)->assertStatus(422)->assertJsonPath('message', 'Total baru (Rp260.000) lebih kecil dari yang sudah dibayar (Rp300.000). Batalkan dulu pembayarannya.');
        $this->assertSame(2700, $this->batch->fresh()->qty_remaining);

        $this->postJson("/admin/penjualan/{$sale->id}/ubah", $this->body([
            'lines' => [['batch_id' => $this->batch->id, 'unit' => 'pack', 'quantity' => 5, 'unit_price' => 60000]],
        ]), $this->ajax)->assertOk();
        $sale->refresh();
        $this->assertSame(300000, $sale->total);
        $this->assertSame(SaleStatus::Paid, $sale->status);   // total turun sampai sama dengan yang dibayar → lunas
        $this->assertSame(300000, $sale->paid_amount);
        $this->assertSame(1, Payment::count());

        // Tanggal jual tidak boleh sesudah pembayaran pertama.
        $early = $this->sell(['sold_at' => now()->subDays(3)->toDateString(), 'paid_amount' => 100000, 'payment_method' => 'cash']);
        $this->postJson("/admin/penjualan/{$early->id}/ubah", $this->body(['sold_at' => now()->subDay()->toDateString()]), $this->ajax)
            ->assertStatus(422)->assertJsonPath('message', 'Tanggal jual tidak boleh sesudah pembayaran pertama ('.now()->subDays(3)->format('d/m/Y').').');
        $this->postJson("/admin/penjualan/{$early->id}/ubah", $this->body(['sold_at' => now()->subDays(4)->toDateString()]), $this->ajax)->assertOk();
    }

    public function test_ganti_pelanggan_dan_krat_dicatat_ulang(): void
    {
        $sale = $this->sell(['trays' => ['paper' => ['out' => 10, 'in' => 0]]]);
        $other = Customer::firstWhere('name', 'Krisna 1');
        $trays = app(TrayService::class);
        $this->assertSame(10, $trays->balance($this->customer->id, TrayType::Paper));

        $this->get("/admin/penjualan/{$sale->id}/ubah", $this->ajax)
            ->assertSee('name="trays[paper][out]" data-tray-out value="10"', false)
            ->assertSee('data-tray-paper="0"', false);   // saldo krat tanpa nota ini

        $this->postJson("/admin/penjualan/{$sale->id}/ubah", $this->body([
            'customer_id' => $other->id,
            'trays' => ['paper' => ['out' => 6, 'in' => 0]],
        ]), $this->ajax)->assertOk();

        $this->assertSame($other->id, $sale->fresh()->customer_id);
        $this->assertSame(0, $trays->balance($this->customer->id, TrayType::Paper));
        $this->assertSame(6, $trays->balance($other->id, TrayType::Paper));
        $this->assertSame(1, $sale->trayMovements()->count());
    }

    public function test_nota_dibatalkan_tidak_bisa_diubah(): void
    {
        $sale = $this->sell();
        $this->post("/admin/penjualan/{$sale->id}/batal", ['reason' => 'salah'])->assertRedirect();

        $this->get("/admin/penjualan/{$sale->id}/ubah")->assertRedirect("/admin/penjualan/{$sale->id}");
        $this->postJson("/admin/penjualan/{$sale->id}/ubah", $this->body(), $this->ajax)
            ->assertStatus(422)->assertJsonPath('message', 'Nota yang sudah dibatalkan tidak bisa diubah.');
        $this->get("/admin/penjualan/{$sale->id}")->assertDontSee("/admin/penjualan/{$sale->id}/ubah", false);
    }

    public function test_perlu_izin_ubah_nota(): void
    {
        $sale = $this->sell();
        $this->get("/admin/penjualan/{$sale->id}")->assertSee("/admin/penjualan/{$sale->id}/ubah", false);

        $this->actingAs(User::factory()->withPermissions(['sales.view', 'sales.create'])->create());
        $this->get("/admin/penjualan/{$sale->id}")->assertOk()->assertDontSee("/admin/penjualan/{$sale->id}/ubah", false);
        $this->get("/admin/penjualan/{$sale->id}/ubah")->assertForbidden();
        $this->post("/admin/penjualan/{$sale->id}/ubah", $this->body())->assertForbidden();

        $this->actingAs(User::factory()->withPermissions(['sales.view', 'sales.edit'], 'Kasir')->create());
        $this->postJson("/admin/penjualan/{$sale->id}/ubah", $this->body(['lines' => [['batch_id' => $this->batch->id, 'unit' => 'pack', 'quantity' => 2, 'unit_price' => 65000]]]), $this->ajax)->assertOk();
        $this->assertSame(130000, $sale->fresh()->total);
    }
}
