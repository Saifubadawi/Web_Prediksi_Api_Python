<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs_impor')->cascadeOnDelete();
            $table->string('algorithm', 50);
            $table->decimal('probability', 8, 6);
            $table->boolean('predicted_class');
            $table->decimal('threshold', 8, 6);
            $table->string('model_version', 50);
            $table->timestamps();

            $table->index(['algorithm', 'predicted_class']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('predictions');
    }
};
