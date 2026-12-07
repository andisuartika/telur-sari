<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dari "jenis telur" menjadi produk umum. Tiap produk punya satuan dasar (stok),
 * satuan kemasan, dan isi per kemasan. Data telur yang sudah ada tetap: butir, kerat, 30.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('egg_types', 'products');

        Schema::table('products', function (Blueprint $table) {
            $table->string('unit', 20)->default('pcs')->after('name');
            $table->string('pack_unit', 20)->default('dus')->after('unit');
            $table->unsignedInteger('units_per_pack')->default(1)->after('pack_unit');
        });

        // Semua produk yang ada sebelum migration ini adalah telur.
        DB::table('products')->update(['unit' => 'butir', 'pack_unit' => 'kerat', 'units_per_pack' => 30]);

        Schema::table('batches', function (Blueprint $table) {
            $table->renameColumn('egg_type_id', 'product_id');
            $table->renameColumn('eggs_per_tray', 'units_per_pack');
            $table->renameColumn('price_per_tray', 'price_per_pack');
            $table->renameColumn('suggested_price_per_tray', 'suggested_price_per_pack');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->renameColumn('egg_type_id', 'product_id');
            $table->renameColumn('eggs_per_tray', 'units_per_pack');
            $table->renameColumn('total_eggs', 'total_units');
        });

        DB::table('sale_items')->where('unit', 'tray')->update(['unit' => 'pack']);
        DB::table('sale_items')->where('unit', 'egg')->update(['unit' => 'base']);
    }

    public function down(): void
    {
        DB::table('sale_items')->where('unit', 'pack')->update(['unit' => 'tray']);
        DB::table('sale_items')->where('unit', 'base')->update(['unit' => 'egg']);

        Schema::table('sale_items', function (Blueprint $table) {
            $table->renameColumn('product_id', 'egg_type_id');
            $table->renameColumn('units_per_pack', 'eggs_per_tray');
            $table->renameColumn('total_units', 'total_eggs');
        });

        Schema::table('batches', function (Blueprint $table) {
            $table->renameColumn('product_id', 'egg_type_id');
            $table->renameColumn('units_per_pack', 'eggs_per_tray');
            $table->renameColumn('price_per_pack', 'price_per_tray');
            $table->renameColumn('suggested_price_per_pack', 'suggested_price_per_tray');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['unit', 'pack_unit', 'units_per_pack']);
        });

        Schema::rename('products', 'egg_types');
    }
};
