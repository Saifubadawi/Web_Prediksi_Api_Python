<?php

namespace Tests\Feature;

use App\Models\JobImpor;
use App\Models\ModelEvaluation;
use App\Models\Prediction;
use App\Models\ShapResult;
use App\StatusData;
use App\SumberData;
use Database\Seeders\JobImporSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseStructureTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_tabel_utama_tersedia_setelah_migrasi(): void
    {
        foreach (['jobs_impor', 'predictions', 'shap_results', 'model_evaluations'] as $tabel) {
            $this->assertTrue(Schema::hasTable($tabel), 'Tabel '.$tabel.' tidak ditemukan.');
        }

        $this->assertTrue(Schema::hasColumn('jobs_impor', 'id_job_asli'));
        $this->assertTrue(Schema::hasColumn('jobs_impor', 'kode_job_sistem'));
        $this->assertTrue(Schema::hasColumn('jobs_impor', 'status_data'));
        $this->assertTrue(Schema::hasColumn('jobs_impor', 'status_validasi'));
        $this->assertTrue(Schema::hasColumn('jobs_impor', 'uploaded_by'));
        $this->assertTrue(Schema::hasColumn('jobs_impor', 'uploaded_at'));
    }

    public function test_seeder_membuat_lima_job_berlabel_demo_tanpa_prediksi(): void
    {
        $this->seed(JobImporSeeder::class);

        $this->assertSame(5, JobImpor::count());
        $this->assertSame(5, JobImpor::where('sumber_data', SumberData::Demo)->count());
        $this->assertSame(0, JobImpor::where('sumber_data', SumberData::Actual)->count());
        $this->assertSame(0, Prediction::count());
        $this->assertSame(0, ShapResult::count());
        $this->assertSame(0, ModelEvaluation::count());
    }

    public function test_prediksi_dan_shap_terhubung_ke_job(): void
    {
        $job = JobImpor::factory()->create(['status_data' => StatusData::Actual, 'sumber_data' => SumberData::Actual]);

        $prediksi = $job->predictions()->create([
            'algorithm' => 'xgboost',
            'probability' => 0.784000,
            'predicted_class' => true,
            'threshold' => 0.600000,
            'model_version' => 'test-v1',
        ]);

        $prediksi->shapResults()->create([
            'feature_name' => 'jeda_sandar_pib',
            'shap_value' => 0.12345678,
        ]);

        $this->assertTrue($prediksi->jobImpor->is($job));
        $this->assertSame(0.784, $prediksi->probability);
        $this->assertTrue($prediksi->predicted_class);
        $this->assertSame('jeda_sandar_pib', $prediksi->shapResults()->first()->feature_name);
        $this->assertSame(0.12345678, $prediksi->shapResults()->first()->shap_value);
    }
}
