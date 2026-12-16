<?php

namespace Tests\Feature;

use App\Models\JobImpor;
use App\Models\ModelEvaluation;
use App\Services\ShapFormatter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShapVisualizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_hasil_prediksi_menampilkan_grafik_dan_detail_shap_lokal(): void
    {
        $job = JobImpor::factory()->create([
            'id_job' => 'SYS-SHAP-001',
            'id_job_asli' => 'JOB-SHAP-001',
            'kode_job_sistem' => 'SYS-SHAP-001',
        ]);

        $prediksi = $job->predictions()->create([
            'algorithm' => 'xgboost',
            'probability' => 0.72,
            'predicted_class' => true,
            'threshold' => 0.429,
            'model_version' => 'v1',
        ]);

        $prediksi->shapResults()->createMany([
            ['feature_name' => 'numerik__jeda_sandar_pib', 'shap_value' => 0.35],
            ['feature_name' => 'kategori__pelayaran_MTT REYA', 'shap_value' => 0.12],
            ['feature_name' => 'kategori__pelayaran_LAINNYA', 'shap_value' => 0.0],
            ['feature_name' => 'numerik__jumlah_kontainer', 'shap_value' => -0.08],
        ]);

        $response = $this->get(route('hasil-prediksi.index', ['prediction' => $prediksi->id]));

        $response->assertOk()
            ->assertSee('chartShapLokal')
            ->assertSee('Jeda Sandar ke PIB')
            ->assertSee('Pelayaran: MTT REYA')
            ->assertSee('+0.350000')
            ->assertSee('-0.080000')
            ->assertDontSee('Pelayaran: LAINNYA');
    }

    public function test_halaman_hasil_prediksi_tanpa_parameter_memilih_prediksi_terbaru(): void
    {
        $job = JobImpor::factory()->create([
            'id_job' => 'SYS-LATEST-001',
            'id_job_asli' => 'JOB-LATEST-001',
            'kode_job_sistem' => 'SYS-LATEST-001',
        ]);

        $prediksi = $job->predictions()->create([
            'algorithm' => 'random_forest',
            'probability' => 0.31,
            'predicted_class' => false,
            'threshold' => 0.49,
            'model_version' => 'v1',
        ]);

        $prediksi->shapResults()->create([
            'feature_name' => 'numerik__hari_pib',
            'shap_value' => -0.045,
        ]);

        $this->get(route('hasil-prediksi.index'))
            ->assertOk()
            ->assertSee('JOB-LATEST-001')
            ->assertSee('chartShapLokal')
            ->assertSee('Hari PIB');
    }

    public function test_halaman_evaluasi_model_menampilkan_visualisasi_shap_global(): void
    {
        ModelEvaluation::create([
            'algorithm' => 'random_forest',
            'accuracy' => 0.5693,
            'precision' => 0.2326,
            'recall' => 0.4878,
            'f1_score' => 0.3150,
            'roc_auc' => 0.5537,
            'training_size' => 806,
            'testing_size' => 202,
            'model_version' => 'v1',
        ]);

        $this->get(route('evaluasi-model.index'))
            ->assertOk()
            ->assertSee('chartShapGlobal_random_forest')
            ->assertSee('chartShapGlobal_xgboost')
            ->assertSee('Jeda Sandar ke PIB')
            ->assertSee('Pelayaran: MTT REYA');
    }

    public function test_shap_formatter_mengembalikan_kosong_jika_file_global_tidak_ada(): void
    {
        $formatter = new ShapFormatter;

        $this->assertSame([], $formatter->muatGlobal(sys_get_temp_dir().'/tidak-ada-shap.json'));
    }
}
