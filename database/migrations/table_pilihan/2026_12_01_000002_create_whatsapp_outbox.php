<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'whatsapp_consent_at')) Schema::table('users', function (Blueprint $table): void { $table->timestamp('whatsapp_consent_at')->nullable(); });
        if (!Schema::hasTable('whatsapp_outbox')) Schema::create('whatsapp_outbox', function (Blueprint $table): void {
            $table->id(); $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); $table->string('to_phone', 20); $table->string('template_name', 100); $table->string('idempotency_key', 80); $table->char('request_hash', 64); $table->json('template_params')->nullable(); $table->string('status', 20)->default('pending'); $table->string('provider_message_id', 120)->nullable()->unique(); $table->unsignedTinyInteger('attempts')->default(0); $table->string('last_error', 255)->nullable(); $table->timestamp('scheduled_at')->useCurrent(); $table->timestamp('sent_at')->nullable(); $table->timestamps(); $table->unique(['user_id', 'idempotency_key']); $table->index(['status', 'scheduled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_outbox');
        if (Schema::hasColumn('users', 'whatsapp_consent_at')) Schema::table('users', function (Blueprint $table): void { $table->dropColumn('whatsapp_consent_at'); });
    }
};
