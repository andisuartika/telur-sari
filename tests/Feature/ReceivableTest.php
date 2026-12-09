<?php

namespace Tests\Feature;

use App\Models\Batch;
use App\Models\Customer;
use App\Models\PaymentReminder;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Support\Receivables;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tagihan per pelanggan, umur piutang, dan pengingat WhatsApp. */
class ReceivableTest extends TestCase
{
    use RefreshDatabase;

    private Batch $batch;

    private Customer $sgr;

    private Customer $krisna;

    private User $owner;

    private array $ajax = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->owner = User::factory()->owner()->create(['name' => 'Bu Sari']);
        $this->actingAs($this->owner);
        config(['telur.business.name' => 'Telur Sari', 'telur.business.bank' => 'BRI 1234 a.n. Telur Sari']);

        $this->sgr = Customer::firstWhere('name', 'Hotel SGR');
        $this->sgr->update(['whatsapp' => '0812-1111-2222']);
        $this->krisna = Customer::firstWhere('name', 'Krisna 1');
        $this->batch = app(PurchaseService::class)->record(
            ['supplier_id' => Supplier::first()->id, 'purchased_at' => now()->subDays(60)->toDateString()],
            [['product_id' => Product::firstWhere('name', 'Telur Ayam Besar')->id, 'packs' => 100, 'price_per_pack' => 60000]],
        )->batches()->first();
    }

    /** Nota 1 kerat Rp100.000 per $packs, jatuh tempo $dueInDays dari hari ini (negatif = sudah lewat). */
    private function sell(Customer $customer, int $packs, int $dueInDays, int $paid = 0): Sale
    {
        $sold = now()->addDays(min($dueInDays, 0) - 5)->toDateString();
        $this->postJson('/admin/penjualan', [
            'customer_id' => $customer->id,
            'sold_at' => $sold,
            'due_at' => now()->addDays($dueInDays)->toDateString(),
            'paid_amount' => $paid,
            'payment_method' => 'cash',
            'lines' => [['batch_id' => $this->batch->id, 'unit' => 'pack', 'quantity' => $packs, 'unit_price' => 100000]],
        ], $this->ajax)->assertOk();

        return Sale::latest('id')->first();
    }

    public function test_umur_piutang_per_pelanggan(): void
    {
        $this->sell($this->sgr, 1, 5);       // belum jatuh tempo
        $this->sell($this->sgr, 2, -3);      // telat 3 hari
        $this->sell($this->sgr, 3, -10);     // telat 10 hari
        $this->sell($this->krisna, 4, -40, paid: 100000);   // telat 40 hari, sisa 300.000
        $this->sell(Customer::firstWhere('name', 'Krisna 2'), 1, 2, paid: 100000);   // lunas, tidak tampil

        $rows = Receivables::byCustomer()->keyBy(fn ($r) => $r['customer']->name);
        $this->assertSame(['Hotel SGR', 'Krisna 1'], $rows->keys()->sort()->values()->all());
        $this->assertSame(['current' => 100000, 'd7' => 200000, 'd30' => 300000, 'older' => 0], $rows['Hotel SGR']['buckets']);
        $this->assertSame(500000, $rows['Hotel SGR']['overdue']);
        $this->assertSame(10, $rows['Hotel SGR']['days_late']);
        $this->assertSame(300000, $rows['Krisna 1']['buckets']['older']);

        $this->get('/admin/tagihan')->assertOk()
            ->assertSee('Rp900.000')            // total piutang
            ->assertSee('Rp800.000')            // lewat jatuh tempo
            ->assertSee('2 pelanggan menunggak')
            ->assertSee('Telat 40 hari')->assertSee('Telat 10 hari')
            ->assertSee('Umur piutang')->assertSee('Telat &gt; 30 hari', false)
            ->assertSeeInOrder(['Hotel SGR', 'Krisna 1'])   // lewat tempo terbesar dulu
            ->assertDontSee('Krisna 2')
            ->assertSee('Belum pernah')
            ->assertSee('Nomor WA belum diisi');
    }

    public function test_filter_cari_dan_urut(): void
    {
        $this->sell($this->sgr, 1, 5);
        $this->sell($this->krisna, 4, -40);

        $this->get('/admin/tagihan?status=overdue')->assertSee('Krisna 1')->assertDontSee('>Hotel SGR<', false);
        $this->get('/admin/tagihan?status=current')->assertSee('Hotel SGR')->assertDontSee('Telat 40 hari');
        $this->get('/admin/tagihan?status=soon')->assertSee('Hotel SGR')->assertDontSee('Telat 40 hari');
        $this->get('/admin/tagihan?q=krisna')->assertSee('Telat 40 hari')->assertDontSee('Belum jatuh tempo</span>', false);
        $this->get('/admin/tagihan?sort=name&dir=asc')->assertSeeInOrder(['Hotel SGR', 'Krisna 1']);
        $this->get('/admin/tagihan?sort=total&dir=asc')->assertSeeInOrder(['Hotel SGR', 'Krisna 1']);
    }

    public function test_pesan_pengingat_whatsapp(): void
    {
        $a = $this->sell($this->sgr, 2, -3, paid: 50000);
        $b = $this->sell($this->sgr, 1, 0);
        $c = $this->sell($this->sgr, 1, 4);

        $msg = Receivables::message($this->sgr, Sale::open()->where('customer_id', $this->sgr->id)->orderBy('due_at')->get());
        $this->assertStringContainsString("Halo Hotel SGR,\nkami dari Telur Sari", $msg);
        $this->assertStringContainsString("1. {$a->number} (".$a->sold_at->format('d/m/Y').') sisa Rp150.000, lewat jatuh tempo 3 hari', $msg);
        $this->assertStringContainsString("2. {$b->number}", $msg);
        $this->assertStringContainsString('jatuh tempo hari ini', $msg);
        $this->assertStringContainsString("3. {$c->number}", $msg);
        $this->assertStringContainsString('jatuh tempo '.now()->addDays(4)->format('d/m/Y'), $msg);
        $this->assertStringContainsString('Total tagihan: Rp350.000', $msg);
        $this->assertStringContainsString('Pembayaran transfer ke: BRI 1234 a.n. Telur Sari', $msg);

        $this->get('/admin/tagihan')->assertSee('https://wa.me/6281211112222?text='.rawurlencode('Halo Hotel SGR,'), false);
    }

    public function test_kirim_pengingat_dicatat(): void
    {
        $this->sell($this->sgr, 2, -3);

        $this->postJson("/admin/tagihan/{$this->sgr->id}/ingatkan", [], $this->ajax)->assertOk()
            ->assertJsonPath('url', fn ($url) => str_starts_with($url, 'https://wa.me/6281211112222?text='));

        $rem = PaymentReminder::sole();
        $this->assertSame([$this->sgr->id, $this->owner->id, 200000, 1], [$rem->customer_id, $rem->user_id, $rem->amount, $rem->sale_count]);

        $this->get('/admin/tagihan')->assertSee('Bu Sari')->assertDontSee('Belum pernah');
        $this->get("/admin/master/customers/{$this->sgr->id}")->assertSee('Ingatkan tagihan')->assertSee("/admin/tagihan/{$this->sgr->id}/ingatkan", false);

        // Tanpa JavaScript: dialihkan langsung ke WhatsApp.
        $this->post("/admin/tagihan/{$this->sgr->id}/ingatkan")->assertRedirectContains('https://wa.me/6281211112222');
        $this->assertSame(2, PaymentReminder::count());
    }

    public function test_pengingat_ditolak_tanpa_nomor_atau_tanpa_tagihan(): void
    {
        $this->sell($this->krisna, 1, -2);

        $this->postJson("/admin/tagihan/{$this->krisna->id}/ingatkan", [], $this->ajax)
            ->assertStatus(422)->assertJsonPath('message', 'Nomor WhatsApp Krisna 1 belum diisi.');
        $this->postJson("/admin/tagihan/{$this->sgr->id}/ingatkan", [], $this->ajax)
            ->assertStatus(422)->assertJsonPath('message', 'Pelanggan ini tidak punya tagihan.');
        $this->assertSame(0, PaymentReminder::count());

        $this->get("/admin/master/customers/{$this->sgr->id}")->assertDontSee('Ingatkan tagihan');
    }

    public function test_izin_lihat_dan_kirim_pengingat(): void
    {
        $this->sell($this->sgr, 1, -2);

        $this->actingAs(User::factory()->withPermissions(['payments.view'])->create());
        $this->get('/admin/tagihan')->assertOk()->assertSee('Hotel SGR')->assertDontSee('data-remind=', false);
        $this->postJson("/admin/tagihan/{$this->sgr->id}/ingatkan", [], $this->ajax)->assertForbidden();
        $this->get('/admin/pembayaran')->assertSee(route('receivables.index'), false);   // menu Tagihan

        $this->actingAs(User::factory()->withPermissions(['payments.view', 'payments.remind'], 'Penagih')->create());
        $this->get('/admin/tagihan')->assertSee('data-remind=', false);
        $this->postJson("/admin/tagihan/{$this->sgr->id}/ingatkan", [], $this->ajax)->assertOk();

        $this->actingAs(User::factory()->withPermissions(['products.view'], 'Gudang')->create());
        $this->get('/admin/tagihan')->assertForbidden();
    }

    public function test_kosong_bila_semua_lunas(): void
    {
        $this->get('/admin/tagihan')->assertOk()->assertSee('Semua tagihan sudah lunas.')->assertDontSee('Umur piutang');
    }
}
