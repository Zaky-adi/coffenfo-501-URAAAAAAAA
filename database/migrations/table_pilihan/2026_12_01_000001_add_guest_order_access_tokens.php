<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('orders', 'user_id')) Schema::table('orders', function (Blueprint $table): void { $table->foreignId('user_id')->nullable()->change(); });
        if (!Schema::hasColumn('orders', 'guest_access_token_hash')) Schema::table('orders', function (Blueprint $table): void { $table->char('guest_access_token_hash', 64)->nullable()->unique(); });
        if (Schema::hasTable('idempotency_keys')) {
            if (!Schema::hasColumn('idempotency_keys', 'guest_key')) Schema::table('idempotency_keys', function (Blueprint $table): void { $table->string('guest_key', 80)->nullable(); });
            try { Schema::table('idempotency_keys', function (Blueprint $table): void { $table->unique(['guest_key', 'endpoint', 'idem_key'], 'uq_idem_guest'); }); } catch (\Throwable $e) {}
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'guest_access_token_hash')) Schema::table('orders', function (Blueprint $table): void { $table->dropUnique(['guest_access_token_hash']); $table->dropColumn('guest_access_token_hash'); });
        if (Schema::hasColumn('orders', 'user_id')) Schema::table('orders', function (Blueprint $table): void { $table->foreignId('user_id')->nullable(false)->change(); });
        if (Schema::hasTable('idempotency_keys') && Schema::hasColumn('idempotency_keys', 'guest_key')) Schema::table('idempotency_keys', function (Blueprint $table): void { $table->dropUnique('uq_idem_guest'); $table->dropColumn('guest_key'); });
    }
};
