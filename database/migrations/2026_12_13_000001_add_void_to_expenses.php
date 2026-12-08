<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pengeluaran tidak dihapus tetapi dibatalkan dengan alasan; cara bayar untuk rincian arus kas. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->string('method')->default('cash')->after('amount');
            $table->timestamp('voided_at')->nullable()->after('note');
            $table->string('void_reason')->nullable()->after('voided_at');
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn(['method', 'voided_at', 'void_reason']);
        });
    }
};
