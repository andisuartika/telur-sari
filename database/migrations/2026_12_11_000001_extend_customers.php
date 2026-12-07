<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('address');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('contact_name', 100)->nullable()->after('longitude');
            $table->string('whatsapp', 30)->nullable()->after('contact_name');
            $table->string('customer_type', 30)->nullable()->after('whatsapp');
            $table->unsignedSmallInteger('payment_term_days')->nullable()->after('customer_type');
            $table->unsignedBigInteger('credit_limit')->nullable()->after('payment_term_days');
            $table->boolean('is_active')->default(true)->after('credit_limit');
            $table->text('notes')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'contact_name', 'whatsapp', 'customer_type', 'payment_term_days', 'credit_limit', 'is_active', 'notes']);
        });
    }
};
