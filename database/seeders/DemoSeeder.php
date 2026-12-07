<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Enums\SaleUnit;
use App\Models\Customer;
use App\Models\EggType;
use App\Models\Supplier;
use App\Services\PurchaseService;
use App\Services\SaleService;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk melihat tampilan. Tidak dijalankan otomatis:
 * php artisan db:seed --class=DemoSeeder (hanya di database lokal).
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DatabaseSeeder::class);

        $types = EggType::pluck('id', 'name');
        $supplier = fn (string $name) => Supplier::firstWhere('name', $name)->id;
        $customer = fn (string $name) => Customer::firstWhere('name', $name)->id;
        $day = fn (int $ago) => today()->subDays($ago)->toDateString();

        $purchases = app(PurchaseService::class);
        $sales = app(SaleService::class);

        $buy = fn (string $sup, int $ago, array $lines) => $purchases->record(
            ['supplier_id' => $supplier($sup), 'purchased_at' => $day($ago)],
            array_map(fn ($l) => ['egg_type_id' => $types[$l[0]], 'trays' => $l[1], 'price_per_tray' => $l[2]], $lines),
        )->batches;

        $old = $buy('Kandang Penglatan', 18, [['Telur Ayam Besar', 120, 43000], ['Telur Ayam Kecil', 40, 36000]]);
        $new = $buy('Kandang Bengkale', 6, [['Telur Ayam Besar', 90, 44500], ['Telur Ayam Tanggung', 50, 40000]]);

        $besar1 = $old->firstWhere('egg_type_id', $types['Telur Ayam Besar']);
        $kecil = $old->firstWhere('egg_type_id', $types['Telur Ayam Kecil']);
        $besar2 = $new->firstWhere('egg_type_id', $types['Telur Ayam Besar']);
        $tanggung = $new->firstWhere('egg_type_id', $types['Telur Ayam Tanggung']);

        $sell = function (string $cust, int $ago, $batch, int $qty, int $price, ?int $paid = null, ?int $dueAgo = null) use ($sales, $customer, $day) {
            $header = ['customer_id' => $customer($cust), 'sold_at' => $day($ago)];
            if ($dueAgo !== null) {
                $header['due_at'] = $day($dueAgo);
            }
            $sales->record(
                $header,
                [['batch_id' => $batch->id, 'quantity' => $qty, 'unit' => SaleUnit::Tray, 'unit_price' => $price]],
                $paid ? ['amount' => $paid, 'method' => PaymentMethod::Cash] : null,
            );
        };

        $sell('Customer Umum', 13, $besar1, 12, 48000, 12 * 48000);
        $sell('Hotel SGR', 12, $besar1, 20, 47000, 20 * 47000);
        $sell('Krisna 1', 11, $kecil, 8, 40000, 8 * 40000);
        $sell('MBG Pemaron', 10, $besar1, 25, 46500, 25 * 46500);
        $sell('Customer Umum', 9, $besar1, 10, 48000, 10 * 48000);
        $sell('Hotel Banyualit', 8, $besar1, 18, 47500, 10 * 47500, 1); // tempo, lewat jatuh tempo
        $sell('Konsinyasi', 7, $kecil, 10, 41000, null, 0);             // jatuh tempo hari ini
        $sell('Hotel SGR', 6, $besar2, 15, 49000, 15 * 49000);
        $sell('Krisna 2', 5, $tanggung, 14, 44000, 14 * 44000);
        $sell('Hotel The Lovina', 4, $besar2, 20, 49000, 10 * 49000, -3); // tempo, 3 hari lagi
        $sell('Customer Umum', 3, $besar2, 9, 50000, 9 * 50000);
        $sell('Pana Mena', 2, $tanggung, 16, 44500, null, -5);
        $sell('MBG Pemaron', 1, $besar2, 12, 49500, 12 * 49500);
        $sell('Hotel SGR', 0, $besar2, 10, 49000, 10 * 49000);
    }
}
