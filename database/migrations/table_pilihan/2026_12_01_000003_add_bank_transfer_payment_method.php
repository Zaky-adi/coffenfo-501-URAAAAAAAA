<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') return;
        DB::statement("ALTER TABLE cafe_payment_methods MODIFY method ENUM('qris','cash','debit_card','bank_transfer') NOT NULL");
        DB::statement("ALTER TABLE orders MODIFY payment_method ENUM('qris','cash','debit_card','bank_transfer') NOT NULL DEFAULT 'qris'");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') return;
        if (DB::table('cafe_payment_methods')->where('method', 'bank_transfer')->exists() || DB::table('orders')->where('payment_method', 'bank_transfer')->exists()) throw new RuntimeException('Cannot remove bank_transfer while records use it.');
        DB::statement("ALTER TABLE cafe_payment_methods MODIFY method ENUM('qris','cash','debit_card') NOT NULL");
        DB::statement("ALTER TABLE orders MODIFY payment_method ENUM('qris','cash','debit_card') NOT NULL DEFAULT 'qris'");
    }
};
