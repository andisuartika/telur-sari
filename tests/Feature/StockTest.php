<?php

namespace Tests\Feature;

use App\Enums\AdjustmentReason;
use App\Enums\SaleUnit;
use App\Enums\TrayType;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Models\TrayMovement;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tahap 6: krat di nota dan di luar nota, halaman stok, dan penyesuaian stok. */
class StockTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    private Batch $batch;   // 100 kerat (3.000 butir), modal Rp60.000/kerat = Rp6.000.000

    private array $ajax = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::factory()->owner()->create());

        $this->customer = Customer::firstWhere('name', 'Hotel SGR');
        $this->batch = app(PurchaseService::class)->record(
            ['supplier_id' => Supplier::first()->id, 'purchased_at' => '2026-12-01', 'invoice_no' => 'INV-77'],
            [['product_id' => Product::firstWhere('name', 'Telur Ayam Besar')->id, 'packs' => 100, 'price_per_pack' => 60000]],
        )->batches()->first();
    }

    private function sale(array $over = []): array
    {
        return array_merge([
            'customer_id' => $this->customer->id,
            'sold_at' => now()->toDateString(),
            'lines' => [['batch_id' => $this->batch->id, 'unit' => 'pack', 'quantity' => 10, 'unit_price' => 65000]],
        ], $over);
    }

    private function tray(array $over = []): array
    {
        return array_merge([
            'customer_id' => $this->customer->id, 'tray_type' => 'paper',
            'qty_out' => 10, 'qty_in' => 0, 'moved_at' => now()->toDateString(),
        ], $over);
    }

    private function adjust(array $over = []): array
    {
        return array_merge([
            'batch_id' => $this->batch->id, 'reason' => 'cracked', 'unit' => 'base',
            'quantity' => 15, 'adjusted_at' => now()->toDateString(),
        ], $over);
    }

    // ---------- Krat di nota ----------

    public function test_krat_tercatat_bersama_nota(): void
    {
        $this->postJson('/admin/penjualan', $this->sale(['trays' => [
            'paper' => ['out' => 10, 'in' => ''],
            'plastic' => ['out' => 5, 'in' => 5],
        ]]), $this->ajax)->assertOk();

        $sale = Sale::first();
        $this->assertSame(2, $sale->trayMovements()->count());
        $this->assertSame(10, $this->customer->trayBalance(TrayType::Paper));
        $this->assertSame(0, $this->customer->trayBalance(TrayType::Plastic));

        $this->get("/admin/penjualan/{$sale->id}")->assertSee('Krat kertas')->assertSee('keluar');
        $this->get('/admin/penjualan/baru', $this->ajax)->assertSee('data-tray-paper="10"', false)->assertSee('trays[plastic][in]', false);
    }

    public function test_nota_tanpa_krat_tidak_membuat_catatan_krat(): void
    {
        $this->postJson('/admin/penjualan', $this->sale(['trays' => ['paper' => ['out' => '', 'in' => '']]]), $this->ajax)->assertOk();

        $this->assertSame(0, TrayMovement::count());
    }

    public function test_krat_kembali_melebihi_saldo_menggagalkan_seluruh_nota(): void
    {
        $this->postJson('/admin/penjualan', $this->sale(['trays' => ['paper' => ['out' => 2, 'in' => 5]]]), $this->ajax)
            ->assertStatus(422)->assertJsonFragment(['message' => 'Krat kertas yang kembali (5) lebih banyak dari yang ada di Hotel SGR (2). Periksa lagi, mungkin keluar dan kembali tertukar.']);

        $this->assertSame(0, Sale::count());
        $this->assertSame(3000, $this->batch->fresh()->qty_remaining);   // stok tidak berkurang
    }

    public function test_batal_nota_menghapus_krat_nota_itu(): void
    {
        $this->postJson('/admin/penjualan', $this->sale(['trays' => ['paper' => ['out' => 10]]]), $this->ajax)->assertOk();
        app(SaleService::class)->void(Sale::first(), 'salah');

        $this->assertSame(0, $this->customer->trayBalance(TrayType::Paper));
    }

    // ---------- Krat di luar nota ----------

    public function test_catat_krat_manual_dan_kembali_ke_halaman_asal(): void
    {
        $this->get('/admin/krat/baru?customer_id='.$this->customer->id, $this->ajax)->assertOk()->assertSee('Catat krat')->assertSee('data-tray-paper="0"', false);

        $this->postJson('/admin/krat', $this->tray(['note' => 'saldo awal krat', 'return_to' => '/admin/master/customers/'.$this->customer->id]), $this->ajax)
            ->assertOk()->assertJson(['redirect' => url('/admin/master/customers/'.$this->customer->id)]);
        $this->postJson('/admin/krat', $this->tray(['qty_out' => 0, 'qty_in' => 4]), $this->ajax)->assertOk()->assertJson(['redirect' => url('/admin/krat')]);

        $this->assertSame(6, $this->customer->trayBalance(TrayType::Paper));
        $this->assertSame('saldo awal krat', TrayMovement::first()->note);
        $this->assertNull(TrayMovement::first()->sale_id);
    }

    public function test_krat_manual_divalidasi(): void
    {
        $this->postJson('/admin/krat', $this->tray(['qty_out' => 0, 'qty_in' => 0]), $this->ajax)->assertStatus(422)->assertJsonValidationErrors('qty_out');
        $this->postJson('/admin/krat', $this->tray(['tray_type' => 'kayu', 'moved_at' => now()->addDay()->toDateString()]), $this->ajax)
            ->assertStatus(422)->assertJsonValidationErrors(['tray_type', 'moved_at']);
        $this->postJson('/admin/krat', $this->tray(['qty_out' => 0, 'qty_in' => 3]), $this->ajax)->assertStatus(422)->assertJsonFragment(['message' => 'Krat kertas yang kembali (3) lebih banyak dari yang ada di Hotel SGR (0). Periksa lagi, mungkin keluar dan kembali tertukar.']);
        $this->postJson('/admin/krat', $this->tray(['return_to' => 'https://evil.test']), $this->ajax)->assertOk()->assertJson(['redirect' => url('/admin/krat')]);
    }

    public function test_halaman_krat_saldo_dan_riwayat(): void
    {
        $other = Customer::firstWhere('name', 'Krisna 1');
        $this->postJson('/admin/krat', $this->tray(['qty_out' => 12]), $this->ajax);
        $this->postJson('/admin/krat', $this->tray(['tray_type' => 'plastic', 'qty_out' => 3]), $this->ajax);
        $this->postJson('/admin/penjualan', $this->sale(['customer_id' => $other->id, 'trays' => ['paper' => ['out' => 4]]]), $this->ajax)->assertOk();
        $this->postJson('/admin/krat', $this->tray(['customer_id' => $other->id, 'qty_out' => 0, 'qty_in' => 4]), $this->ajax);

        // Saldo: hanya yang masih memegang krat, kecuali pilih semua pelanggan.
        $this->get('/admin/krat')->assertOk()->assertSee('Hotel SGR')->assertDontSee('Krisna 1')->assertSee('Krat kertas di pelanggan')
            ->assertViewHas('summary', fn ($s) => $s['paper'] === 12 && $s['plastic'] === 3 && $s['holders'] === 1);
        $this->get('/admin/krat?show=all&sort=paper&dir=desc')->assertOk()->assertSeeInOrder(['Hotel SGR', 'Krisna 1']);
        $this->get('/admin/krat?q=krisna&show=all')->assertSee('Krisna 1')->assertDontSee('Hotel SGR');

        // Riwayat: filter sumber dan jenis.
        $sale = Sale::first();
        $this->get('/admin/krat?tab=riwayat')->assertOk()->assertSee($sale->number)->assertSee('Dicatat manual');
        $this->get('/admin/krat?tab=riwayat&source=sale')->assertViewHas('movements', fn ($m) => $m->total() === 1);
        $this->get('/admin/krat?tab=riwayat&type=plastic')->assertViewHas('movements', fn ($m) => $m->total() === 1);
        $this->get('/admin/krat?tab=riwayat&q=krisna')->assertViewHas('movements', fn ($m) => $m->total() === 2);
    }

    public function test_detail_pelanggan_menampilkan_krat(): void
    {
        $this->postJson('/admin/krat', $this->tray(['qty_out' => 7, 'note' => 'titip']), $this->ajax);

        $this->get('/admin/master/customers/'.$this->customer->id)->assertOk()
            ->assertSee('Krat di pelanggan')->assertSee('Catat krat')->assertSee('+7 keluar')->assertSee('titip');
    }

    // ---------- Penyesuaian stok ----------

    public function test_telur_retak_mengurangi_stok_dan_jadi_kerugian(): void
    {
        $this->get('/admin/stok/penyesuaian/baru?batch_id='.$this->batch->id, $this->ajax)->assertOk()
            ->assertSee('Penyesuaian stok')->assertSee('value="'.$this->batch->id.'" selected', false);

        $this->postJson('/admin/stok/penyesuaian', $this->adjust(['note' => 'pecah bongkar']), $this->ajax)
            ->assertOk()->assertJson(['redirect' => url('/admin/stok/penyesuaian')]);

        $adj = StockAdjustment::first();
        $this->assertSame(-15, $adj->qty);
        $this->assertSame(-30000, $adj->cost);        // 15 butir x Rp2.000
        $this->assertSame(AdjustmentReason::Cracked, $adj->reason);
        $this->assertSame(2985, $this->batch->fresh()->qty_remaining);
    }

    public function test_penyesuaian_per_kemasan_dan_selisih_hitung_lebih(): void
    {
        $this->postJson('/admin/stok/penyesuaian', $this->adjust(['reason' => 'rotten', 'unit' => 'pack', 'quantity' => 2]), $this->ajax)->assertOk();
        $this->assertSame(2940, $this->batch->fresh()->qty_remaining);

        $this->postJson('/admin/stok/penyesuaian', $this->adjust(['reason' => 'opname', 'direction' => 'plus', 'quantity' => 30, 'return_to' => '/admin/stok']), $this->ajax)
            ->assertOk()->assertJson(['redirect' => url('/admin/stok')]);
        $this->assertSame(2970, $this->batch->fresh()->qty_remaining);
        $this->assertSame(60000, StockAdjustment::latest('id')->first()->cost);

        $this->postJson('/admin/stok/penyesuaian', $this->adjust(['reason' => 'opname', 'direction' => 'minus', 'quantity' => 10]), $this->ajax)->assertOk();
        $this->assertSame(2960, $this->batch->fresh()->qty_remaining);
    }

    public function test_penyesuaian_ditolak_bila_tidak_masuk_akal(): void
    {
        $this->postJson('/admin/stok/penyesuaian', $this->adjust(['quantity' => 3001]), $this->ajax)->assertStatus(422)->assertJsonFragment(['message' => 'Stok batch tidak cukup. Tersisa 100 kerat.']);
        $this->postJson('/admin/stok/penyesuaian', $this->adjust(['reason' => 'opname', 'direction' => 'plus', 'quantity' => 1]), $this->ajax)->assertStatus(422)->assertJsonFragment(['message' => 'Stok batch tidak boleh melebihi jumlah masuknya.']);
        $this->postJson('/admin/stok/penyesuaian', $this->adjust(['adjusted_at' => '2026-11-30']), $this->ajax)->assertStatus(422)->assertJsonFragment(['message' => 'Tanggal penyesuaian sebelum batch ini masuk (01/12/2026).']);
        $this->postJson('/admin/stok/penyesuaian', $this->adjust(['reason' => 'opname', 'direction' => null, 'quantity' => 0]), $this->ajax)->assertStatus(422)->assertJsonValidationErrors(['direction', 'quantity']);

        $this->assertSame(0, StockAdjustment::count());
    }

    public function test_daftar_penyesuaian_dengan_filter(): void
    {
        $this->postJson('/admin/stok/penyesuaian', $this->adjust(['note' => 'pecah di jalan']), $this->ajax);
        $this->postJson('/admin/stok/penyesuaian', $this->adjust(['reason' => 'rotten', 'quantity' => 30]), $this->ajax);

        $this->get('/admin/stok/penyesuaian')->assertOk()->assertSee('Retak / pecah')->assertSee('Busuk')->assertSee('pecah di jalan')
            ->assertViewHas('summary', fn ($s) => $s['count'] === 2 && $s['loss'] === 90000 && $s['cracked'] === 1 && $s['rotten'] === 1);
        $this->get('/admin/stok/penyesuaian?reason=rotten')->assertViewHas('adjustments', fn ($a) => $a->total() === 1);
        $this->get('/admin/stok/penyesuaian?q=di+jalan')->assertViewHas('adjustments', fn ($a) => $a->total() === 1);
        $this->get('/admin/stok/penyesuaian?sort=product&dir=asc')->assertOk();
    }

    // ---------- Halaman stok ----------

    public function test_halaman_stok_per_batch(): void
    {
        $this->postJson('/admin/penjualan', $this->sale(), $this->ajax)->assertOk();       // 10 kerat terjual
        app(StockService::class)->adjust($this->batch, -30, AdjustmentReason::Cracked, now()->toDateString());

        $res = $this->get('/admin/stok')->assertOk()->assertSee('Stok per batch')->assertSee('Telur Ayam Besar')->assertSee('INV-77')
            ->assertSee('10 kerat')->assertSee('89 kerat')->assertSee('Sesuaikan');
        $res->assertViewHas('summary', fn ($s) => $s['value'] === 5340000 && $s['batches'] === 1 && $s['losses'] === 60000);

        $this->get('/admin/stok?q=INV-77')->assertViewHas('batches', fn ($b) => $b->total() === 1);
        $this->get('/admin/stok?q=tidak-ada')->assertViewHas('batches', fn ($b) => $b->total() === 0);
        $this->get('/admin/stok?status=empty')->assertViewHas('batches', fn ($b) => $b->total() === 0);
        $this->get('/admin/stok?sort=product&dir=asc')->assertOk();
    }

    public function test_batch_pembelian_batal_tidak_tampil_di_stok(): void
    {
        app(PurchaseService::class)->void($this->batch->purchase, 'salah input');

        $this->get('/admin/stok?status=all')->assertViewHas('batches', fn ($b) => $b->total() === 0);
    }

    // ---------- Kartu stok ----------

    public function test_kartu_stok_dengan_saldo_berjalan(): void
    {
        $this->postJson('/admin/penjualan', $this->sale(['sold_at' => '2026-12-03']), $this->ajax)->assertOk();     // keluar 10 kerat
        app(StockService::class)->adjust($this->batch, -15, AdjustmentReason::Cracked, '2026-12-04', 'pecah');
        app(StockService::class)->adjust($this->batch, 5, AdjustmentReason::Opname, '2026-12-05');
        $voided = app(SaleService::class)->record(
            ['customer_id' => $this->customer->id, 'sold_at' => '2026-12-05'],
            [['batch_id' => $this->batch->id, 'quantity' => 1, 'unit' => SaleUnit::Pack, 'unit_price' => 65000]],
        );
        app(SaleService::class)->void($voided, 'salah');     // nota batal tidak ikut

        $sale = Sale::where('status', '!=', 'void')->first();
        $res = $this->get('/admin/stok/kartu?from=2026-12-01&to=2026-12-31')->assertOk()
            ->assertSee('Kartu stok')->assertSee('Pembelian dari')->assertSee('INV-77')->assertSee($sale->number)->assertSee('Hotel SGR')
            ->assertSee('Retak / pecah')->assertSee('Selisih hitung fisik')->assertDontSee($voided->number);
        $res->assertViewHas('entries', fn ($e) => $e->total() === 4
            && array_column($e->items(), 'balance') === [3000, 2700, 2685, 2690]);
        $res->assertViewHas('summary', fn ($s) => $s === ['opening' => 0, 'in' => 3005, 'out' => 315, 'closing' => 2690]);

        // Periode setelah pembelian: saldo awal ikut dihitung.
        $this->get('/admin/stok/kartu?from=2026-12-04&to=2026-12-31')
            ->assertViewHas('summary', fn ($s) => $s['opening'] === 2700 && $s['closing'] === 2690)
            ->assertViewHas('entries', fn ($e) => $e->total() === 2);

        // Filter jenis, cari, urutan terbaru, dan per batch.
        $this->get('/admin/stok/kartu?from=2026-12-01&type=out')->assertViewHas('entries', fn ($e) => $e->total() === 2);
        $this->get('/admin/stok/kartu?from=2026-12-01&q=pecah')->assertViewHas('entries', fn ($e) => $e->total() === 1);
        $this->get('/admin/stok/kartu?from=2026-12-01&dir=desc')->assertViewHas('entries', fn ($e) => $e->items()[0]['balance'] === 2690);
        $this->get('/admin/stok/kartu?from=2026-12-01&batch='.$this->batch->id)->assertViewHas('batch', fn ($b) => $b->id === $this->batch->id);
        $this->get('/admin/stok')->assertSee('/admin/stok/kartu?batch='.$this->batch->id, false);
    }

    public function test_kartu_stok_tanpa_stok_dan_produk_lain(): void
    {
        $other = Product::firstWhere('name', 'Telur Ayam Kecil');
        $this->get('/admin/stok/kartu?product='.$other->id.'&batch='.$this->batch->id)->assertOk()
            ->assertViewHas('product', fn ($p) => $p->id === $this->batch->product_id);     // produk tanpa batch diabaikan

        StockAdjustment::query()->delete();
        Batch::query()->delete();
        $this->get('/admin/stok/kartu')->assertOk()->assertSee('Belum ada stok');
    }

    // ---------- Izin dan menu ----------

    public function test_izin_stok_dan_krat(): void
    {
        $viewer = User::factory()->withPermissions(['stock.view'])->create();
        $this->actingAs($viewer);

        $this->get('/admin/stok')->assertOk()->assertDontSee('Sesuaikan stok');
        $this->get('/admin/krat')->assertOk();
        $this->get('/admin/stok/kartu')->assertOk();
        $this->get('/admin/stok/penyesuaian/baru')->assertForbidden();
        $this->post('/admin/stok/penyesuaian', $this->adjust())->assertForbidden();
        $this->get('/admin/krat/baru')->assertForbidden();
        $this->post('/admin/krat', $this->tray())->assertForbidden();

        $this->actingAs(User::factory()->withPermissions(['sales.view'])->create());
        $this->get('/admin/stok')->assertForbidden();
        $this->get('/admin/stok/kartu')->assertForbidden();
        $this->get('/admin/krat')->assertForbidden();
    }

    public function test_menu_stok_dan_krat(): void
    {
        $this->get('/admin')->assertOk()
            ->assertSee(route('stock.index'), false)->assertSee(route('stock.card'), false)->assertSee(route('stock.adjustments.index'), false)->assertSee(route('trays.index'), false);
    }
}
