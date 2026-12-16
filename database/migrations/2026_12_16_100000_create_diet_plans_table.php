<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diet_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->char('input_hash', 64);
            $table->unsignedSmallInteger('duration_days');
            $table->json('weekdays');
            $table->json('menu_json')->nullable();
            $table->string('pdf_path')->nullable();
            $table->string('status');
            $table->timestamps();

            $table->unique(['household_id', 'input_hash']);
        });

        Schema::create('diet_plan_servings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diet_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('day_index');
            $table->string('day_label', 80);
            $table->string('meal');
            $table->string('food_name', 80);
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('grams');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diet_plan_servings');
        Schema::dropIfExists('diet_plans');
    }
};
