<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafe_visit_qrs', function (Blueprint $table): void {
            $table->foreignId('cafe_id')->primary()->constrained()->cascadeOnDelete();
            $table->char('qr_token', 32)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cafe_visit_qrs');
    }
};
