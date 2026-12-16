<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE shap_results MODIFY feature_name TEXT NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE shap_results MODIFY feature_name VARCHAR(100) NOT NULL');
    }
};
