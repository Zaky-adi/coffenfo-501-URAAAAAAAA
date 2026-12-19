<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cafe_custom_coffee_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cafe_id')->constrained()->cascadeOnDelete();
            $table->string('type', 24);
            $table->string('name', 80);
            $table->string('slug', 80);
            $table->timestamps();
            $table->unique(['cafe_id', 'type', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cafe_custom_coffee_profiles');
    }
};
