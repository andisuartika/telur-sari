<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('number')->nullable()->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->date('sold_at')->index();
            $table->date('due_at')->nullable();
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->string('status')->default('unpaid')->index();
            $table->text('note')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->timestamps();
        });

        // Satu baris = satu batch. Ambil dari dua batch berarti dua baris.
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained()->restrictOnDelete();
            $table->foreignId('egg_type_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('unit'); // tray | egg
            $table->unsignedSmallInteger('eggs_per_tray');
            $table->unsignedInteger('total_eggs');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedBigInteger('cost'); // HPP dari batch
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->date('paid_at')->index();
            $table->unsignedBigInteger('amount');
            $table->string('method');
            $table->text('note')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sale_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount');
            $table->timestamps();
        });

        Schema::create('tray_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $table->date('moved_at');
            $table->string('tray_type'); // paper | plastic
            $table->unsignedInteger('qty_out')->default(0);
            $table->unsignedInteger('qty_in')->default(0);
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'tray_type']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('spent_at')->index();
            $table->string('category');
            $table->unsignedBigInteger('amount');
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['expenses', 'tray_movements', 'payment_allocations', 'payments', 'sale_items', 'sales'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
