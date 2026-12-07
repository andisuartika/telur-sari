<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Semua uang dalam rupiah bulat, semua stok dalam butir.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->date('purchased_at')->index();
            $table->string('invoice_no')->nullable();
            $table->unsignedBigInteger('total')->default(0);
            $table->text('note')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            // Kosong = batch saldo awal (stok yang sudah ada saat sistem mulai dipakai).
            $table->foreignId('purchase_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('egg_type_id')->constrained()->restrictOnDelete();
            $table->date('received_at')->index();
            $table->unsignedSmallInteger('eggs_per_tray');
            $table->unsignedInteger('qty_in');
            $table->unsignedInteger('qty_remaining');
            $table->unsignedBigInteger('price_per_tray');
            $table->unsignedBigInteger('total_cost');
            $table->unsignedBigInteger('cost_remaining');
            $table->unsignedBigInteger('suggested_price_per_tray')->nullable();
            $table->timestamps();

            $table->index(['egg_type_id', 'qty_remaining']);
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained()->restrictOnDelete();
            $table->date('adjusted_at')->index();
            $table->integer('qty'); // negatif = stok berkurang
            $table->bigInteger('cost'); // nilai modal, tandanya sama dengan qty
            $table->string('reason');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('batches');
        Schema::dropIfExists('purchases');
    }
};
