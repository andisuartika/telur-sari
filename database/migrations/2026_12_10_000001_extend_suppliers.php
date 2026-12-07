<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('address');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('contact_name', 100)->nullable()->after('longitude');
            $table->string('whatsapp', 30)->nullable()->after('contact_name');
            $table->unsignedSmallInteger('payment_term_days')->nullable()->after('whatsapp');
            $table->string('bank_name', 50)->nullable()->after('payment_term_days');
            $table->string('bank_account_no', 40)->nullable()->after('bank_name');
            $table->string('bank_account_name', 100)->nullable()->after('bank_account_no');
            $table->boolean('is_active')->default(true)->after('bank_account_name');
            $table->text('notes')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'contact_name', 'whatsapp', 'payment_term_days', 'bank_name', 'bank_account_no', 'bank_account_name', 'is_active', 'notes']);
        });
    }
};
