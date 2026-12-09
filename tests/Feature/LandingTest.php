<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_depan_terbuka_untuk_tamu_dan_menampilkan_produk_aktif(): void
    {
        Product::create(['name' => 'Telur Ayam Besar', 'unit' => 'butir', 'pack_unit' => 'kerat', 'units_per_pack' => 30]);
        Product::create(['name' => 'Telur Bebek', 'unit' => 'butir', 'pack_unit' => 'kerat', 'units_per_pack' => 30, 'is_active' => false]);

        $this->get('/')->assertOk()
            ->assertSee('Telur Ayam Besar')
            ->assertDontSee('Telur Bebek')
            ->assertSee('1 kerat = 30 butir')
            ->assertSee(route('login'), false);
    }

    public function test_tombol_whatsapp_memakai_nomor_usaha(): void
    {
        config(['telur.business.phone' => '0812-3456-789']);

        $this->get('/')->assertOk()->assertSee('https://wa.me/628123456789?text=', false);
    }

    public function test_tanpa_nomor_tombol_pesan_mengarah_ke_kontak(): void
    {
        config(['telur.business.phone' => '']);

        $this->get('/')->assertOk()->assertDontSee('wa.me', false)->assertSee('href="#kontak"', false);
    }

    public function test_pengguna_masuk_melihat_tautan_dashboard(): void
    {
        $this->actingAs(User::factory()->owner()->create())->get('/')
            ->assertOk()->assertSee(route('dashboard'), false)->assertDontSee('Masuk staf');
    }
}
