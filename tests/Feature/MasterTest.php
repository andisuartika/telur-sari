<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::factory()->owner()->create());
    }

    public function test_tamu_tidak_bisa_membuka_master(): void
    {
        auth()->logout();
        $this->get('/admin/master/suppliers')->assertRedirect('/login');
    }

    public function test_daftar_ketiga_master_tampil(): void
    {
        $this->get('/admin/master/products')->assertOk()->assertSee('Telur Ayam Besar');
        $this->get('/admin/master/suppliers')->assertOk()->assertSee('Kandang Penglatan');
        $this->get('/admin/master/customers')->assertOk()->assertSee('Hotel SGR');
    }

    public function test_pencarian_menyaring_data(): void
    {
        $this->get('/admin/master/customers?q=Lovina')->assertOk()
            ->assertSee('Hotel The Lovina')->assertDontSee('Hotel SGR');
        $this->get('/admin/master/customers?q=zzz')->assertOk()->assertSee('Tidak ada hasil');
    }

    public function test_tambah_ubah_hapus_pelanggan(): void
    {
        $this->post('/admin/master/customers', ['name' => 'Warung Ibu Sari', 'phone' => '0812-3456'])
            ->assertRedirect('/admin/master/customers')->assertSessionHas('success');
        $customer = Customer::firstWhere('name', 'Warung Ibu Sari');

        $this->put("/admin/master/customers/{$customer->id}", ['name' => 'Warung Bu Sari', 'address' => 'Singaraja'])
            ->assertRedirect('/admin/master/customers');
        $this->assertSame('Singaraja', $customer->fresh()->address);

        $this->delete("/admin/master/customers/{$customer->id}")->assertRedirect('/admin/master/customers');
        $this->assertModelMissing($customer);
    }

    public function test_nama_harus_unik_tetapi_boleh_sama_saat_mengubah_diri_sendiri(): void
    {
        $this->post('/admin/master/suppliers', ['name' => 'Kandang Penglatan'])->assertSessionHasErrors('name');

        $supplier = Supplier::firstWhere('name', 'Kandang Penglatan');
        $this->put("/admin/master/suppliers/{$supplier->id}", ['name' => 'Kandang Penglatan', 'phone' => '0361'])
            ->assertSessionHasNoErrors();
    }

    public function test_telepon_tidak_boleh_berisi_huruf(): void
    {
        $this->post('/admin/master/suppliers', ['name' => 'Baru', 'phone' => 'abc'])->assertSessionHasErrors('phone');
    }

    public function test_jenis_telur_bisa_dinonaktifkan(): void
    {
        $type = Product::firstWhere('name', 'Telur Ayam Kecil');

        $fields = ['name' => $type->name, 'unit' => 'butir', 'pack_unit' => 'kerat', 'units_per_pack' => 30];

        $this->put("/admin/master/products/{$type->id}", $fields)->assertRedirect();
        $this->assertFalse($type->fresh()->is_active);

        $this->put("/admin/master/products/{$type->id}", $fields + ['is_active' => '1'])->assertRedirect();
        $this->assertTrue($type->fresh()->is_active);
    }

    public function test_data_yang_dipakai_transaksi_tidak_bisa_dihapus(): void
    {
        $type = Product::firstWhere('name', 'Telur Ayam Besar');
        $supplier = Supplier::first();
        app(PurchaseService::class)->record(
            ['supplier_id' => $supplier->id, 'purchased_at' => '2026-12-01'],
            [['product_id' => $type->id, 'packs' => 5, 'price_per_pack' => 43000]],
        );

        $this->delete("/admin/master/suppliers/{$supplier->id}")->assertSessionHas('error');
        $this->assertModelExists($supplier);

        $this->delete("/admin/master/products/{$type->id}")->assertSessionHas('error');
        $this->assertModelExists($type);
    }
}
