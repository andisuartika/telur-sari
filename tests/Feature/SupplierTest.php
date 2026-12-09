<?php

namespace Tests\Feature;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Supplier lengkap: kontak, lokasi di peta, tempo, rekening. */
class SupplierTest extends TestCase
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
            'name' => 'Kandang Sukasada',
            'contact_name' => 'Pak Wayan',
            'whatsapp' => '0812-3456-7890',
            'phone' => '0362 123456',
            'payment_term_days' => 7,
            'address' => 'Jl. Raya Sukasada',
            'latitude' => '-8.1123456',
            'longitude' => '115.0876543',
            'bank_name' => 'BCA',
            'bank_account_no' => '123-456-789',
            'bank_account_name' => 'Wayan Sukasada',
            'notes' => 'Panen tiap Senin dan Kamis',
            'is_active' => '1',
        ], $override);
    }

    public function test_supplier_tersimpan_lengkap_dengan_produk_yang_dipasok(): void
    {
        $this->post('/admin/master/suppliers', $this->payload())->assertRedirect('/admin/master/suppliers');

        $s = Supplier::firstWhere('name', 'Kandang Sukasada');
        $this->assertSame('Pak Wayan', $s->contact_name);
        $this->assertSame(-8.1123456, $s->latitude);
        $this->assertSame(115.0876543, $s->longitude);
        $this->assertSame(7, $s->payment_term_days);
        $this->assertTrue($s->is_active);
    }

    public function test_koordinat_harus_lengkap_dan_valid(): void
    {
        $this->post('/admin/master/suppliers', $this->payload(['longitude' => '']))->assertSessionHasErrors('longitude');
        $this->post('/admin/master/suppliers', $this->payload(['latitude' => '95']))->assertSessionHasErrors('latitude');
        $this->post('/admin/master/suppliers', $this->payload(['longitude' => '200']))->assertSessionHasErrors('longitude');
        $this->post('/admin/master/suppliers', $this->payload(['latitude' => 'abc']))->assertSessionHasErrors('latitude');

        // Tanpa lokasi sama sekali boleh.
        $this->post('/admin/master/suppliers', $this->payload(['latitude' => '', 'longitude' => '']))->assertSessionHasNoErrors();
        $this->assertNull(Supplier::firstWhere('name', 'Kandang Sukasada')->latitude);
    }

    public function test_validasi_kontak_tempo_dan_rekening(): void
    {
        $this->post('/admin/master/suppliers', $this->payload(['whatsapp' => 'abc']))->assertSessionHasErrors('whatsapp');
        $this->post('/admin/master/suppliers', $this->payload(['payment_term_days' => -1]))->assertSessionHasErrors('payment_term_days');
        $this->post('/admin/master/suppliers', $this->payload(['bank_account_no' => 'xx']))->assertSessionHasErrors('bank_account_no');
    }

    public function test_tautan_whatsapp_dan_peta_dibentuk_dari_data(): void
    {
        $s = new Supplier(['whatsapp' => '0812-3456-7890', 'latitude' => -8.1, 'longitude' => 115.2]);
        $this->assertSame('https://wa.me/6281234567890', $s->whatsappUrl());
        $this->assertSame('https://www.google.com/maps?q=-8.1,115.2', $s->mapUrl());

        $this->assertSame('https://wa.me/6281234567890', (new Supplier(['whatsapp' => '+62 812 3456 7890']))->whatsappUrl());
        $this->assertNull((new Supplier)->whatsappUrl());
        $this->assertNull((new Supplier)->mapUrl());
    }

    public function test_daftar_menampilkan_kontak_lokasi_dan_tempo(): void
    {
        $this->post('/admin/master/suppliers', $this->payload());

        $this->get('/admin/master/suppliers')->assertOk()
            ->assertSee('Pak Wayan')
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertSee('Lihat peta')
            ->assertSee('7 hari');
    }

    public function test_pencarian_juga_menjangkau_kontak_dan_alamat(): void
    {
        $this->post('/admin/master/suppliers', $this->payload());

        $this->get('/admin/master/suppliers?q=Wayan')->assertOk()->assertSee('Kandang Sukasada')->assertDontSee('Kandang Bengkale');
        $this->get('/admin/master/suppliers?q=Raya+Sukasada')->assertOk()->assertSee('Kandang Sukasada');
    }

    public function test_form_menyertakan_pemilih_peta(): void
    {
        $this->get('/admin/master/suppliers/create', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('data-map-picker', false)->assertSee('Rekening pembayaran')
            ->assertSee('data-map-lat readonly', false)->assertSee('data-map-lng readonly', false);

        $this->get('/admin/master/suppliers')->assertOk()->assertSee('leaflet.js', false);
        $this->get('/admin/master/units')->assertOk()->assertDontSee('leaflet.js', false);
    }
}
