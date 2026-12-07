<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->string('payment_method', 20)->default('cash')->after('total'); // cash | transfer | credit
            $table->date('due_at')->nullable()->after('payment_method');
            $table->unsignedBigInteger('paid_amount')->default(0)->after('due_at');
        });

        // Pembelian lama selalu dianggap lunas tunai.
        DB::table('purchases')->update(['paid_amount' => DB::raw('total')]);

        Schema::create('purchase_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->restrictOnDelete();
            $table->date('paid_at')->index();
            $table->unsignedBigInteger('amount');
            $table->string('method', 20); // cash | transfer
            $table->string('note')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_payments');

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn(['payment_method', 'due_at', 'paid_amount']);
        });
    }
};
