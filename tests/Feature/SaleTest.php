<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\SaleStatus;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\PurchaseService;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tahap 5: penjualan, pembayaran pelanggan, dan detail pelanggan. */
class SaleTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    private Batch $batch;   // 100 kerat telur besar, modal Rp60.000/kerat

    private array $ajax = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::factory()->owner()->create());

        $this->customer = Customer::firstWhere('name', 'Hotel SGR');
        $product = Product::firstWhere('name', 'Telur Ayam Besar');
        $this->batch = app(PurchaseService::class)->record(
            ['supplier_id' => Supplier::first()->id, 'purchased_at' => '2026-12-01'],
            [['product_id' => $product->id, 'packs' => 100, 'price_per_pack' => 60000, 'suggested_price_per_pack' => 66000]],
        )->batches()->first();
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'customer_id' => $this->customer->id,
            'sold_at' => now()->toDateString(),
            'note' => 'Antar pagi',
            'lines' => [['batch_id' => $this->batch->id, 'unit' => 'pack', 'quantity' => 10, 'unit_price' => 65000]],
        ], $over);
    }

    private function sell(array $over = []): Sale
    {
        $this->postJson('/admin/penjualan', $this->payload($over), $this->ajax)->assertOk();

        return Sale::latest('id')->first();
    }

    public function test_penjualan_tersimpan_mengurangi_stok_dan_menghitung_modal(): void
    {
        $res = $this->postJson('/admin/penjualan', $this->payload(), $this->ajax)->assertOk();
        $sale = Sale::first();
        $res->assertJson(['redirect' => url("/admin/penjualan/{$sale->id}")]);

        $this->assertSame(650000, $sale->total);
        $this->assertSame(0, $sale->paid_amount);
        $this->assertSame(SaleStatus::Unpaid, $sale->status);
        $this->assertStringStartsWith('TS-', $sale->number);
        $this->assertSame(now()->addDays(7)->toDateString(), $sale->due_at->toDateString());   // bawaan 7 hari

        $item = $sale->items()->first();
        $this->assertSame(300, $item->total_units);
        $this->assertSame(600000, $item->cost);
        $this->assertSame(2700, $this->batch->fresh()->qty_remaining);
    }

    public function test_jatuh_tempo_ikut_tempo_pelanggan_atau_isian_manual(): void
    {
        $this->customer->update(['payment_term_days' => 14]);
        $this->assertSame(now()->addDays(14)->toDateString(), $this->sell()->due_at->toDateString());

        $custom = $this->sell(['due_at' => now()->addDays(3)->toDateString()]);
        $this->assertSame(now()->addDays(3)->toDateString(), $custom->due_at->toDateString());
    }

    public function test_bayar_lunas_dp_dan_belum_bayar(): void
    {
        $paid = $this->sell(['paid_amount' => 650000, 'payment_method' => 'transfer']);
        $this->assertSame(SaleStatus::Paid, $paid->status);
        $this->assertSame(PaymentMethod::Transfer, Payment::latest('id')->first()->method);

        $dp = $this->sell(['paid_amount' => 200000, 'payment_method' => 'cash']);
        $this->assertSame(SaleStatus::Partial, $dp->status);
        $this->assertSame(450000, $dp->remaining());

        $none = $this->sell(['paid_amount' => '']);
        $this->assertSame(SaleStatus::Unpaid, $none->status);
        $this->assertSame(2, Payment::count());
    }

    public function test_harga_di_bawah_modal_tetap_boleh_dan_menghasilkan_rugi(): void
    {
        $sale = $this->sell(['lines' => [['batch_id' => $this->batch->id, 'unit' => 'pack', 'quantity' => 10, 'unit_price' => 55000]]]);

        $this->assertSame(550000, $sale->total);
        $this->assertSame(-50000, $sale->total - $sale->items()->sum('cost'));
        $this->get("/admin/penjualan/{$sale->id}")->assertOk()->assertSee('-Rp50.000');
    }

    public function test_jual_per_satuan_dan_beberapa_batch(): void
    {
        $other = app(PurchaseService::class)->record(
            ['supplier_id' => Supplier::first()->id, 'purchased_at' => '2026-12-02'],
            [['product_id' => Product::firstWhere('name', 'Telur Ayam Kecil')->id, 'packs' => 5, 'price_per_pack' => 50000]],
        )->batches()->first();

        $sale = $this->sell(['lines' => [
            ['batch_id' => $this->batch->id, 'unit' => 'base', 'quantity' => 45, 'unit_price' => 2300],
            ['batch_id' => '', 'unit' => 'pack', 'quantity' => '', 'unit_price' => ''],   // baris kosong diabaikan
            ['batch_id' => $other->id, 'unit' => 'pack', 'quantity' => 2, 'unit_price' => 56000],
        ]]);

        $this->assertSame(2, $sale->items()->count());
        $this->assertSame(45 * 2300 + 112000, $sale->total);
        $this->assertSame(3000 - 45, $this->batch->fresh()->qty_remaining);
        $this->assertSame(150 - 60, $other->fresh()->qty_remaining);
    }

    public function test_stok_tidak_cukup_ditolak_dan_tidak_ada_yang_tersimpan(): void
    {
        $this->postJson('/admin/penjualan', $this->payload(['lines' => [
            ['batch_id' => $this->batch->id, 'unit' => 'pack', 'quantity' => 60, 'unit_price' => 65000],
            ['batch_id' => $this->batch->id, 'unit' => 'pack', 'quantity' => 50, 'unit_price' => 65000],
        ]]), $this->ajax)->assertStatus(422)->assertJsonPath('message', 'Stok batch tidak cukup. Tersisa 40 kerat.');

        $this->assertSame(0, Sale::count());
        $this->assertSame(3000, $this->batch->fresh()->qty_remaining);
    }

    public function test_validasi_form_penjualan(): void
    {
        $post = fn (array $o) => $this->postJson('/admin/penjualan', $this->payload($o), $this->ajax);
        $line = fn (array $o = []) => [array_merge(['batch_id' => $this->batch->id, 'unit' => 'pack', 'quantity' => 1, 'unit_price' => 1000], $o)];

        $post(['customer_id' => ''])->assertStatus(422)->assertJsonValidationErrors('customer_id');
        $post(['sold_at' => now()->addDay()->toDateString()])->assertStatus(422)->assertJsonValidationErrors('sold_at');
        $post(['due_at' => now()->subDay()->toDateString()])->assertStatus(422)->assertJsonValidationErrors('due_at');
        $post(['lines' => []])->assertStatus(422)->assertJsonValidationErrors('lines');
        $post(['lines' => $line(['quantity' => 0])])->assertStatus(422)->assertJsonValidationErrors('lines.0.quantity');
        $post(['lines' => $line(['unit_price' => ''])])->assertStatus(422)->assertJsonValidationErrors('lines.0.unit_price');
        $post(['lines' => $line(['unit' => 'dus'])])->assertStatus(422)->assertJsonValidationErrors('lines.0.unit');
        $post(['lines' => $line(['batch_id' => 9999])])->assertStatus(422)->assertJsonValidationErrors('lines.0.batch_id');
        $post(['paid_amount' => 1000])->assertStatus(422)->assertJsonValidationErrors('payment_method');
        $post(['paid_amount' => 1000, 'payment_method' => 'credit'])->assertStatus(422)->assertJsonValidationErrors('payment_method');

        // Bayar lebih dari total nota ditolak dan tidak mengubah stok.
        $post(['paid_amount' => 9000000, 'payment_method' => 'cash'])->assertStatus(422)->assertJsonPath('message', 'Pembayaran melebihi sisa tagihan atau nota tidak sesuai.');

        $this->customer->update(['is_active' => false]);
        $post([])->assertStatus(422)->assertJsonValidationErrors('customer_id');

        $this->assertSame(0, Sale::count());
        $this->assertSame(3000, $this->batch->fresh()->qty_remaining);
    }

    public function test_form_penjualan_modal_menampilkan_batch_dengan_stok_dan_petunjuk(): void
    {
        $this->get('/admin/penjualan/baru', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertSee('data-sale-form', false)->assertSee('data-modal-size="xl"', false)->assertDontSee('<html', false)
            ->assertSee('Telur Ayam Besar · masuk 01/12/26 · sisa 100 kerat', false)->assertSee('data-suggested="66000"', false)
            ->assertSee('data-limit', false)->assertSee('Hotel SGR');

        $this->get('/admin/penjualan/baru?customer_id='.$this->customer->id)->assertOk()->assertSee('<html', false)
            ->assertSee('value="'.$this->customer->id.'" selected', false);
    }

    public function test_batch_yang_habis_tidak_muncul_di_form(): void
    {
        $this->batch->update(['qty_remaining' => 0, 'cost_remaining' => 0]);

        $this->get('/admin/penjualan/baru')->assertOk()->assertDontSee('masuk 01/12/26')->assertSee('Belum ada stok yang bisa dijual');
    }

    public function test_daftar_penjualan_cari_filter_urut_dan_ringkasan(): void
    {
        $a = $this->sell(['sold_at' => '2026-12-01', 'paid_amount' => 650000, 'payment_method' => 'cash']);                       // lunas
        $b = $this->sell(['sold_at' => '2026-12-02', 'customer_id' => Customer::firstWhere('name', 'Krisna 1')->id, 'due_at' => '2026-12-03']);   // lewat tempo
        $c = $this->sell(['sold_at' => '2026-12-04']);
        app(SaleService::class)->void($c, 'salah');

        $this->get('/admin/penjualan')->assertOk()->assertSee($a->number)->assertSee($b->number)->assertSee($c->number);
        $this->get('/admin/penjualan?q=Krisna')->assertSee($b->number)->assertDontSee($a->number);
        $this->get('/admin/penjualan?q='.$a->number)->assertSee($a->number)->assertDontSee($b->number);
        $this->get('/admin/penjualan?status=paid')->assertSee($a->number)->assertDontSee($b->number);
        $this->get('/admin/penjualan?status=overdue')->assertSee($b->number)->assertDontSee($a->number);
        $this->get('/admin/penjualan?status=void')->assertSee($c->number)->assertDontSee($a->number);
        $this->get('/admin/penjualan?status=unpaid')->assertSee($b->number)->assertDontSee($c->number);
        $this->get('/admin/penjualan?from=2026-12-02&to=2026-12-03')->assertSee($b->number)->assertDontSee($a->number);
        foreach (['sold_at', 'number', 'customer', 'total', 'status', 'drop;table'] as $sort) {
            $this->get("/admin/penjualan?sort={$sort}&dir=desc")->assertOk();
        }

        // Omzet 2 nota aktif (1.300.000), piutang 650.000, 1 lewat tempo.
        $this->get('/admin/penjualan')->assertSeeInOrder(['Jumlah nota', '2', 'Omzet', 'Rp1.300.000', 'Piutang', 'Rp650.000', 'Lewat tempo', '1 nota']);
    }

    public function test_detail_nota_menampilkan_barang_laba_dan_pembayaran(): void
    {
        $sale = $this->sell(['paid_amount' => 200000, 'payment_method' => 'transfer']);

        $this->get("/admin/penjualan/{$sale->id}")->assertOk()
            ->assertSee($sale->number)->assertSee('Telur Ayam Besar')->assertSee('10 kerat')->assertSee('Rp650.000')
            ->assertSee('Dibayar sebagian')->assertSee('Rp450.000')->assertSee('Rp50.000')   // laba kotor 650.000 - 600.000
            ->assertSee('Terima pembayaran')->assertSee('Transfer')->assertSee('Hotel SGR');

        $this->get('/admin/penjualan/9999')->assertNotFound();
    }

    public function test_batalkan_nota_mengembalikan_stok_dan_butuh_alasan(): void
    {
        $sale = $this->sell();

        $this->post("/admin/penjualan/{$sale->id}/batal", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post("/admin/penjualan/{$sale->id}/batal", ['reason' => 'salah input'])->assertRedirect("/admin/penjualan/{$sale->id}");

        $this->assertSame(SaleStatus::Void, $sale->fresh()->status);
        $this->assertSame(3000, $this->batch->fresh()->qty_remaining);
        $this->assertSame(6000000, $this->batch->fresh()->cost_remaining);
        $this->get("/admin/penjualan/{$sale->id}")->assertSee('salah input')->assertDontSee('Terima pembayaran');
        $this->post("/admin/penjualan/{$sale->id}/batal", ['reason' => 'lagi'])->assertSessionHas('error');
    }

    public function test_nota_yang_sudah_dibayar_harus_dibatalkan_pembayarannya_dulu(): void
    {
        $sale = $this->sell(['paid_amount' => 100000, 'payment_method' => 'cash']);

        $this->get("/admin/penjualan/{$sale->id}")->assertSee('Batalkan dulu pembayarannya');
        $this->post("/admin/penjualan/{$sale->id}/batal", ['reason' => 'salah input'])->assertSessionHas('error');
        $this->assertSame(SaleStatus::Partial, $sale->fresh()->status);

        $this->post('/admin/pembayaran/'.Payment::first()->id.'/batal', [])->assertSessionHas('success');
        $this->assertSame(SaleStatus::Unpaid, $sale->fresh()->status);
        $this->post("/admin/penjualan/{$sale->id}/batal", ['reason' => 'salah input'])->assertRedirect();
        $this->assertSame(SaleStatus::Void, $sale->fresh()->status);
    }

    public function test_terima_pembayaran_untuk_satu_nota(): void
    {
        $sale = $this->sell();
        $body = fn (int $amount) => ['customer_id' => $this->customer->id, 'sale_id' => $sale->id, 'amount' => $amount, 'paid_at' => now()->toDateString(), 'method' => 'cash', 'note' => 'cicil'];

        $this->postJson('/admin/pembayaran', $body(250000), $this->ajax)->assertOk()->assertJson(['redirect' => url("/admin/penjualan/{$sale->id}")]);
        $this->assertSame(SaleStatus::Partial, $sale->fresh()->status);

        $this->postJson('/admin/pembayaran', $body(400000), $this->ajax)->assertOk();
        $this->assertSame(SaleStatus::Paid, $sale->fresh()->status);

        $this->postJson('/admin/pembayaran', $body(1000), $this->ajax)->assertStatus(422)->assertJsonPath('message', 'Nota tidak ditemukan atau sudah lunas.');
        $this->assertSame(2, Payment::count());
    }

    public function test_pembayaran_tanpa_nota_melunasi_nota_terlama_dulu(): void
    {
        $old = $this->sell(['sold_at' => '2026-12-01']);
        $new = $this->sell(['sold_at' => '2026-12-03']);

        $this->postJson('/admin/pembayaran', ['customer_id' => $this->customer->id, 'amount' => 800000, 'paid_at' => now()->toDateString(), 'method' => 'transfer'], $this->ajax)
            ->assertOk()->assertJson(['redirect' => url('/admin/pembayaran')]);

        $this->assertSame(SaleStatus::Paid, $old->fresh()->status);
        $this->assertSame(150000, $new->fresh()->paid_amount);
    }

    public function test_pembayaran_melebihi_tagihan_ditolak_dan_validasi(): void
    {
        $this->sell();
        $body = fn (array $o = []) => array_merge(['customer_id' => $this->customer->id, 'amount' => 100000, 'paid_at' => now()->toDateString(), 'method' => 'cash'], $o);

        $this->postJson('/admin/pembayaran', $body(['amount' => 9000000]), $this->ajax)->assertStatus(422)->assertJsonPath('message', 'Nominal pembayaran tidak sama dengan tagihan yang dibayar (mungkin lebih bayar).');
        $this->postJson('/admin/pembayaran', $body(['amount' => 0]), $this->ajax)->assertStatus(422)->assertJsonValidationErrors('amount');
        $this->postJson('/admin/pembayaran', $body(['method' => 'credit']), $this->ajax)->assertStatus(422)->assertJsonValidationErrors('method');
        $this->postJson('/admin/pembayaran', $body(['paid_at' => now()->addDay()->toDateString()]), $this->ajax)->assertStatus(422)->assertJsonValidationErrors('paid_at');
        $this->postJson('/admin/pembayaran', $body(['customer_id' => '']), $this->ajax)->assertStatus(422)->assertJsonValidationErrors('customer_id');
        $this->assertSame(0, Payment::count());
    }

    public function test_pembayaran_kembali_ke_halaman_asal_yang_aman(): void
    {
        $this->sell();
        $body = ['customer_id' => $this->customer->id, 'amount' => 1000, 'paid_at' => now()->toDateString(), 'method' => 'cash'];

        $this->postJson('/admin/pembayaran', $body + ['return_to' => '/admin/master/customers/'.$this->customer->id], $this->ajax)
            ->assertJson(['redirect' => url('/admin/master/customers/'.$this->customer->id)]);
        $this->postJson('/admin/pembayaran', $body + ['return_to' => '//evil.example'], $this->ajax)->assertJson(['redirect' => url('/admin/pembayaran')]);
        $this->postJson('/admin/pembayaran', $body + ['return_to' => 'https://evil.example'], $this->ajax)->assertJson(['redirect' => url('/admin/pembayaran')]);
    }

    public function test_tagihan_terbuka_pelanggan_untuk_form_pembayaran(): void
    {
        $a = $this->sell(['sold_at' => '2026-12-01']);
        $this->sell(['paid_amount' => 650000, 'payment_method' => 'cash']);   // lunas, tidak ikut

        $this->getJson("/admin/pembayaran/tagihan/{$this->customer->id}")->assertOk()
            ->assertJsonPath('total', 650000)->assertJsonCount(1, 'sales')->assertJsonPath('sales.0.number', $a->number)->assertJsonPath('sales.0.overdue', false);

        $this->get('/admin/pembayaran/baru?customer_id='.$this->customer->id, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertSee('data-pay-form', false)->assertSee($a->number)->assertSee('Rp650.000');
        $this->get('/admin/pembayaran/baru?sale_id='.$a->id, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('name="sale_id"', false)->assertSee('Untuk nota '.$a->number);
        $this->get('/admin/pembayaran/baru')->assertRedirect('/admin/pembayaran');
    }

    public function test_daftar_pembayaran_filter_ringkasan_dan_batal(): void
    {
        $a = $this->sell(['paid_amount' => 100000, 'payment_method' => 'cash']);
        $b = $this->sell(['customer_id' => Customer::firstWhere('name', 'Krisna 1')->id, 'paid_amount' => 300000, 'payment_method' => 'transfer']);
        app(PaymentService::class)->void(Payment::first(), 'salah');

        $this->get('/admin/pembayaran')->assertOk()->assertSee($a->number)->assertSee($b->number)->assertSee('Dibatalkan');
        $this->get('/admin/pembayaran?q=Krisna')->assertSee($b->number)->assertDontSee($a->number);
        $this->get('/admin/pembayaran?q='.$a->number)->assertSee($a->number)->assertDontSee($b->number);
        $this->get('/admin/pembayaran?status=voided')->assertSee($a->number)->assertDontSee($b->number);
        $this->get('/admin/pembayaran?status=active&method=transfer')->assertSee($b->number)->assertDontSee($a->number);
        $this->get('/admin/pembayaran?method=cash&status=active')->assertDontSee($b->number);
        foreach (['paid_at', 'customer', 'amount', 'method', 'zzz'] as $sort) {
            $this->get("/admin/pembayaran?sort={$sort}")->assertOk();
        }

        // Uang diterima hanya yang aktif: 300.000 transfer.
        $this->get('/admin/pembayaran')->assertSeeInOrder(['Uang diterima', 'Rp300.000', 'Tunai', 'Rp0', 'Transfer', 'Rp300.000']);
    }

    public function test_izin_penjualan_dan_pembayaran_dijaga(): void
    {
        $sale = $this->sell(['paid_amount' => 1000, 'payment_method' => 'cash']);
        $pay = Payment::first();

        $this->actingAs(User::factory()->withPermissions(['sales.view', 'payments.view'])->create());
        $this->get('/admin/penjualan')->assertOk()->assertDontSee('Buat penjualan');
        $this->get("/admin/penjualan/{$sale->id}")->assertOk()->assertDontSee('Terima pembayaran')->assertDontSee('Batalkan nota');
        $this->get('/admin/pembayaran')->assertOk()->assertDontSee('Terima pembayaran');
        $this->get('/admin/penjualan/baru')->assertForbidden();
        $this->post('/admin/penjualan', $this->payload())->assertForbidden();
        $this->post("/admin/penjualan/{$sale->id}/batal", ['reason' => 'abc'])->assertForbidden();
        $this->get('/admin/pembayaran/baru', ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();
        $this->post('/admin/pembayaran', ['customer_id' => 1, 'amount' => 1])->assertForbidden();
        $this->post("/admin/pembayaran/{$pay->id}/batal")->assertForbidden();
        $this->getJson("/admin/pembayaran/tagihan/{$this->customer->id}")->assertForbidden();

        $this->actingAs(User::factory()->withPermissions(['products.view'])->create());
        $this->get('/admin/penjualan')->assertForbidden();
        $this->get('/admin/pembayaran')->assertForbidden();
    }

    public function test_detail_pelanggan_menampilkan_profil_tagihan_dan_riwayat(): void
    {
        $this->customer->update(['credit_limit' => 1000000, 'payment_term_days' => 14, 'contact_name' => 'Bu Ayu', 'whatsapp' => '0812-1111-2222', 'latitude' => -8.1, 'longitude' => 115.2]);
        $a = $this->sell(['sold_at' => '2026-12-01', 'due_at' => '2026-12-02']);      // lewat tempo
        $b = $this->sell(['paid_amount' => 650000, 'payment_method' => 'cash']);
        $c = $this->sell();
        app(SaleService::class)->void($c, 'salah');
        $this->sell(['customer_id' => Customer::firstWhere('name', 'Krisna 1')->id]);

        $this->get("/admin/master/customers/{$this->customer->id}")->assertOk()
            ->assertSee('Hotel SGR')->assertSee('Bu Ayu')->assertSee('https://wa.me/6281211112222', false)->assertSee('14 hari')
            ->assertSee('data-map-view', false)->assertSee($a->number)->assertSee($b->number)->assertSee($c->number)->assertSee('Dibatalkan')
            ->assertSeeInOrder(['Jumlah nota', '2', 'Total belanja', 'Rp1.300.000', 'Piutang', 'Rp650.000', 'Batas Rp1.000.000 (65% terpakai)'])
            ->assertSee('Lewat tempo')->assertSee('1 nota perlu ditagih')->assertSee('Pembayaran terakhir')
            ->assertSee('data-modal-url="'.route('sales.create', ['customer_id' => $this->customer->id]).'"', false);

        $this->get('/admin/master/customers/9999')->assertNotFound();
    }

    public function test_detail_pelanggan_kosong_dan_tautan_dari_daftar(): void
    {
        $this->get("/admin/master/customers/{$this->customer->id}")->assertOk()
            ->assertSee('Belum ada penjualan ke pelanggan ini')->assertSee('Belum ada pembayaran dari pelanggan ini')->assertSee('Tanpa batas piutang')->assertDontSee('data-map-view', false);

        $this->get('/admin/master/customers')->assertOk()->assertSee("/admin/master/customers/{$this->customer->id}\"", false);

        $this->actingAs(User::factory()->withPermissions(['sales.view'])->create())
            ->get("/admin/master/customers/{$this->customer->id}")->assertForbidden();
    }

    public function test_invoice_siap_cetak_tanpa_modal_dan_laba(): void
    {
        config(['telur.business.bank' => 'BRI 1234 a.n. Telur Sari', 'telur.business.address' => 'Jl. Pantai Lovina']);
        $this->customer->update(['whatsapp' => '0812-1111-2222', 'address' => 'Jl. Hotel 1']);
        $sale = $this->sell(['paid_amount' => 150000, 'payment_method' => 'transfer']);

        $this->get("/admin/penjualan/{$sale->id}/invoice")->assertOk()
            ->assertSee('INVOICE')->assertSee($sale->number)->assertSee('Hotel SGR')->assertSee('Jl. Hotel 1')->assertSee('Jl. Pantai Lovina')
            ->assertSee('Telur Ayam Besar')->assertSee('10 kerat')->assertSee('Rp65.000')->assertSee('Rp650.000')
            ->assertSee('Rp150.000')->assertSee('Rp500.000')->assertSee('DIBAYAR SEBAGIAN')->assertSee('BRI 1234 a.n. Telur Sari')
            ->assertSee('Cetak / simpan PDF')->assertSee('https://wa.me/6281211112222?text=', false)
            ->assertDontSee('Laba')->assertDontSee('modal');

        $this->get("/admin/penjualan/{$sale->id}")->assertSee("/admin/penjualan/{$sale->id}/invoice", false);
        $this->get('/admin/penjualan')->assertSee("/admin/penjualan/{$sale->id}/invoice", false);
        $this->get('/admin/penjualan/9999/invoice')->assertNotFound();
    }

    public function test_invoice_lunas_dan_dibatalkan(): void
    {
        $paid = $this->sell(['paid_amount' => 650000, 'payment_method' => 'cash']);
        $this->get("/admin/penjualan/{$paid->id}/invoice")->assertSee('LUNAS')->assertDontSee('Jatuh tempo')->assertDontSee('Pembayaran transfer');

        $void = $this->sell();
        app(SaleService::class)->void($void, 'salah');
        $this->get("/admin/penjualan/{$void->id}/invoice")->assertSee('DIBATALKAN');

        $this->actingAs(User::factory()->withPermissions(['products.view'])->create())
            ->get("/admin/penjualan/{$paid->id}/invoice")->assertForbidden();
    }

    public function test_menu_penjualan_dan_pembayaran_aktif(): void
    {
        $this->get('/admin')->assertOk()->assertSee(route('sales.index'), false)->assertSee(route('payments.index'), false);
    }

    public function test_pelanggan_dengan_nota_tidak_bisa_dihapus(): void
    {
        $this->sell();

        $this->delete("/admin/master/customers/{$this->customer->id}")->assertSessionHas('error');
        $this->assertModelExists($this->customer);
    }
}
