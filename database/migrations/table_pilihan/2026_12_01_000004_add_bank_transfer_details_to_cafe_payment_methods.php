<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cafe_payment_methods', function (Blueprint $table): void {
            if (!Schema::hasColumn('cafe_payment_methods', 'bank_name')) $table->string('bank_name', 80)->nullable();
            if (!Schema::hasColumn('cafe_payment_methods', 'bank_account_name')) $table->string('bank_account_name', 100)->nullable();
            if (!Schema::hasColumn('cafe_payment_methods', 'bank_account_number')) $table->string('bank_account_number', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cafe_payment_methods', function (Blueprint $table): void {
            foreach (['bank_name', 'bank_account_name', 'bank_account_number'] as $column) if (Schema::hasColumn('cafe_payment_methods', $column)) $table->dropColumn($column);
        });
    }
};
