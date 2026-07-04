<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('schedule_exercise', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('order')->default(0);
            $table->unsignedTinyInteger('sets')->default(0);
            $table->unsignedTinyInteger('reps')->nullable();
            $table->boolean('is_custom_reps')->default(false);
            $table->json('custom_reps')->nullable();
            $table->unsignedSmallInteger('rest_seconds')->default(0);
            $table->boolean('has_final_set')->default(false);
            $table->unsignedTinyInteger('final_set_drop_percent')->default(30);
            $table->unsignedTinyInteger('superset_group')->nullable();
            $table->timestamps();

            $table->unique(['schedule_id', 'exercise_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_exercise');
    }
};
