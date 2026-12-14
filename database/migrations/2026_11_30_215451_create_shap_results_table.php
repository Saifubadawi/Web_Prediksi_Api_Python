<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shap_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prediction_id')->constrained('predictions')->cascadeOnDelete();
            $table->string('feature_name', 100);
            $table->decimal('shap_value', 12, 8);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shap_results');
    }
};
