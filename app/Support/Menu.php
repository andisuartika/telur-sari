<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Route;

/** Satu sumber untuk menu sidebar dan halaman awal tiap pengguna. */
class Menu
{
    /**
     * @return list<array{label:string,icon:string,permission?:string,route?:string,children?:list<array{label:string,permission:string,route:string}>}>
     */
    public static function items(): array
    {
        return [
            ['label' => 'Dashboard', 'icon' => 'ri-dashboard-line', 'permission' => 'dashboard.view', 'route' => 'dashboard'],
            ['label' => 'Master', 'icon' => 'ri-database-2-line', 'children' => [
                ['label' => 'Produk', 'permission' => 'master.view', 'route' => 'master.products.index'],
                ['label' => 'Satuan', 'permission' => 'master.view', 'route' => 'master.units.index'],
                ['label' => 'Supplier', 'permission' => 'master.view', 'route' => 'master.suppliers.index'],
                ['label' => 'Pelanggan', 'permission' => 'master.view', 'route' => 'master.customers.index'],
            ]],
            ['label' => 'Pembelian', 'icon' => 'ri-shopping-basket-line', 'children' => [
                ['label' => 'Daftar pembelian', 'permission' => 'purchases.view', 'route' => 'purchases.index'],
                ['label' => 'Saldo awal', 'permission' => 'purchases.view', 'route' => 'opening.index'],
            ]],
            ['label' => 'Penjualan', 'icon' => 'ri-shopping-cart-line', 'permission' => 'sales.view', 'route' => 'sales.index'],
            ['label' => 'Pembayaran', 'icon' => 'ri-money-dollar-circle-line', 'permission' => 'payments.view', 'route' => 'payments.index'],
            ['label' => 'Tagihan', 'icon' => 'ri-alarm-warning-line', 'permission' => 'payments.view', 'route' => 'receivables.index'],
            ['label' => 'Stok & Krat', 'icon' => 'ri-archive-line', 'children' => [
                ['label' => 'Stok per batch', 'permission' => 'stock.view', 'route' => 'stock.index'],
                ['label' => 'Kartu stok', 'permission' => 'stock.view', 'route' => 'stock.card'],
                ['label' => 'Penyesuaian stok', 'permission' => 'stock.view', 'route' => 'stock.adjustments.index'],
                ['label' => 'Krat', 'permission' => 'stock.view', 'route' => 'trays.index'],
            ]],
            ['label' => 'Pengeluaran', 'icon' => 'ri-wallet-3-line', 'permission' => 'expenses.view', 'route' => 'expenses.index'],
            ['label' => 'Laporan', 'icon' => 'ri-bar-chart-box-line', 'permission' => 'reports.view', 'route' => 'reports.index'],
            ['label' => 'Pengaturan', 'icon' => 'ri-settings-3-line', 'children' => [
                ['label' => 'Pengguna', 'permission' => 'users.manage', 'route' => 'settings.users.index'],
                ['label' => 'Peran & Izin', 'permission' => 'roles.manage', 'route' => 'settings.roles.index'],
            ]],
        ];
    }

    /** Menu yang boleh dilihat pengguna ini. Grup tanpa anak yang diizinkan dibuang. */
    public static function visibleFor(User $user): array
    {
        $items = [];

        foreach (self::items() as $item) {
            if (isset($item['children'])) {
                $item['children'] = array_values(array_filter($item['children'], fn ($c) => $user->can($c['permission'])));

                if ($item['children'] === []) {
                    continue;
                }
            } elseif (! $user->can($item['permission'])) {
                continue;
            }

            $items[] = $item;
        }

        return $items;
    }

    /** Halaman pertama yang bisa dibuka pengguna (selain dashboard), untuk yang tidak boleh melihat dashboard. */
    public static function homeFor(User $user): ?string
    {
        foreach (self::visibleFor($user) as $item) {
            foreach ($item['children'] ?? [$item] as $leaf) {
                if ($leaf['route'] !== 'dashboard' && Route::has($leaf['route'])) {
                    return route($leaf['route']);
                }
            }
        }

        return null;
    }
}
