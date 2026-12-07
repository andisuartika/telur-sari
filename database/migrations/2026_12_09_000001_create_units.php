<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Bawaan hanya butir dan kerat, ditambah satuan yang sudah dipakai produk lama. Satuan lain ditambah lewat master Satuan.
        $names = collect(['butir', 'kerat'])
            ->merge(DB::table('products')->pluck('unit'))
            ->merge(DB::table('products')->pluck('pack_unit'))
            ->map(fn ($n) => trim((string) $n))
            ->filter()
            ->unique(fn ($n) => mb_strtolower($n))
            ->values();

        $now = now();
        DB::table('units')->insert($names->map(fn ($n) => ['name' => $n, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now])->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
