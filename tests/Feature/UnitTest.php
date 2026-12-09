<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::factory()->owner()->create());
    }

    public function test_satuan_bawaan_hanya_butir_dan_kerat(): void
    {
        $this->assertSame(['butir', 'kerat'], Unit::orderBy('name')->pluck('name')->all());
    }

    public function test_daftar_satuan_tampil_dengan_jumlah_pemakai(): void
    {
        $this->get('/admin/master/units')->assertOk()->assertSee('kerat')->assertSee('3 produk');
    }

    public function test_tambah_satuan_dan_nama_tidak_boleh_kembar(): void
    {
        $this->post('/admin/master/units', ['name' => 'sak', 'is_active' => '1'])->assertRedirect('/admin/master/units');
        $this->assertDatabaseHas('units', ['name' => 'sak']);

        $this->post('/admin/master/units', ['name' => 'sak'])->assertSessionHasErrors('name');
    }

    public function test_form_produk_hanya_menerima_satuan_dari_master(): void
    {
        $this->post('/admin/master/products', ['name' => 'Gula', 'unit' => 'butir', 'pack_unit' => 'sak', 'units_per_pack' => 50])
            ->assertSessionHasErrors('pack_unit');

        Unit::create(['name' => 'kg']);
        Unit::create(['name' => 'sak']);
        $this->post('/admin/master/products', ['name' => 'Gula', 'unit' => 'kg', 'pack_unit' => 'sak', 'units_per_pack' => 50])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['name' => 'Gula', 'pack_unit' => 'sak']);
    }

    public function test_ganti_nama_satuan_ikut_memperbarui_produk(): void
    {
        $unit = Unit::where('name', 'kerat')->first();
        $this->put("/admin/master/units/{$unit->id}", ['name' => 'krat', 'is_active' => '1'])->assertRedirect('/admin/master/units');

        $this->assertSame('krat', Product::first()->pack_unit);
        $this->assertSame(0, Product::where('pack_unit', 'kerat')->count());
    }

    public function test_satuan_yang_dipakai_tidak_bisa_dihapus_tetapi_yang_bebas_bisa(): void
    {
        $used = Unit::where('name', 'butir')->first();
        $this->delete("/admin/master/units/{$used->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('units', ['name' => 'butir']);

        $free = Unit::create(['name' => 'ikat']);
        $this->delete("/admin/master/units/{$free->id}")->assertRedirect('/admin/master/units');
        $this->assertDatabaseMissing('units', ['name' => 'ikat']);
    }

    public function test_form_produk_menampilkan_pilihan_satuan(): void
    {
        $this->get('/admin/master/products/create')->assertOk()->assertSee('<select', false)->assertSee('kerat');
    }
}
