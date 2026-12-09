<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function staff(array $permissions): User
    {
        return User::factory()->withPermissions($permissions)->create();
    }

    public function test_izin_aksi_otomatis_menyertakan_lihat(): void
    {
        $this->assertEqualsCanonicalizing(['sales.create', 'sales.view'], Permissions::normalize(['sales.create']));
        $this->assertSame([], Permissions::normalize(['izin.palsu']));
        $this->assertSame(['roles.manage'], Permissions::normalize(['roles.manage'])); // tanpa "view" di modulnya
    }

    public function test_pemilik_boleh_semuanya_termasuk_izin_baru(): void
    {
        $owner = User::factory()->owner()->create();

        foreach (Permissions::all() as $permission) {
            $this->assertTrue($owner->can($permission), $permission);
        }
        $this->assertTrue($owner->can('izin.yang.belum.ada'));
    }

    public function test_staf_hanya_boleh_yang_diizinkan(): void
    {
        $this->actingAs($this->staff(['master.view']));

        $this->get('/admin/master/suppliers')->assertOk();
        $this->get('/admin/master/suppliers/create')->assertForbidden();
        $this->post('/admin/master/suppliers', ['name' => 'Baru'])->assertForbidden();
        $this->get('/admin/pengaturan/users')->assertForbidden();
        $this->get('/admin/pengaturan/roles')->assertForbidden();
    }

    public function test_izin_kelola_master_membuka_form_tulis(): void
    {
        $this->actingAs($this->staff(['master.manage']));

        $this->post('/admin/master/suppliers', ['name' => 'Supplier Baru'])->assertRedirect('/admin/master/suppliers');
    }

    public function test_menu_sidebar_disaring_menurut_izin(): void
    {
        $this->actingAs($this->staff(['dashboard.view']))->get('/admin')
            ->assertOk()->assertDontSee('Pengaturan')->assertDontSee('Supplier');

        $this->actingAs(User::factory()->owner()->create())->get('/admin')
            ->assertSee('Pengaturan')->assertSee('Peran &amp; Izin', false);
    }

    public function test_tanpa_izin_dashboard_dialihkan_ke_menu_pertama_yang_boleh(): void
    {
        $this->actingAs($this->staff(['master.view']))->get('/admin')->assertRedirect('/admin/master/products');
    }

    public function test_tanpa_akses_apa_pun_ditolak_dengan_pesan_jelas(): void
    {
        $this->actingAs($this->staff([]))->get('/admin')->assertForbidden()->assertSee('belum diberi akses');
    }

    public function test_akun_nonaktif_tidak_bisa_masuk_dan_sesi_lamanya_ditolak(): void
    {
        $user = User::factory()->owner()->create(['password' => 'rahasia123', 'is_active' => false]);

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get('/admin/master/products')->assertForbidden();
    }

    public function test_buat_peran_dengan_izin(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $this->post('/admin/pengaturan/roles', ['name' => 'Kasir', 'permissions' => ['sales.create', 'payments.create']])
            ->assertRedirect('/admin/pengaturan/roles');

        $kasir = Role::firstWhere('name', 'Kasir');
        $this->assertEqualsCanonicalizing(['sales.create', 'sales.view', 'payments.create', 'payments.view'], $kasir->permissions);
        $this->assertFalse($kasir->is_owner);
    }

    public function test_izin_tidak_dikenal_ditolak(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->post('/admin/pengaturan/roles', ['name' => 'Aneh', 'permissions' => ['hack.everything']])
            ->assertSessionHasErrors('permissions.0');
    }

    public function test_peran_pemilik_terkunci(): void
    {
        $owner = Role::firstWhere('is_owner', true);
        $this->actingAs(User::factory()->owner()->create());

        $this->get("/admin/pengaturan/roles/{$owner->id}/edit")->assertRedirect('/admin/pengaturan/roles');
        $this->put("/admin/pengaturan/roles/{$owner->id}", ['name' => 'Dicuri', 'permissions' => []])->assertSessionHas('error');
        $this->delete("/admin/pengaturan/roles/{$owner->id}")->assertSessionHas('error');
        $this->assertSame('Owner', $owner->fresh()->name);
    }

    public function test_peran_yang_masih_dipakai_tidak_bisa_dihapus(): void
    {
        $staff = $this->staff(['master.view']);
        $this->actingAs(User::factory()->owner()->create());

        $this->delete("/admin/pengaturan/roles/{$staff->role_id}")->assertSessionHas('error');
        $this->assertModelExists($staff->role);

        $kosong = Role::create(['name' => 'Kosong', 'permissions' => []]);
        $this->delete("/admin/pengaturan/roles/{$kosong->id}")->assertRedirect('/admin/pengaturan/roles');
        $this->assertModelMissing($kosong);
    }

    public function test_perubahan_izin_langsung_berlaku(): void
    {
        $staff = $this->staff(['master.view']);
        $this->actingAs($staff)->get('/admin/master/suppliers')->assertOk();

        $staff->role->update(['permissions' => []]);

        $this->actingAs($staff->fresh())->get('/admin/master/suppliers')->assertForbidden();
    }

    public function test_tambah_pengguna_dengan_peran(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $role = Role::create(['name' => 'Kasir', 'permissions' => ['sales.view']]);

        $this->post('/admin/pengaturan/users', [
            'name' => 'Budi', 'email' => 'budi@telur.test', 'role_id' => $role->id,
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'is_active' => '1',
        ])->assertRedirect('/admin/pengaturan/users');

        $budi = User::firstWhere('email', 'budi@telur.test');
        $this->assertTrue($budi->is_active);
        $this->assertTrue($budi->can('sales.view'));
        $this->assertFalse($budi->can('sales.create'));

        $this->post('/login', ['email' => 'budi@telur.test', 'password' => 'rahasia123'])->assertRedirect();
    }

    public function test_kata_sandi_pengguna_baru_wajib_dan_minimal_delapan_karakter(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $role = Role::firstWhere('is_owner', true);

        $this->post('/admin/pengaturan/users', ['name' => 'X', 'email' => 'x@telur.test', 'role_id' => $role->id, 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors('password');
    }

    public function test_ubah_pengguna_tanpa_ganti_kata_sandi(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $staff = $this->staff(['master.view']);
        $hash = $staff->password;

        $this->put("/admin/pengaturan/users/{$staff->id}", ['name' => 'Nama Baru', 'email' => $staff->email, 'role_id' => $staff->role_id, 'is_active' => '1'])
            ->assertRedirect('/admin/pengaturan/users');

        $this->assertSame('Nama Baru', $staff->fresh()->name);
        $this->assertSame($hash, $staff->fresh()->password);
    }

    public function test_tidak_bisa_menonaktifkan_akun_sendiri(): void
    {
        $me = User::factory()->owner()->create();
        User::factory()->owner()->create(); // ada pemilik lain, tetap tidak boleh

        $this->actingAs($me)->put("/admin/pengaturan/users/{$me->id}", ['name' => $me->name, 'email' => $me->email, 'role_id' => $me->role_id])
            ->assertSessionHas('error');
        $this->assertTrue($me->fresh()->is_active);
    }

    public function test_harus_selalu_ada_satu_pemilik_aktif(): void
    {
        $me = User::factory()->owner()->create();
        $kasir = Role::create(['name' => 'Kasir', 'permissions' => ['sales.view']]);

        // Satu-satunya pemilik tidak boleh diturunkan perannya.
        $this->actingAs($me)->put("/admin/pengaturan/users/{$me->id}", ['name' => $me->name, 'email' => $me->email, 'role_id' => $kasir->id, 'is_active' => '1'])
            ->assertSessionHas('error');
        $this->assertTrue($me->fresh()->isOwner());

        // Dengan pemilik kedua, pemilik pertama boleh diturunkan (oleh pemilik kedua).
        $second = User::factory()->owner()->create();
        $this->actingAs($second)->put("/admin/pengaturan/users/{$me->id}", ['name' => $me->name, 'email' => $me->email, 'role_id' => $kasir->id, 'is_active' => '1'])
            ->assertRedirect('/admin/pengaturan/users');
        $this->assertFalse($me->fresh()->isOwner());
    }

    public function test_halaman_peran_dan_pengguna_tampil(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        Role::create(['name' => 'Kasir', 'permissions' => ['sales.view']]);

        $this->get('/admin/pengaturan/roles')->assertOk()->assertSee('Kasir')->assertSee('Akses penuh');
        $this->get('/admin/pengaturan/roles/create')->assertOk()->assertSee('Penjualan');
        $this->get('/admin/pengaturan/users')->assertOk()->assertSee('(Anda)');
        $this->get('/admin/pengaturan/users/create')->assertOk();
    }
}
