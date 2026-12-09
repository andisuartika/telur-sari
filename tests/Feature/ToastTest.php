<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pesan flash dikirim ke toast SweetAlert di pojok kanan, bukan kotak di halaman. */
class ToastTest extends TestCase
{
    use RefreshDatabase;

    public function test_pesan_flash_menjadi_data_toast(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->owner()->create());

        $res = $this->withSession(['success' => 'Nota TS-1 dicatat.', 'error' => 'Stok kurang.'])->get('/admin/penjualan')->assertOk()
            ->assertSee('id="flash-messages"', false)
            ->assertDontSee('rounded-md bg-green-50', false);

        preg_match('/<script type="application\/json" id="flash-messages">(.*?)<\/script>/s', $res->getContent(), $m);
        $this->assertSame([['success', 'Nota TS-1 dicatat.'], ['error', 'Stok kurang.']], json_decode($m[1], true));

        $this->flushSession();
        $this->get('/admin/penjualan')->assertDontSee('id="flash-messages"', false);
    }

    public function test_pesan_validasi_berbahasa_indonesia(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->owner()->create());

        $this->postJson('/admin/pengeluaran', ['spent_at' => now()->toDateString()], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(422)
            ->assertJsonPath('errors.amount.0', 'Jumlah wajib diisi.')
            ->assertJsonPath('errors.category.0', 'Kategori wajib diisi.');
    }
}
