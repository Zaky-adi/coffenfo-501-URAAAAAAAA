<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voucher_redemptions', function (Blueprint $table): void {
            if (!Schema::hasColumn('voucher_redemptions', 'expires_at')) {
                $table->dateTime('expires_at')->nullable()->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('voucher_redemptions', function (Blueprint $table): void {
            if (Schema::hasColumn('voucher_redemptions', 'expires_at')) {
                $table->dropColumn('expires_at');
            }
        });
    }
};
