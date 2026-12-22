<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('progress_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('body_snapshot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('previous_body_snapshot_id')->nullable()->constrained('body_snapshots')->nullOnDelete();
            $table->text('summary')->nullable();
            $table->text('recommendation')->nullable();
            $table->decimal('weight_delta_kg', 6, 2)->nullable();
            $table->decimal('body_fat_delta', 4, 1)->nullable();
            $table->decimal('muscle_delta', 4, 1)->nullable();
            $table->decimal('water_delta', 4, 1)->nullable();
            $table->string('status');
            $table->timestamps();

            $table->unique('body_snapshot_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_analyses');
    }
};
