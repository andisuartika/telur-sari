<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            // Peran pemilik selalu punya semua izin, termasuk izin yang baru ditambahkan nanti.
            $table->boolean('is_owner')->default(false);
            $table->json('permissions')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('password')->constrained()->restrictOnDelete();
            $table->boolean('is_active')->default(true)->after('role_id');
        });

        // Akun yang sudah ada sebelum RBAC adalah pemilik.
        $ownerId = DB::table('roles')->insertGetId([
            'name' => 'Owner',
            'description' => 'Pemilik usaha, akses penuh',
            'is_owner' => true,
            'permissions' => json_encode([]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('users')->update(['role_id' => $ownerId]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn('is_active');
        });

        Schema::dropIfExists('roles');
    }
};
