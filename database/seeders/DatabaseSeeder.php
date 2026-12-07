<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\EggType;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Master data dari sheet "Pengaturan" Excel Telur Sari. Aman dijalankan berulang. */
    public function run(): void
    {
        foreach (['Telur Ayam Besar', 'Telur Ayam Tanggung', 'Telur Ayam Kecil'] as $name) {
            EggType::firstOrCreate(['name' => $name]);
        }

        foreach (['Kandang Penglatan', 'Kandang Bengkale', 'Pak Kadek'] as $name) {
            Supplier::firstOrCreate(['name' => $name]);
        }

        $customers = [
            'Customer Umum', 'Hotel SGR', 'Krisna 1', 'Krisna 2', 'Krisna 3', 'Krisna 4',
            'Konsinyasi', 'MBG Pemaron', 'Pana Mena', 'Hotel Banyualit', 'Hotel The Lovina',
        ];

        foreach ($customers as $name) {
            Customer::firstOrCreate(['name' => $name]);
        }
    }
}
