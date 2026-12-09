<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pelanggan lengkap: jenis, kontak, lokasi di peta, tempo, batas piutang. */
class CustomerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::factory()->owner()->create());
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Hotel Bintang Lovina',
            'customer_type' => 'Hotel / Restoran',
            'contact_name' => 'Bu Ayu (Purchasing)',
            'whatsapp' => '0813-1111-2222',
            'phone' => '0362 555123',
            'address' => 'Jl. Raya Lovina',
            'latitude' => '-8.1612345',
            'longitude' => '115.0287654',
            'payment_term_days' => 14,
            'credit_limit' => 5000000,
            'notes' => 'Kirim sebelum jam 7 pagi',
            'is_active' => '1',
        ], $override);
    }

    public function test_pelanggan_tersimpan_lengkap(): void
    {
        $this->post('/admin/master/customers', $this->payload())->assertRedirect('/admin/master/customers');

        $c = Customer::firstWhere('name', 'Hotel Bintang Lovina');
        $this->assertSame('Hotel / Restoran', $c->customer_type);
        $this->assertSame(-8.1612345, $c->latitude);
        $this->assertSame(14, $c->payment_term_days);
        $this->assertSame(5000000, $c->credit_limit);
        $this->assertTrue($c->is_active);
        $this->assertSame('https://wa.me/6281311112222', $c->whatsappUrl());
        $this->assertSame('https://www.google.com/maps?q=-8.1612345,115.0287654', $c->mapUrl());
    }

    public function test_pelanggan_lama_otomatis_aktif_dan_tanpa_batas(): void
    {
        $c = Customer::firstWhere('name', 'Hotel SGR');

        $this->assertTrue($c->is_active);
        $this->assertNull($c->credit_limit);
        $this->assertNull($c->payment_term_days);
    }

    public function test_validasi_jenis_batas_piutang_dan_koordinat(): void
    {
        $this->post('/admin/master/customers', $this->payload(['customer_type' => str_repeat('x', 31)]))->assertSessionHasErrors('customer_type');
        $this->post('/admin/master/customers', $this->payload(['credit_limit' => -5]))->assertSessionHasErrors('credit_limit');
        $this->post('/admin/master/customers', $this->payload(['credit_limit' => 'banyak']))->assertSessionHasErrors('credit_limit');
        $this->post('/admin/master/customers', $this->payload(['latitude' => '']))->assertSessionHasErrors('latitude');
        $this->post('/admin/master/customers', $this->payload(['whatsapp' => 'abc']))->assertSessionHasErrors('whatsapp');

        // Jenis, batas, tempo, dan lokasi boleh kosong.
        $this->post('/admin/master/customers', $this->payload(['customer_type' => '', 'credit_limit' => '', 'payment_term_days' => '', 'latitude' => '', 'longitude' => '']))
            ->assertSessionHasNoErrors();
    }

    public function test_daftar_menampilkan_jenis_kontak_dan_lokasi_serta_bisa_dicari(): void
    {
        $this->post('/admin/master/customers', $this->payload());

        $this->get('/admin/master/customers')->assertOk()
            ->assertSee('Hotel / Restoran')->assertSee('Bu Ayu')
            ->assertSee('https://wa.me/6281311112222', false)->assertSee('Lihat peta');

        $this->get('/admin/master/customers?q=Purchasing')->assertOk()->assertSee('Hotel Bintang Lovina')->assertDontSee('Hotel SGR');
        $this->get('/admin/master/customers?sort=customer_type&dir=desc')->assertOk();
    }

    public function test_form_pelanggan_memakai_peta_readonly_dan_pilihan_jenis(): void
    {
        $this->get('/admin/master/customers/create', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('data-map-lat readonly', false)->assertSee('Toko / Warung')->assertSee('Batas piutang');
        $this->get('/admin/master/customers')->assertOk()->assertSee('leaflet.js', false);
    }

    public function test_ubah_pelanggan_mempertahankan_pilihan_jenis(): void
    {
        $this->post('/admin/master/customers', $this->payload());
        $c = Customer::firstWhere('name', 'Hotel Bintang Lovina');

        $this->get("/admin/master/customers/{$c->id}/edit", ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('<option value="Hotel / Restoran" selected>', false);
    }

    public function test_jenis_baru_yang_diketik_ikut_menjadi_pilihan_berikutnya(): void
    {
        $this->post('/admin/master/customers', $this->payload(['customer_type' => 'Katering']))->assertSessionHasNoErrors();

        $this->get('/admin/master/customers/create', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('<option value="Katering"', false)->assertSee('data-create="local"', false);
    }
}
