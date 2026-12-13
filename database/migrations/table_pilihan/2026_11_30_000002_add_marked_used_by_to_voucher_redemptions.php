<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voucher_redemptions', function (Blueprint $table): void {
            if (!Schema::hasColumn('voucher_redemptions', 'marked_used_by')) {
                $table->foreignId('marked_used_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('voucher_redemptions', function (Blueprint $table): void {
            if (Schema::hasColumn('voucher_redemptions', 'marked_used_by')) {
                $table->dropConstrainedForeignId('marked_used_by');
            }
        });
    }
};
