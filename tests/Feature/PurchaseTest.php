<?php

namespace Tests\Feature;

use App\Exceptions\BusinessRuleException;
use App\Models\Batch;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tahap 4: pembelian, saldo awal, dan detail supplier. */
class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    private Supplier $supplier;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::factory()->owner()->create());
        $this->supplier = Supplier::firstWhere('name', 'Kandang Penglatan');
        $this->product = Product::firstWhere('name', 'Telur Ayam Besar');
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'supplier_id' => $this->supplier->id,
            'purchased_at' => now()->toDateString(),
            'payment_method' => 'cash',
            'invoice_no' => 'INV-001',
            'note' => 'Panen pagi',
            'lines' => [
                ['product_id' => $this->product->id, 'packs' => 3, 'loose_units' => 5, 'price_per_pack' => 60000, 'suggested_price_per_pack' => 65000],
            ],
        ], $override);
    }

    private function buy(array $override = []): Purchase
    {
        $this->post('/admin/pembelian', $this->payload($override))->assertSessionHasNoErrors();

        return Purchase::latest('id')->first();
    }

    public function test_pembelian_tersimpan_dan_menjadi_batch_stok(): void
    {
        $res = $this->post('/admin/pembelian', $this->payload());
        $purchase = Purchase::firstWhere('invoice_no', 'INV-001');
        $res->assertRedirect("/admin/pembelian/{$purchase->id}");

        $batch = $purchase->batches()->first();
        $this->assertSame(95, $batch->qty_in);          // 3 kerat x 30 + 5 butir
        $this->assertSame(95, $batch->qty_remaining);
        $this->assertSame(30, $batch->units_per_pack);
        $this->assertSame(190000, $batch->total_cost);  // 95 butir x 60.000/30
        $this->assertSame(190000, $purchase->total);
        $this->assertSame(65000, $batch->suggested_price_per_pack);
    }

    public function test_beberapa_barang_dalam_satu_pembelian_dan_baris_kosong_diabaikan(): void
    {
        $other = Product::firstWhere('name', 'Telur Ayam Kecil');
        $this->post('/admin/pembelian', $this->payload(['lines' => [
            ['product_id' => $this->product->id, 'packs' => 2, 'price_per_pack' => 60000],
            ['product_id' => '', 'packs' => '', 'loose_units' => '', 'price_per_pack' => '', 'suggested_price_per_pack' => ''],
            ['product_id' => $other->id, 'packs' => 1, 'price_per_pack' => 50000],
        ]]))->assertSessionHasNoErrors();

        $purchase = Purchase::latest('id')->first();
        $this->assertSame(2, $purchase->batches()->count());
        $this->assertSame(170000, $purchase->total);
    }

    public function test_validasi_form_pembelian(): void
    {
        $this->post('/admin/pembelian', $this->payload(['supplier_id' => '']))->assertSessionHasErrors('supplier_id');
        $this->post('/admin/pembelian', $this->payload(['purchased_at' => now()->addDays(3)->toDateString()]))->assertSessionHasErrors('purchased_at');
        $this->post('/admin/pembelian', $this->payload(['lines' => []]))->assertSessionHasErrors('lines');
        $this->post('/admin/pembelian', $this->payload(['lines' => [['product_id' => $this->product->id, 'packs' => 1]]]))->assertSessionHasErrors('lines.0.price_per_pack');
        $this->post('/admin/pembelian', $this->payload(['lines' => [['product_id' => 9999, 'packs' => 1, 'price_per_pack' => 100]]]))->assertSessionHasErrors('lines.0.product_id');
        $this->post('/admin/pembelian', $this->payload(['lines' => [['product_id' => $this->product->id, 'packs' => -1, 'price_per_pack' => 100]]]))->assertSessionHasErrors('lines.0.packs');

        $this->assertSame(0, Purchase::count());
    }

    public function test_jumlah_nol_ditolak_dengan_pesan_dan_tidak_ada_yang_tersimpan(): void
    {
        $this->post('/admin/pembelian', $this->payload(['lines' => [['product_id' => $this->product->id, 'packs' => 0, 'loose_units' => 0, 'price_per_pack' => 60000]]]))
            ->assertSessionHas('error');

        $this->assertSame(0, Purchase::count());
        $this->assertSame(0, Batch::count());
    }

    public function test_supplier_dan_produk_nonaktif_tidak_bisa_dipakai(): void
    {
        $this->supplier->update(['is_active' => false]);
        $this->post('/admin/pembelian', $this->payload())->assertSessionHasErrors('supplier_id');
        $this->get('/admin/pembelian/baru')->assertOk()->assertDontSee('Kandang Penglatan')->assertSee('Kandang Bengkale');

        $this->supplier->update(['is_active' => true]);
        $this->product->update(['is_active' => false]);
        $this->post('/admin/pembelian', $this->payload())->assertSessionHasErrors('lines.0.product_id');
    }

    public function test_form_pembelian_menampilkan_isian_dan_petunjuk_harga_terakhir(): void
    {
        $this->buy();

        $this->get('/admin/pembelian/baru')->assertOk()
            ->assertSee('Catat pembelian')->assertSee('data-line-template', false)
            ->assertSee('data-last-price="60000"', false)->assertSee('data-pack-unit="kerat"', false);

        $this->get('/admin/pembelian/baru?supplier_id='.$this->supplier->id)->assertOk()
            ->assertSee('value="'.$this->supplier->id.'" selected', false);
    }

    public function test_form_pembelian_bisa_dibuka_sebagai_modal_dan_disimpan_lewat_ajax(): void
    {
        $ajax = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

        $this->get('/admin/pembelian/baru?supplier_id='.$this->supplier->id, ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertSee('data-ajax-form', false)->assertSee('data-modal-size="xl"', false)->assertDontSee('<html', false)
            ->assertSee('value="'.$this->supplier->id.'" selected', false);

        $res = $this->postJson('/admin/pembelian', $this->payload(), $ajax)->assertOk();
        $purchase = Purchase::firstWhere('invoice_no', 'INV-001');
        $res->assertJson(['redirect' => url("/admin/pembelian/{$purchase->id}")]);

        $this->postJson('/admin/pembelian', $this->payload(['lines' => [['product_id' => $this->product->id, 'packs' => 1]]]), $ajax)
            ->assertStatus(422)->assertJsonValidationErrors('lines.0.price_per_pack');
        $this->postJson('/admin/pembelian', $this->payload(['lines' => [['product_id' => $this->product->id, 'packs' => 0, 'price_per_pack' => 1000]]]), $ajax)
            ->assertStatus(422)->assertJsonPath('message', 'Jumlah barang harus lebih dari nol.');
        $this->assertSame(1, Purchase::count());
    }

    private function lineOf(Purchase $p, array $over = []): array
    {
        $b = $p->batches()->first();

        return array_merge(['batch_id' => $b->id, 'product_id' => $b->product_id, 'packs' => 3, 'loose_units' => 5, 'price_per_pack' => 60000], $over);
    }

    public function test_form_ubah_terisi_dari_pembelian(): void
    {
        $p = $this->buy();

        $this->get("/admin/pembelian/{$p->id}/ubah", ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertSee('Ubah pembelian')->assertSee('Simpan perubahan')->assertSee('value="INV-001"', false)
            ->assertSee('name="lines[0][batch_id]"', false)->assertSee('value="'.$p->batches()->first()->id.'"', false)
            ->assertDontSee('dikunci');
        $this->get("/admin/pembelian/{$p->id}")->assertSee("/admin/pembelian/{$p->id}/ubah", false);
    }

    public function test_ubah_barang_memperbarui_batch_stok_dan_total(): void
    {
        $p = $this->buy();
        $batch = $p->batches()->first();
        $other = Product::firstWhere('name', 'Telur Ayam Kecil');

        $this->postJson("/admin/pembelian/{$p->id}/ubah", $this->payload([
            'invoice_no' => 'INV-REV',
            'purchased_at' => '2026-12-02',
            'lines' => [
                $this->lineOf($p, ['packs' => 10, 'loose_units' => 0, 'price_per_pack' => 62000]),
                ['product_id' => $other->id, 'packs' => 1, 'price_per_pack' => 50000],
            ],
        ]), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJson(['redirect' => url("/admin/pembelian/{$p->id}")]);

        $p->refresh();
        $this->assertSame('INV-REV', $p->invoice_no);
        $this->assertSame(2, $p->batches()->count());
        $this->assertSame(620000 + 50000, $p->total);

        $batch->refresh();
        $this->assertSame(300, $batch->qty_in);
        $this->assertSame(300, $batch->qty_remaining);
        $this->assertSame(620000, $batch->cost_remaining);
        $this->assertSame('2026-12-02', $batch->received_at->toDateString());
        $this->assertSame(1, Batch::where('purchase_id', $p->id)->where('product_id', $other->id)->count());
    }

    public function test_ubah_menghapus_baris_yang_dibuang(): void
    {
        $other = Product::firstWhere('name', 'Telur Ayam Kecil');
        $p = $this->buy(['lines' => [
            ['product_id' => $this->product->id, 'packs' => 2, 'price_per_pack' => 60000],
            ['product_id' => $other->id, 'packs' => 1, 'price_per_pack' => 50000],
        ]]);
        $keep = $p->batches()->where('product_id', $this->product->id)->first();

        $this->post("/admin/pembelian/{$p->id}/ubah", $this->payload(['lines' => [
            ['batch_id' => $keep->id, 'product_id' => $keep->product_id, 'packs' => 2, 'price_per_pack' => 60000],
        ]]))->assertSessionHasNoErrors();

        $this->assertSame(1, $p->batches()->count());
        $this->assertSame(120000, $p->fresh()->total);
    }

    public function test_barang_terkunci_bila_stok_sudah_terpakai_tapi_info_nota_boleh_diubah(): void
    {
        $p = $this->buy();
        $p->batches()->first()->update(['qty_remaining' => 80]);

        $this->get("/admin/pembelian/{$p->id}/ubah")->assertOk()->assertSee('dikunci')->assertDontSee('data-line-template', false);

        // Barang yang dikirim diabaikan, info nota tersimpan.
        $this->post("/admin/pembelian/{$p->id}/ubah", $this->payload([
            'invoice_no' => 'INV-BARU', 'purchased_at' => '2026-12-03',
            'lines' => [$this->lineOf($p, ['packs' => 99])],
        ]))->assertSessionHasNoErrors();

        $p->refresh();
        $this->assertSame('INV-BARU', $p->invoice_no);
        $batch = $p->batches()->first();
        $this->assertSame(95, $batch->qty_in);
        $this->assertSame(80, $batch->qty_remaining);
        $this->assertSame('2026-12-03', $batch->received_at->toDateString());
    }

    public function test_service_menolak_ubah_barang_saat_stok_terpakai_dan_pembelian_batal(): void
    {
        $p = $this->buy();
        $service = app(PurchaseService::class);
        $header = ['supplier_id' => $this->supplier->id, 'purchased_at' => '2026-12-01'];

        $p->batches()->first()->update(['qty_remaining' => 10]);
        try {
            $service->update($p, $header, [$this->lineOf($p->fresh())]);
            $this->fail('Seharusnya ditolak');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('sudah terpakai', $e->getMessage());
        }
        $this->assertSame(95, $p->batches()->first()->qty_in);

        $p->batches()->first()->update(['qty_remaining' => 95]);
        $service->void($p->fresh(), 'salah');
        $this->post("/admin/pembelian/{$p->id}/ubah", $this->payload())->assertSessionHas('error');
        $this->get("/admin/pembelian/{$p->id}/ubah")->assertForbidden();
    }

    public function test_ubah_tidak_bisa_mengambil_batch_pembelian_lain(): void
    {
        $a = $this->buy(['invoice_no' => 'A']);
        $b = $this->buy(['invoice_no' => 'B']);

        $this->post("/admin/pembelian/{$a->id}/ubah", $this->payload(['lines' => [$this->lineOf($b, ['packs' => 50])]]))->assertSessionHas('error');
        $this->assertSame(95, $b->batches()->first()->qty_in);
    }

    public function test_validasi_dan_izin_ubah(): void
    {
        $p = $this->buy();

        $this->post("/admin/pembelian/{$p->id}/ubah", $this->payload(['lines' => []]))->assertSessionHasErrors('lines');
        $this->post("/admin/pembelian/{$p->id}/ubah", $this->payload(['lines' => [$this->lineOf($p, ['price_per_pack' => ''])]]))->assertSessionHasErrors('lines.0.price_per_pack');
        $this->post("/admin/pembelian/{$p->id}/ubah", $this->payload(['lines' => [$this->lineOf($p, ['packs' => 0, 'loose_units' => 0])]]))->assertSessionHas('error');
        $this->assertSame(95, $p->batches()->first()->qty_in);

        $this->actingAs(User::factory()->withPermissions(['purchases.view', 'purchases.create'])->create());
        $this->get("/admin/pembelian/{$p->id}/ubah")->assertForbidden();
        $this->post("/admin/pembelian/{$p->id}/ubah", $this->payload())->assertForbidden();
        $this->get("/admin/pembelian/{$p->id}")->assertOk()->assertDontSee("/admin/pembelian/{$p->id}/ubah", false);

        $this->actingAs(User::factory()->withPermissions(['purchases.edit'])->create());
        $this->get("/admin/pembelian/{$p->id}/ubah")->assertOk();
    }

    public function test_supplier_nonaktif_tetap_bisa_dipertahankan_saat_ubah(): void
    {
        $p = $this->buy();
        $this->supplier->update(['is_active' => false]);

        $this->post("/admin/pembelian/{$p->id}/ubah", $this->payload(['note' => 'revisi', 'lines' => [$this->lineOf($p)]]))->assertSessionHasNoErrors();
        $this->assertSame('revisi', $p->fresh()->note);
    }

    private function credit(array $override = []): Purchase
    {
        return $this->buy(array_merge(['payment_method' => 'credit', 'due_at' => now()->addDays(10)->toDateString()], $override));
    }

    public function test_tunai_dan_transfer_langsung_lunas(): void
    {
        $cash = $this->buy(['invoice_no' => 'C1']);
        $transfer = $this->buy(['invoice_no' => 'T1', 'payment_method' => 'transfer']);

        foreach ([$cash, $transfer] as $p) {
            $this->assertSame(190000, $p->paid_amount);
            $this->assertSame(0, $p->remaining());
            $this->assertSame('paid', $p->paymentStatus());
            $this->assertNull($p->due_at);
        }
        $this->assertSame('transfer', $transfer->payment_method);
    }

    public function test_pembelian_kredit_menjadi_hutang_dengan_jatuh_tempo(): void
    {
        $p = $this->credit();

        $this->assertSame(0, $p->paid_amount);
        $this->assertSame(190000, $p->remaining());
        $this->assertSame('unpaid', $p->paymentStatus());
        $this->assertSame(now()->addDays(10)->toDateString(), $p->due_at->toDateString());

        // Tanpa tanggal, jatuh tempo bawaan 7 hari dari tanggal beli.
        $this->post('/admin/pembelian', array_merge($this->payload(['invoice_no' => 'K2', 'payment_method' => 'credit']), []))->assertSessionHasErrors('due_at');
        $this->get("/admin/pembelian/{$p->id}")->assertOk()->assertSee('Belum lunas')->assertSee('Bayar hutang')->assertSee('Sisa hutang');
    }

    public function test_validasi_cara_bayar_dan_jatuh_tempo(): void
    {
        $this->post('/admin/pembelian', $this->payload(['payment_method' => 'bitcoin']))->assertSessionHasErrors('payment_method');
        $this->post('/admin/pembelian', $this->payload(['payment_method' => '']))->assertSessionHasErrors('payment_method');
        $this->post('/admin/pembelian', $this->payload(['payment_method' => 'credit', 'due_at' => now()->subDay()->toDateString()]))->assertSessionHasErrors('due_at');
        // Jatuh tempo diabaikan untuk yang dibayar langsung.
        $p = $this->buy(['payment_method' => 'cash', 'due_at' => now()->addDays(3)->toDateString()]);
        $this->assertNull($p->due_at);
        $this->assertSame(0, Purchase::where('payment_method', 'bitcoin')->count());
    }

    public function test_bayar_cicilan_sampai_lunas(): void
    {
        $p = $this->credit();
        $ajax = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

        $this->postJson("/admin/pembelian/{$p->id}/bayar", ['amount' => 100000, 'paid_at' => now()->toDateString(), 'method' => 'transfer', 'note' => 'DP'], $ajax)
            ->assertOk()->assertJson(['redirect' => url("/admin/pembelian/{$p->id}")]);
        $this->assertSame(100000, $p->fresh()->paid_amount);
        $this->assertSame('unpaid', $p->fresh()->paymentStatus());

        $this->postJson("/admin/pembelian/{$p->id}/bayar", ['amount' => 90000, 'paid_at' => now()->toDateString(), 'method' => 'cash'], $ajax)->assertOk();
        $this->assertSame('paid', $p->fresh()->paymentStatus());
        $this->assertSame(0, $p->fresh()->remaining());

        $this->get("/admin/pembelian/{$p->id}")->assertOk()->assertSee('Lunas')->assertSee('DP')->assertDontSee('Bayar hutang');
    }

    public function test_pembayaran_tidak_boleh_melebihi_sisa_atau_nol(): void
    {
        $p = $this->credit();
        $ajax = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];
        $body = fn (int $amount) => ['amount' => $amount, 'paid_at' => now()->toDateString(), 'method' => 'cash'];

        $this->postJson("/admin/pembelian/{$p->id}/bayar", $body(190001), $ajax)->assertStatus(422)->assertJsonPath('message', 'Pembayaran melebihi sisa hutang (Rp190.000).');
        $this->postJson("/admin/pembelian/{$p->id}/bayar", $body(0), $ajax)->assertStatus(422)->assertJsonValidationErrors('amount');
        $this->postJson("/admin/pembelian/{$p->id}/bayar", array_merge($body(1000), ['method' => 'credit']), $ajax)->assertStatus(422)->assertJsonValidationErrors('method');
        $this->postJson("/admin/pembelian/{$p->id}/bayar", array_merge($body(1000), ['paid_at' => now()->addDay()->toDateString()]), $ajax)->assertStatus(422)->assertJsonValidationErrors('paid_at');
        $this->assertSame(0, $p->fresh()->paid_amount);

        $cash = $this->buy(['invoice_no' => 'CASH']);
        $this->postJson("/admin/pembelian/{$cash->id}/bayar", $body(1000), $ajax)->assertStatus(422)->assertJsonPath('message', 'Pembelian ini dibayar saat membeli, tidak ada hutang.');
    }

    public function test_batalkan_pembayaran_mengembalikan_sisa_hutang(): void
    {
        $p = $this->credit();
        $payment = app(PurchaseService::class)->pay($p, 190000, 'cash', now()->toDateString());
        $this->assertSame('paid', $p->fresh()->paymentStatus());

        $this->post("/admin/pembelian/{$p->id}/bayar/{$payment->id}/batal", ['reason' => 'salah catat'])->assertRedirect("/admin/pembelian/{$p->id}");

        $this->assertSame(0, $p->fresh()->paid_amount);
        $this->assertSame(190000, $p->fresh()->remaining());
        $this->assertNotNull($payment->fresh()->voided_at);
        $this->get("/admin/pembelian/{$p->id}")->assertSee('salah catat');

        $this->post("/admin/pembelian/{$p->id}/bayar/{$payment->id}/batal", [])->assertSessionHas('error'); // sudah batal
        $this->post("/admin/pembelian/{$this->buy(['invoice_no' => 'X'])->id}/bayar/{$payment->id}/batal", [])->assertNotFound(); // bukan milik nota itu
    }

    public function test_pembelian_kredit_yang_sudah_dicicil_tidak_bisa_dibatalkan_sebelum_pembayarannya(): void
    {
        $p = $this->credit();
        $payment = app(PurchaseService::class)->pay($p, 50000, 'cash', now()->toDateString());

        $this->post("/admin/pembelian/{$p->id}/batal", ['reason' => 'salah input'])->assertSessionHas('error');
        $this->assertNull($p->fresh()->voided_at);

        app(PurchaseService::class)->voidPayment($payment, 'koreksi');
        $this->post("/admin/pembelian/{$p->id}/batal", ['reason' => 'salah input'])->assertRedirect("/admin/pembelian/{$p->id}");
        $this->assertSame('voided', $p->fresh()->paymentStatus());
        $this->assertSame(0, $p->fresh()->remaining());
    }

    public function test_ubah_cara_bayar_dan_total_menjaga_hutang_tetap_benar(): void
    {
        $p = $this->buy();   // tunai, 190.000
        $line = fn (array $o = []) => $this->lineOf($p, $o);

        // tunai -> kredit
        $this->post("/admin/pembelian/{$p->id}/ubah", $this->payload(['payment_method' => 'credit', 'due_at' => now()->addDays(5)->toDateString(), 'lines' => [$line()]]))->assertSessionHasNoErrors();
        $this->assertSame(0, $p->fresh()->paid_amount);

        app(PurchaseService::class)->pay($p->fresh(), 150000, 'cash', now()->toDateString());

        // kredit sudah dicicil -> tunai ditolak
        $this->post("/admin/pembelian/{$p->id}/ubah", $this->payload(['payment_method' => 'cash', 'lines' => [$line()]]))->assertSessionHas('error');
        $this->assertSame('credit', $p->fresh()->payment_method);

        // total baru lebih kecil dari yang sudah dibayar ditolak, stok tidak berubah
        $this->post("/admin/pembelian/{$p->id}/ubah", $this->payload(['payment_method' => 'credit', 'due_at' => now()->addDays(5)->toDateString(), 'lines' => [$line(['packs' => 1, 'loose_units' => 0])]]))->assertSessionHas('error');
        $this->assertSame(95, $p->batches()->first()->qty_in);

        // total lebih besar: sisa hutang bertambah
        $this->post("/admin/pembelian/{$p->id}/ubah", $this->payload(['payment_method' => 'credit', 'due_at' => now()->addDays(5)->toDateString(), 'lines' => [$line(['packs' => 10, 'loose_units' => 0])]]))->assertSessionHasNoErrors();
        $this->assertSame(600000, $p->fresh()->total);
        $this->assertSame(450000, $p->fresh()->remaining());
    }

    public function test_info_nota_dan_cara_bayar_bisa_diubah_walau_stok_terpakai(): void
    {
        $p = $this->buy();
        $p->batches()->first()->update(['qty_remaining' => 50]);

        $this->post("/admin/pembelian/{$p->id}/ubah", $this->payload(['payment_method' => 'transfer']))->assertSessionHasNoErrors();
        $this->assertSame('transfer', $p->fresh()->payment_method);
        $this->assertSame(190000, $p->fresh()->paid_amount);
    }

    public function test_filter_pembayaran_ringkasan_hutang_dan_lewat_tempo(): void
    {
        $this->buy(['invoice_no' => 'TUNAI-1']);
        $this->credit(['invoice_no' => 'KREDIT-1']);
        $paid = $this->credit(['invoice_no' => 'LUNAS-1']);
        app(PurchaseService::class)->pay($paid, 190000, 'cash', now()->toDateString());
        $late = $this->credit(['invoice_no' => 'TELAT-1', 'purchased_at' => now()->subDays(20)->toDateString(), 'due_at' => now()->subDays(5)->toDateString()]);

        $this->assertSame('overdue', $late->paymentStatus());

        $this->get('/admin/pembelian?payment=paid')->assertSee('TUNAI-1')->assertSee('LUNAS-1')->assertDontSee('KREDIT-1')->assertDontSee('TELAT-1');
        $this->get('/admin/pembelian?payment=unpaid')->assertSee('KREDIT-1')->assertSee('TELAT-1')->assertDontSee('LUNAS-1')->assertDontSee('TUNAI-1');
        $this->get('/admin/pembelian?payment=overdue')->assertSee('TELAT-1')->assertDontSee('KREDIT-1');
        $this->get('/admin/pembelian?payment=ngawur')->assertOk()->assertSee('TUNAI-1');

        // Hutang: KREDIT-1 190.000 + TELAT-1 190.000.
        $this->get('/admin/pembelian')->assertSee('Hutang ke supplier')->assertSee('Rp380.000')->assertSee('Lewat tempo');
    }

    public function test_arus_kas_memakai_uang_yang_benar_benar_keluar(): void
    {
        $d = now()->toDateString();
        $this->buy();                                    // tunai 190.000 keluar sekarang
        $kredit = $this->credit(['invoice_no' => 'K']);  // belum keluar
        $report = fn () => app(ReportService::class)->summary($d, $d);

        $this->assertSame(380000, $report()['purchases']);
        $this->assertSame(190000, $report()['purchases_paid']);
        $this->assertSame(-190000, $report()['cash_flow']);

        $payment = app(PurchaseService::class)->pay($kredit, 90000, 'cash', $d);
        $this->assertSame(280000, $report()['purchases_paid']);

        app(PurchaseService::class)->voidPayment($payment, 'salah');
        $this->assertSame(190000, $report()['purchases_paid']);
    }

    public function test_form_bayar_modal_izin_dan_hutang_di_detail_supplier(): void
    {
        $p = $this->credit();

        $this->get("/admin/pembelian/{$p->id}/bayar", ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
            ->assertSee('Bayar hutang supplier')->assertSee('Lunasi semua')->assertSee('data-ajax-form', false)->assertDontSee('<html', false);
        $this->get("/admin/pembelian/{$p->id}/bayar")->assertRedirect("/admin/pembelian/{$p->id}");
        $this->get("/admin/pembelian/{$this->buy(['invoice_no' => 'T'])->id}/bayar", ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();

        $this->get("/admin/master/suppliers/{$this->supplier->id}")->assertOk()->assertSee('Hutang ke supplier')->assertSee('Rp190.000')->assertSee('Belum lunas');

        $this->actingAs(User::factory()->withPermissions(['purchases.view'])->create());
        $this->get("/admin/pembelian/{$p->id}")->assertOk()->assertDontSee('Bayar hutang');
        $this->get("/admin/pembelian/{$p->id}/bayar", ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();
        $this->post("/admin/pembelian/{$p->id}/bayar", ['amount' => 1000, 'paid_at' => now()->toDateString(), 'method' => 'cash'])->assertForbidden();

        $this->actingAs(User::factory()->withPermissions(['purchases.pay'])->create());
        $this->get("/admin/pembelian/{$p->id}/bayar", ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
    }

    public function test_form_pembelian_punya_pilihan_cara_bayar_dan_tempo_supplier(): void
    {
        $this->supplier->update(['payment_term_days' => 14]);

        $this->get('/admin/pembelian/baru')->assertOk()->assertSee('name="payment_method"', false)->assertSee('Kredit (bayar nanti)')
            ->assertSee('data-due-at', false)->assertSee('data-term-days="14"', false);
    }

    public function test_isian_angka_memakai_pemisah_ribuan(): void
    {
        $this->get('/admin/pembelian/baru')->assertOk()->assertSee('data-thousands', false)->assertSee('number-format.js', false)
            ->assertDontSee('type="number"', false);
        $this->get('/admin/master/customers')->assertOk()->assertDontSee('type="number"', false);
    }

    public function test_tombol_catat_pembelian_membuka_modal(): void
    {
        $this->get('/admin/pembelian')->assertOk()->assertSee('data-modal-url="'.route('purchases.create').'"', false);
        $this->get("/admin/master/suppliers/{$this->supplier->id}")->assertOk()
            ->assertSee('data-modal-url="'.route('purchases.create', ['supplier_id' => $this->supplier->id]).'"', false);
    }

    public function test_daftar_pencarian_filter_urut_dan_ringkasan(): void
    {
        $a = $this->buy(['invoice_no' => 'AAA-1', 'purchased_at' => '2026-12-01']);
        $b = $this->buy(['invoice_no' => 'BBB-2', 'purchased_at' => '2026-12-05', 'supplier_id' => Supplier::firstWhere('name', 'Pak Kadek')->id]);
        app(PurchaseService::class)->void($a, 'salah input');

        $this->get('/admin/pembelian')->assertOk()->assertSee('AAA-1')->assertSee('BBB-2')->assertSee('Dibatalkan');
        $this->get('/admin/pembelian?q=BBB')->assertOk()->assertSee('BBB-2')->assertDontSee('AAA-1');
        $this->get('/admin/pembelian?q=Pak+Kadek')->assertOk()->assertSee('BBB-2')->assertDontSee('AAA-1');
        $this->get('/admin/pembelian?status=voided')->assertOk()->assertSee('AAA-1')->assertDontSee('BBB-2');
        $this->get('/admin/pembelian?status=active')->assertOk()->assertSee('BBB-2')->assertDontSee('AAA-1');
        $this->get('/admin/pembelian?from=2026-12-03')->assertOk()->assertSee('BBB-2')->assertDontSee('AAA-1');
        $this->get('/admin/pembelian?to=2026-12-03')->assertOk()->assertSee('AAA-1')->assertDontSee('BBB-2');
        $this->get('/admin/pembelian?sort=total&dir=desc')->assertOk();
        $this->get('/admin/pembelian?sort=supplier&dir=asc')->assertOk();
        $this->get('/admin/pembelian?sort=status&dir=desc')->assertOk();
        $this->get('/admin/pembelian?sort=drop;table')->assertOk();

        // Ringkasan hanya menghitung yang aktif: 1 nota senilai 190.000.
        $this->get('/admin/pembelian')->assertSeeInOrder(['Jumlah nota', '1', 'Total belanja', 'Rp190.000']);
    }

    public function test_detail_pembelian_menampilkan_barang_dan_kondisi_stok(): void
    {
        $p = $this->buy();

        $this->get("/admin/pembelian/{$p->id}")->assertOk()
            ->assertSee('INV-001')->assertSee('Telur Ayam Besar')->assertSee('3 kerat 5 butir')
            ->assertSee('Rp190.000')->assertSee('Utuh')->assertSee('Batalkan pembelian');

        $this->get('/admin/pembelian/9999')->assertNotFound();
    }

    public function test_pembatalan_mengosongkan_stok_dan_butuh_alasan(): void
    {
        $p = $this->buy();

        $this->post("/admin/pembelian/{$p->id}/batal", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->assertNull($p->fresh()->voided_at);

        $this->post("/admin/pembelian/{$p->id}/batal", ['reason' => 'salah input'])->assertRedirect("/admin/pembelian/{$p->id}");
        $this->assertNotNull($p->fresh()->voided_at);
        $this->assertSame(0, $p->batches()->first()->qty_remaining);
        $this->get("/admin/pembelian/{$p->id}")->assertSee('salah input')->assertDontSee('Batalkan pembelian');

        $this->post("/admin/pembelian/{$p->id}/batal", ['reason' => 'lagi'])->assertSessionHas('error'); // sudah batal
    }

    public function test_pembelian_yang_stoknya_terpakai_tidak_bisa_dibatalkan(): void
    {
        $p = $this->buy();
        $p->batches()->first()->update(['qty_remaining' => 80]);

        $this->get("/admin/pembelian/{$p->id}")->assertOk()->assertSee('Tidak bisa dibatalkan')->assertSee('Terpakai');
        $this->post("/admin/pembelian/{$p->id}/batal", ['reason' => 'coba'])->assertSessionHas('error');
        $this->assertNull($p->fresh()->voided_at);
    }

    public function test_izin_pembelian_dijaga(): void
    {
        $p = $this->buy();

        $viewer = User::factory()->withPermissions(['purchases.view'])->create();
        $this->actingAs($viewer);
        $this->get('/admin/pembelian')->assertOk()->assertDontSee('Catat pembelian');
        $this->get("/admin/pembelian/{$p->id}")->assertOk()->assertDontSee('Batalkan pembelian');
        $this->get('/admin/pembelian/baru')->assertForbidden();
        $this->post('/admin/pembelian', $this->payload())->assertForbidden();
        $this->post("/admin/pembelian/{$p->id}/batal", ['reason' => 'x y z'])->assertForbidden();
        $this->get('/admin/saldo-awal/baru')->assertForbidden();

        $nobody = User::factory()->withPermissions(['sales.view'])->create();
        $this->actingAs($nobody)->get('/admin/pembelian')->assertForbidden();
    }

    public function test_saldo_awal_dicatat_sebagai_stok_bukan_pembelian(): void
    {
        $this->postJson('/admin/saldo-awal', [
            'received_at' => '2026-12-01', 'product_id' => $this->product->id, 'packs' => 10, 'loose_units' => 0, 'price_per_pack' => 55000,
        ], ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJson(['redirect' => url('/admin/saldo-awal')]);

        $batch = Batch::whereNull('purchase_id')->latest('id')->first();
        $this->assertSame(300, $batch->qty_in);
        $this->assertSame(550000, $batch->total_cost);
        $this->assertSame(0, Purchase::count());

        $this->get('/admin/saldo-awal')->assertOk()->assertSee('Telur Ayam Besar')->assertSee('10 kerat')->assertSee('Rp550.000');
        $this->get('/admin/pembelian')->assertOk()->assertSee('Belum ada pembelian');
    }

    public function test_saldo_awal_tidak_menampilkan_batch_dari_pembelian_dan_bisa_dicari(): void
    {
        $this->buy();
        app(PurchaseService::class)->openingBalance(['product_id' => Product::firstWhere('name', 'Telur Ayam Kecil')->id, 'packs' => 2, 'price_per_pack' => 50000], '2026-12-01');

        $this->get('/admin/saldo-awal')->assertOk()->assertSee('Telur Ayam Kecil')->assertDontSee('Telur Ayam Besar');
        $this->get('/admin/saldo-awal?q=Besar')->assertOk()->assertSee('Tidak ada hasil');
        $this->get('/admin/saldo-awal?sort=product&dir=asc')->assertOk();
        $this->get('/admin/saldo-awal?sort=qty_in&dir=desc')->assertOk();
    }

    public function test_validasi_saldo_awal(): void
    {
        $json = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

        $this->postJson('/admin/saldo-awal', ['received_at' => '2026-12-01', 'price_per_pack' => 1000], $json)->assertStatus(422)->assertJsonValidationErrors('product_id');
        $this->postJson('/admin/saldo-awal', ['received_at' => '2026-12-01', 'product_id' => $this->product->id], $json)->assertStatus(422)->assertJsonValidationErrors('price_per_pack');
        $this->postJson('/admin/saldo-awal', ['received_at' => now()->addWeek()->toDateString(), 'product_id' => $this->product->id, 'packs' => 1, 'price_per_pack' => 1000], $json)->assertStatus(422)->assertJsonValidationErrors('received_at');

        // Jumlah nol: aturan usaha, dilaporkan sebagai pesan.
        $this->postJson('/admin/saldo-awal', ['received_at' => '2026-12-01', 'product_id' => $this->product->id, 'packs' => 0, 'price_per_pack' => 1000], $json)
            ->assertStatus(422)->assertJsonPath('message', 'Jumlah barang harus lebih dari nol.');
        $this->assertSame(0, Batch::count());
    }

    public function test_form_saldo_awal_modal_dan_halaman_penuh(): void
    {
        $this->get('/admin/saldo-awal/baru', ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('data-ajax-form', false)->assertDontSee('<html', false);
        $this->get('/admin/saldo-awal/baru')->assertOk()->assertSee('<html', false);
    }

    public function test_detail_supplier_menampilkan_profil_statistik_dan_riwayat(): void
    {
        $this->supplier->update(['contact_name' => 'Pak Wayan', 'whatsapp' => '0812-3456-7890', 'latitude' => -8.1, 'longitude' => 115.2, 'payment_term_days' => 7]);
        $a = $this->buy(['invoice_no' => 'AAA-1']);
        $this->buy(['invoice_no' => 'BBB-2']);
        app(PurchaseService::class)->void($a, 'salah input');
        $this->buy(['invoice_no' => 'CCC-3', 'supplier_id' => Supplier::firstWhere('name', 'Pak Kadek')->id]);

        $this->get("/admin/master/suppliers/{$this->supplier->id}")->assertOk()
            ->assertSee('Kandang Penglatan')->assertSee('Pak Wayan')->assertSee('https://wa.me/6281234567890', false)
            ->assertSee('7 hari')->assertSee('data-map-view', false)->assertSee('leaflet.js', false)
            ->assertSee('AAA-1')->assertSee('BBB-2')->assertDontSee('CCC-3')->assertSee('Dibatalkan')
            ->assertSeeInOrder(['Jumlah pembelian', '1', 'Total belanja', 'Rp190.000']);

        $this->get('/admin/master/suppliers/9999')->assertNotFound();
    }

    public function test_detail_supplier_tanpa_lokasi_dan_tanpa_riwayat(): void
    {
        $this->get("/admin/master/suppliers/{$this->supplier->id}")->assertOk()
            ->assertSee('Titik lokasi belum diisi')->assertSee('Belum ada pembelian dari supplier ini')->assertDontSee('data-map-view', false);
    }

    public function test_nama_supplier_di_daftar_menuju_detail_dan_detail_butuh_izin_lihat(): void
    {
        $this->get('/admin/master/suppliers')->assertOk()->assertSee("/admin/master/suppliers/{$this->supplier->id}\"", false);

        $this->actingAs(User::factory()->withPermissions(['sales.view'])->create())
            ->get("/admin/master/suppliers/{$this->supplier->id}")->assertForbidden();
    }

    public function test_menu_pembelian_punya_daftar_dan_saldo_awal(): void
    {
        $this->get('/admin')->assertOk()->assertSee('Daftar pembelian')->assertSee('Saldo awal');
    }

    public function test_supplier_dengan_pembelian_tetap_tidak_bisa_dihapus(): void
    {
        $this->buy();

        $this->delete("/admin/master/suppliers/{$this->supplier->id}")->assertSessionHas('error');
        $this->assertModelExists($this->supplier);
    }
}
