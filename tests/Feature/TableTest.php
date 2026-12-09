<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tabel data (urut, cari, halaman, hapus massal) dan form modal (AJAX). */
class TableTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->owner = User::factory()->owner()->create();
        $this->actingAs($this->owner);
    }

    public function test_urut_naik_dan_turun_menurut_kolom(): void
    {
        $this->get('/admin/master/customers?sort=name&dir=asc')->assertOk()->assertSeeInOrder(['Customer Umum', 'Hotel SGR']);
        $this->get('/admin/master/customers?sort=name&dir=desc')->assertOk()->assertSeeInOrder(['Pana Mena', 'Hotel SGR']);
    }

    public function test_kolom_urut_tidak_dikenal_diabaikan(): void
    {
        $this->get('/admin/master/customers?sort=password;drop&dir=sideways')->assertOk();
    }

    public function test_jumlah_baris_per_halaman_dan_info_halaman(): void
    {
        $this->get('/admin/master/customers?per_page=10')->assertOk()->assertSee('Menampilkan 1–10 dari 11');
        $this->get('/admin/master/customers?per_page=10&page=2')->assertOk()->assertSee('Menampilkan 11–11 dari 11');
    }

    public function test_form_modal_dikembalikan_sebagai_potongan_tanpa_layout(): void
    {
        $this->get('/admin/master/products/create', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('data-ajax-form', false)->assertDontSee('<html', false);

        $this->get('/admin/master/products/create')->assertOk()->assertSee('<html', false);
    }

    public function test_simpan_lewat_modal_mengembalikan_alamat_tujuan_atau_galat_422(): void
    {
        $json = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'];

        $this->postJson('/admin/master/customers', ['name' => 'Toko Baru'], $json)
            ->assertOk()->assertJson(['redirect' => url('/admin/master/customers')]);
        $this->assertDatabaseHas('customers', ['name' => 'Toko Baru']);

        $this->postJson('/admin/master/customers', ['name' => ''], $json)
            ->assertStatus(422)->assertJsonValidationErrors('name');
    }

    public function test_hapus_massal_melewati_yang_sudah_dipakai_transaksi(): void
    {
        $free = Customer::create(['name' => 'Bebas']);
        $kept = Unit::where('name', 'butir')->first(); // dipakai produk

        $this->delete('/admin/master/customers', ['ids' => [$free->id]])->assertRedirect('/admin/master/customers');
        $this->assertDatabaseMissing('customers', ['name' => 'Bebas']);

        $this->delete('/admin/master/units', ['ids' => [$kept->id]])->assertSessionHas('error');
        $this->assertDatabaseHas('units', ['name' => 'butir']);
    }

    public function test_hapus_massal_butuh_izin_kelola(): void
    {
        $viewer = User::factory()->withPermissions(['master.view'])->create();
        $this->actingAs($viewer)->delete('/admin/master/customers', ['ids' => [1]])->assertForbidden();
        $this->get('/admin/master/customers')->assertOk()->assertDontSee('data-select-all', false);
    }

    public function test_pengguna_cari_urut_dan_aksi_massal_dengan_pengaman(): void
    {
        $role = Role::create(['name' => 'Kasir', 'permissions' => ['sales.view']]);
        $kasir = User::factory()->create(['name' => 'Budi Kasir', 'role_id' => $role->id]);

        $this->get('/admin/pengaturan/users?q=Budi')->assertOk()->assertSee('Budi Kasir')->assertDontSee($this->owner->email);
        $this->get('/admin/pengaturan/users?sort=role&dir=desc')->assertOk();

        // Nonaktifkan kasir + diri sendiri: diri sendiri dilewati.
        $this->post('/admin/pengaturan/users/bulk-status', ['ids' => [$kasir->id, $this->owner->id], 'status' => '0'])
            ->assertSessionHas('error');
        $this->assertFalse($kasir->fresh()->is_active);
        $this->assertTrue($this->owner->fresh()->is_active);

        $this->post('/admin/pengaturan/users/bulk-status', ['ids' => [$kasir->id], 'status' => '1']);
        $this->assertTrue($kasir->fresh()->is_active);
    }

    public function test_peran_hapus_massal_melewati_owner_dan_yang_dipakai(): void
    {
        $dipakai = Role::create(['name' => 'Dipakai', 'permissions' => []]);
        User::factory()->create(['role_id' => $dipakai->id]);
        $bebas = Role::create(['name' => 'Bebas', 'permissions' => []]);
        $owner = Role::where('is_owner', true)->first();

        $this->delete('/admin/pengaturan/roles', ['ids' => [$owner->id, $dipakai->id, $bebas->id]])->assertSessionHas('error');

        $this->assertDatabaseHas('roles', ['name' => 'Owner']);
        $this->assertDatabaseHas('roles', ['name' => 'Dipakai']);
        $this->assertDatabaseMissing('roles', ['name' => 'Bebas']);
    }

    public function test_form_peran_owner_lewat_modal_ditolak_dengan_json(): void
    {
        $owner = Role::where('is_owner', true)->first();

        $this->getJson("/admin/pengaturan/roles/{$owner->id}/edit", ['X-Requested-With' => 'XMLHttpRequest'])->assertForbidden();
    }

    public function test_urut_produk_menurut_stok_memakai_agregat(): void
    {
        $this->get('/admin/master/products?sort=batches_sum_qty_remaining&dir=desc')->assertOk()->assertSee(Product::first()->name);
    }
}
