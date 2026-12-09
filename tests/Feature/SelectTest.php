<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Semua select berupa dropdown berpencarian; yang punya alamat pembuatan juga bisa menambah opsi baru. */
class SelectTest extends TestCase
{
    use RefreshDatabase;

    private array $ajax = ['X-Requested-With' => 'XMLHttpRequest'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::factory()->owner()->create());
    }

    public function test_select_dengan_sedikit_opsi_tetap_dropdown_berpencarian_dan_bisa_tambah(): void
    {
        // Satuan bawaan hanya butir dan kerat (2 opsi).
        $this->assertSame(2, Unit::count());

        $this->get('/admin/master/products/create', $this->ajax)->assertOk()
            ->assertSee('data-combobox', false)
            ->assertSee('data-create="'.route('master.units.quick').'"', false);
    }

    public function test_jenis_pelanggan_lebih_dari_tiga_memakai_dropdown_dan_opsi_lokal(): void
    {
        $this->get('/admin/master/customers/create', $this->ajax)->assertOk()->assertSee('data-combobox', false)->assertSee('data-create="local"', false);
    }

    public function test_peran_di_form_pengguna_dropdown_berpencarian_dengan_tambah(): void
    {
        // Baru satu peran (Owner) pun tetap dropdown berpencarian.
        $this->get('/admin/pengaturan/users/create', $this->ajax)->assertOk()
            ->assertSee('data-combobox', false)->assertSee('data-create="'.route('settings.roles.quick').'"', false);
    }

    public function test_dropdown_peran_tanpa_izin_kelola_peran_tidak_menawarkan_tambah(): void
    {
        $this->actingAs(User::factory()->withPermissions(['users.manage'])->create())
            ->get('/admin/pengaturan/users/create', $this->ajax)->assertOk()
            ->assertSee('data-combobox', false)->assertDontSee('data-create=', false);
    }

    public function test_baris_per_halaman_juga_dropdown_berpencarian_tanpa_tambah(): void
    {
        $this->get('/admin/master/customers')->assertOk()
            ->assertSee('name="per_page" data-autosubmit-change data-combobox data-cb-align="end"', false);
    }

    public function test_tambah_satuan_cepat_mengembalikan_opsi_baru(): void
    {
        $this->postJson('/admin/master/units/quick', ['name' => ' sak '])
            ->assertOk()->assertExactJson(['value' => 'sak', 'label' => 'sak']);
        $this->assertDatabaseHas('units', ['name' => 'sak', 'is_active' => true]);
    }

    public function test_tambah_satuan_cepat_menolak_nama_kembar_tanpa_peduli_huruf_besar(): void
    {
        $this->postJson('/admin/master/units/quick', ['name' => 'BUTIR'])->assertStatus(422)->assertJsonValidationErrors('name');
        $this->postJson('/admin/master/units/quick', ['name' => ''])->assertStatus(422);
        $this->assertSame(2, Unit::count());
    }

    public function test_tambah_peran_cepat_membuat_peran_tanpa_izin(): void
    {
        $res = $this->postJson('/admin/pengaturan/roles/quick', ['name' => 'Kurir'])->assertOk();

        $role = Role::firstWhere('name', 'Kurir');
        $res->assertExactJson(['value' => $role->id, 'label' => 'Kurir']);
        $this->assertSame([], $role->permissions);
        $this->postJson('/admin/pengaturan/roles/quick', ['name' => 'Kurir'])->assertStatus(422);
    }

    public function test_tambah_cepat_butuh_izin_kelola(): void
    {
        $viewer = User::factory()->withPermissions(['master.view'])->create();

        $this->actingAs($viewer)->postJson('/admin/master/units/quick', ['name' => 'sak'])->assertForbidden();
        $this->actingAs($viewer)->postJson('/admin/pengaturan/roles/quick', ['name' => 'Kurir'])->assertForbidden();
    }

    public function test_produk_bisa_disimpan_dengan_satuan_yang_baru_ditambah_cepat(): void
    {
        $this->postJson('/admin/master/units/quick', ['name' => 'sak']);
        $this->postJson('/admin/master/units/quick', ['name' => 'kg']);

        $this->post('/admin/master/products', ['name' => 'Tepung', 'unit' => 'kg', 'pack_unit' => 'sak', 'units_per_pack' => 25, 'is_active' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['name' => 'Tepung', 'pack_unit' => 'sak']);
    }
}
