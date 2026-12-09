<?php

namespace Tests\Feature;

use App\Enums\AdjustmentReason;
use App\Enums\PaymentMethod;
use App\Enums\SaleUnit;
use App\Models\Batch;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\PurchaseService;
use App\Services\ReportService;
use App\Services\SaleService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

/** Tahap 7: pengeluaran, laporan laba rugi/arus kas, export Excel, dan versi cetak. */
class ReportTest extends TestCase
{
    use RefreshDatabase;

    private Batch $batch;   // 100 kerat, modal Rp60.000/kerat (Rp2.000/butir), dibeli tunai 1 Des

    private array $ajax = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::factory()->owner()->create());

        $this->batch = app(PurchaseService::class)->record(
            ['supplier_id' => Supplier::first()->id, 'purchased_at' => '2026-12-01', 'payment_method' => 'cash'],
            [['product_id' => Product::firstWhere('name', 'Telur Ayam Besar')->id, 'packs' => 100, 'price_per_pack' => 60000]],
        )->batches()->first();
    }

    private function expense(array $over = []): array
    {
        return array_merge(['spent_at' => '2026-12-02', 'category' => 'Bensin / transport', 'amount' => 50000, 'method' => 'cash', 'note' => 'antar Lovina'], $over);
    }

    /** Data contoh: 2 nota (1 Des dan 3 Des), 1 pembayaran, telur retak, 2 pengeluaran (1 dibatalkan). */
    private function scenario(): void
    {
        $sales = app(SaleService::class);
        $hotel = Customer::firstWhere('name', 'Hotel SGR');
        $krisna = Customer::firstWhere('name', 'Krisna 1');

        $sales->record(['customer_id' => $hotel->id, 'sold_at' => '2026-12-01', 'due_at' => '2026-12-08'],
            [['batch_id' => $this->batch->id, 'quantity' => 10, 'unit' => SaleUnit::Pack, 'unit_price' => 65000]],
            ['amount' => 650000, 'method' => PaymentMethod::Cash]);                                                     // omzet 650rb, HPP 600rb
        $sales->record(['customer_id' => $krisna->id, 'sold_at' => '2026-12-03', 'due_at' => '2026-12-10'],
            [['batch_id' => $this->batch->id, 'quantity' => 5, 'unit' => SaleUnit::Pack, 'unit_price' => 70000]]);      // omzet 350rb, HPP 300rb, belum bayar
        app(PaymentService::class)->receive($krisna->id, 100000, PaymentMethod::Transfer, '2026-12-04');

        app(StockService::class)->adjust($this->batch, -30, AdjustmentReason::Cracked, '2026-12-03');                   // kerugian 60rb

        $this->postJson('/admin/pengeluaran', $this->expense(), $this->ajax)->assertOk();                                       // 50rb
        $this->postJson('/admin/pengeluaran', $this->expense(['spent_at' => '2026-12-04', 'category' => 'Gaji / upah', 'amount' => 200000, 'note' => 'gaji Komang']), $this->ajax)->assertOk();
        $this->postJson('/admin/pengeluaran', $this->expense(['amount' => 999000]), $this->ajax)->assertOk();
        $this->post('/admin/pengeluaran/'.Expense::latest('id')->first()->id.'/batal', ['reason' => 'dobel']);
    }

    // ---------- Pengeluaran ----------

    public function test_catat_ubah_dan_batalkan_pengeluaran(): void
    {
        $this->get('/admin/pengeluaran/baru', $this->ajax)->assertOk()->assertSee('Catat pengeluaran')->assertSee('Bensin / transport')->assertSee('data-create="local"', false);

        $this->postJson('/admin/pengeluaran', $this->expense(['category' => 'Servis timbangan']), $this->ajax)
            ->assertOk()->assertJson(['redirect' => url('/admin/pengeluaran')]);
        $e = Expense::first();
        $this->assertSame(50000, $e->amount);
        $this->assertSame(PaymentMethod::Cash, $e->method);
        $this->assertContains('Servis timbangan', Expense::categories());

        $this->get("/admin/pengeluaran/{$e->id}/ubah", $this->ajax)->assertOk()->assertSee('Ubah pengeluaran')->assertSee('antar Lovina');
        $this->postJson("/admin/pengeluaran/{$e->id}/ubah", $this->expense(['amount' => 75000, 'method' => 'transfer']), $this->ajax)->assertOk();
        $this->assertSame(75000, $e->fresh()->amount);
        $this->assertSame(PaymentMethod::Transfer, $e->fresh()->method);

        $this->post("/admin/pengeluaran/{$e->id}/batal")->assertSessionHas('success');
        $this->assertNotNull($e->fresh()->voided_at);
        $this->assertSame('Dibatalkan pengguna', $e->fresh()->void_reason);

        $this->post("/admin/pengeluaran/{$e->id}/batal")->assertSessionHas('error', 'Pengeluaran ini sudah dibatalkan.');
        $this->postJson("/admin/pengeluaran/{$e->id}/ubah", $this->expense(), $this->ajax)->assertStatus(422)->assertJson(['message' => 'Pengeluaran yang sudah dibatalkan tidak bisa diubah.']);
        $this->get("/admin/pengeluaran/{$e->id}/ubah", $this->ajax)->assertNotFound();
    }

    public function test_pengeluaran_divalidasi(): void
    {
        $this->postJson('/admin/pengeluaran', $this->expense(['amount' => '0', 'category' => '', 'method' => 'kredit', 'spent_at' => now()->addDay()->toDateString()]), $this->ajax)
            ->assertStatus(422)->assertJsonValidationErrors(['amount', 'category', 'method', 'spent_at']);

        $this->assertSame(0, Expense::count());
    }

    public function test_daftar_pengeluaran_dengan_filter(): void
    {
        $this->scenario();

        $this->get('/admin/pengeluaran')->assertOk()->assertSee('Gaji / upah')->assertSee('antar Lovina')->assertDontSee('Rp999.000')
            ->assertViewHas('summary', fn ($s) => $s['total'] === 250000 && $s['count'] === 2 && $s['top']['category'] === 'Gaji / upah');
        $this->get('/admin/pengeluaran?status=void')->assertSee('Rp999.000')->assertSee('dobel');
        $this->get('/admin/pengeluaran?'.http_build_query(['category' => 'Gaji / upah']))->assertViewHas('expenses', fn ($e) => $e->total() === 1);
        $this->get('/admin/pengeluaran?q=lovina')->assertViewHas('expenses', fn ($e) => $e->total() === 1);
        $this->get('/admin/pengeluaran?from=2026-12-03&to=2026-12-31')->assertViewHas('expenses', fn ($e) => $e->total() === 1);
        $this->get('/admin/pengeluaran?sort=amount&dir=desc')->assertOk()->assertSeeInOrder(['Rp200.000', 'Rp50.000']);
    }

    // ---------- Laporan ----------

    public function test_ringkasan_laporan_tanpa_yang_dibatalkan(): void
    {
        $this->scenario();
        $s = app(ReportService::class)->summary('2026-12-01', '2026-12-31');

        $this->assertSame(1000000, $s['revenue']);
        $this->assertSame(900000, $s['cogs']);
        $this->assertSame(60000, $s['losses']);
        $this->assertSame(250000, $s['expenses']);          // yang dibatalkan tidak dihitung
        $this->assertSame(-210000, $s['net_profit']);
        $this->assertSame(750000, $s['cash_in']);
        $this->assertSame(6000000, $s['purchases_paid']);
        $this->assertSame(750000 - 6000000 - 250000, $s['cash_flow']);
    }

    public function test_rincian_per_hari_dan_per_bulan_cocok_dengan_ringkasan(): void
    {
        $this->scenario();
        $report = app(ReportService::class);

        $days = $report->periods('2026-12-01', '2026-12-05');
        $this->assertSame(['2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04', '2026-12-05'], array_column($days, 'key'));
        $this->assertSame([650000, 0, 350000, 0, 0], array_column($days, 'revenue'));
        $this->assertSame([0, 50000, 0, 200000, 0], array_column($days, 'expenses'));
        $this->assertSame(60000, $days[2]['losses']);
        $this->assertSame(-10000, $days[2]['net_profit']);     // 350 - 300 - 60

        $summary = $report->summary('2026-12-01', '2026-12-05');
        foreach (['revenue', 'cogs', 'losses', 'expenses', 'net_profit', 'cash_in', 'purchases_paid', 'cash_flow'] as $k) {
            $this->assertSame($summary[$k], array_sum(array_column($days, $k)), $k);
        }

        $months = $report->periods('2026-11-15', '2027-01-10', 'month');
        $this->assertSame(['2026-11', '2026-12', '2027-01'], array_column($months, 'key'));
        $this->assertSame(1000000, $months[1]['revenue']);
    }

    public function test_rincian_per_produk_pelanggan_dan_kategori(): void
    {
        $this->scenario();
        $report = app(ReportService::class);

        $p = $report->byProduct('2026-12-01', '2026-12-31')->first();
        $this->assertSame(['Telur Ayam Besar', 450, 1000000, 900000, 100000], [$p['product']->name, $p['units'], $p['revenue'], $p['cogs'], $p['profit']]);

        $c = $report->byCustomer('2026-12-01', '2026-12-31');
        $this->assertSame(['Hotel SGR', 'Krisna 1'], $c->map(fn ($r) => $r['customer']->name)->all());
        $this->assertSame(250000, $c[1]['receivable']);

        $this->assertSame([['category' => 'Gaji / upah', 'count' => 1, 'amount' => 200000], ['category' => 'Bensin / transport', 'count' => 1, 'amount' => 50000]],
            $report->expensesByCategory('2026-12-01', '2026-12-31')->all());
    }

    public function test_halaman_laporan(): void
    {
        $this->scenario();

        $this->get('/admin/laporan?preset=custom&from=2026-12-01&to=2026-12-31')->assertOk()
            ->assertSee('Laporan')->assertSee('01 Desember 2026')->assertSee('Laba rugi')->assertSee('Arus kas')->assertSee('Posisi saat ini')
            ->assertSee('Rp1.000.000')->assertSee('−Rp210.000')->assertSee('Telur Ayam Besar')->assertSee('Gaji / upah')->assertSee('Krisna 1')
            ->assertSee('report-chart')->assertSee('/admin/laporan/excel?', false)->assertSee('/admin/laporan/cetak?', false)
            ->assertViewHas('group', 'day')->assertViewHas('periods', fn ($p) => count($p) === 31)
            ->assertViewHas('position', fn ($p) => $p['receivable'] === 250000 && $p['payable'] === 0 && $p['stock'] === 5040000);

        // Pilihan cepat dan pengelompokan.
        $this->get('/admin/laporan')->assertViewHas('preset', 'month')->assertViewHas('from', today()->startOfMonth()->toDateString());
        $this->get('/admin/laporan?preset=year')->assertViewHas('group', 'month');
        $this->get('/admin/laporan?preset=custom&from=2026-12-31&to=2026-12-01')->assertViewHas('from', '2026-12-01');   // tertukar dibalik
        $this->get('/admin/laporan?preset=custom&from=2026-12-01&to=2026-12-31&group=month')->assertViewHas('periods', fn ($p) => count($p) === 1);
    }

    public function test_versi_cetak(): void
    {
        $this->scenario();

        $this->get('/admin/laporan/cetak?preset=custom&from=2026-12-01&to=2026-12-31')->assertOk()
            ->assertSee('LAPORAN')->assertSee('Cetak / simpan PDF')->assertSee('Laba bersih')->assertSee('1.000.000')->assertSee('Gaji / upah');
    }

    public function test_export_excel(): void
    {
        $this->scenario();

        $res = $this->get('/admin/laporan/excel?preset=custom&from=2026-12-01&to=2026-12-31')->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('laporan-telur-sari-2026-12-01_2026-12-31.xlsx', $res->headers->get('content-disposition'));

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($res->getFile()->getPathname()));
        $workbook = $zip->getFromName('xl/workbook.xml');
        foreach (['Ringkasan', 'Per hari', 'Per produk', 'Pelanggan', 'Nota penjualan', 'Pengeluaran'] as $sheet) {
            $this->assertStringContainsString('name="'.$sheet.'"', $workbook);
        }
        $summary = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('Laba bersih', $summary);
        $this->assertStringContainsString('<v>-210000</v>', $summary);
        $this->assertStringContainsString('Krisna 1', $zip->getFromName('xl/worksheets/sheet5.xml'));
        $this->assertStringNotContainsString('999000', $zip->getFromName('xl/worksheets/sheet6.xml'));
        $this->assertNotFalse(simplexml_load_string($zip->getFromName('xl/worksheets/sheet2.xml')));
        $zip->close();
    }

    // ---------- Izin dan menu ----------

    public function test_izin_pengeluaran_dan_laporan(): void
    {
        $this->actingAs(User::factory()->withPermissions(['expenses.view'])->create());
        $this->get('/admin/pengeluaran')->assertOk()->assertDontSee('Catat pengeluaran');
        $this->get('/admin/pengeluaran/baru')->assertForbidden();
        $this->post('/admin/pengeluaran', $this->expense())->assertForbidden();
        $this->get('/admin/laporan')->assertForbidden();
        $this->get('/admin/laporan/excel')->assertForbidden();

        $this->actingAs(User::factory()->withPermissions(['reports.view'])->create());
        $this->get('/admin/laporan')->assertOk();
        $this->get('/admin/laporan/cetak')->assertOk();
        $this->get('/admin/pengeluaran')->assertForbidden();
    }

    public function test_menu_pengeluaran_dan_laporan(): void
    {
        $this->get('/admin')->assertOk()->assertSee(route('expenses.index'), false)->assertSee(route('reports.index'), false);
    }
}
