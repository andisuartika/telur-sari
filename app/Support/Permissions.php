<?php

namespace App\Support;

/**
 * Daftar izin yang dikenal sistem. Peran dibuat dan diatur dari layar, tetapi izinnya
 * didefinisikan di sini karena tiap izin harus dijaga di kode (rute atau tampilan).
 * Menambah modul baru = tambah barisnya di sini, lalu centang di peran yang berhak.
 */
class Permissions
{
    /** @return array<string,array{label:string,actions:array<string,string>}> */
    public static function modules(): array
    {
        return [
            'dashboard' => ['label' => 'Dashboard', 'actions' => ['view' => 'Lihat dashboard']],
            'master' => ['label' => 'Data master (produk, satuan, supplier, pelanggan)', 'actions' => ['view' => 'Lihat', 'manage' => 'Tambah, ubah, hapus']],
            'purchases' => ['label' => 'Pembelian', 'actions' => ['view' => 'Lihat', 'create' => 'Catat pembelian dan saldo awal', 'edit' => 'Ubah pembelian', 'pay' => 'Catat pembayaran hutang ke supplier', 'void' => 'Batalkan']],
            'sales' => ['label' => 'Penjualan', 'actions' => ['view' => 'Lihat', 'create' => 'Buat nota', 'edit' => 'Ubah nota', 'void' => 'Batalkan nota']],
            'payments' => ['label' => 'Pembayaran', 'actions' => ['view' => 'Lihat', 'create' => 'Terima pembayaran', 'remind' => 'Kirim pengingat tagihan', 'void' => 'Batalkan pembayaran']],
            'stock' => ['label' => 'Stok dan krat', 'actions' => ['view' => 'Lihat stok, penyesuaian, dan krat', 'adjust' => 'Penyesuaian stok (rusak, selisih hitung)', 'trays' => 'Catat krat keluar/kembali di luar nota']],
            'expenses' => ['label' => 'Pengeluaran', 'actions' => ['view' => 'Lihat', 'manage' => 'Catat dan ubah']],
            'reports' => ['label' => 'Laporan', 'actions' => ['view' => 'Lihat laporan dan laba']],
            'users' => ['label' => 'Pengguna', 'actions' => ['manage' => 'Kelola pengguna']],
            'roles' => ['label' => 'Peran dan izin', 'actions' => ['manage' => 'Kelola peran dan izin']],
        ];
    }

    /** @return list<string> mis. ["sales.view", "sales.create", ...] */
    public static function all(): array
    {
        $keys = [];

        foreach (self::modules() as $module => $def) {
            foreach (array_keys($def['actions']) as $action) {
                $keys[] = "{$module}.{$action}";
            }
        }

        return $keys;
    }

    /**
     * Buang izin yang tidak dikenal. Izin aksi (buat, batalkan, ...) otomatis menyertakan
     * "lihat" di modul yang sama, karena aksi tanpa bisa melihat datanya tidak berguna.
     *
     * @param  array<int,string>  $keys
     * @return list<string>
     */
    public static function normalize(array $keys): array
    {
        $keys = array_values(array_intersect($keys, self::all()));

        foreach ($keys as $key) {
            [$module] = explode('.', $key);

            if (isset(self::modules()[$module]['actions']['view'])) {
                $keys[] = "{$module}.view";
            }
        }

        return array_values(array_unique($keys));
    }
}
