<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('model_evaluations', function (Blueprint $table) {
            $table->id();
            $table->string('algorithm', 50);
            $table->decimal('accuracy', 8, 6);
            $table->decimal('precision', 8, 6);
            $table->decimal('recall', 8, 6);
            $table->decimal('f1_score', 8, 6);
            $table->decimal('roc_auc', 8, 6);
            $table->unsignedInteger('training_size');
            $table->unsignedInteger('testing_size');
            $table->string('model_version', 50);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_evaluations');
    }
};
