<?php

namespace Tests\Feature;

use App\Actions\SimpanPrediksi;
use App\PredictionClient;
use App\Services\ApiPredictionClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class ApiPredictionClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_prediksi_api_memetakan_respons_dan_nilai_shap(): void
    {
        $this->fakeRespons();

        $hasil = app(ApiPredictionClient::class)->predict($this->data(), 'random_forest');

        $this->assertSame(0.82, $hasil['probability']);
        $this->assertTrue($hasil['predicted_class']);
        $this->assertSame('v1', $hasil['model_version']);
        $this->assertCount(1, $hasil['shap']);
        $this->assertSame('jeda_sandar_pib', $hasil['shap'][0]['feature_name']);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/predict')
            && $request['algorithm'] === 'random_forest');
    }

    public function test_api_gagal_diteruskan_sebagai_exception(): void
    {
        Http::fake([
            '*/predict' => Http::response(['detail' => 'model belum tersedia'], 503),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('503');

        app(ApiPredictionClient::class)->predict($this->data(), 'random_forest');
    }

    public function test_mode_api_memilih_klien_api(): void
    {
        config()->set('emkl.ml_mode', 'api');

        $this->assertInstanceOf(ApiPredictionClient::class, app(PredictionClient::class));
    }

    public function test_simpan_prediksi_menyimpan_shap_dan_data_aktual(): void
    {
        $this->fakeRespons();
        config()->set('emkl.ml_mode', 'api');

        $prediksi = app(SimpanPrediksi::class)->handle([
            ...$this->data(),
            'jeda_sandar_pib' => 4,
            'hari_pib' => 5,
            'bulan_pib' => 1,
            'algorithm' => 'random_forest',
            'status_data' => 'actual',
        ]);

        $this->assertDatabaseCount('shap_results', 1);
        $this->assertDatabaseHas('jobs_impor', ['status_data' => 'actual', 'sumber_data' => 'actual', 'status_validasi' => 'valid']);
        $this->assertDatabaseHas('predictions', ['model_version' => 'v1', 'predicted_class' => true]);
        $this->assertSame(1, $prediksi->shapResults()->count());
    }

    private function fakeRespons(): void
    {
        Http::fake([
            '*/predict' => Http::response([
                'id_job' => 'IMP-API-001',
                'algorithm' => 'random_forest',
                'probability' => 0.82,
                'predicted_class' => true,
                'threshold' => 0.5,
                'model_version' => 'v1',
            ]),
            '*/shap/local' => Http::response([
                'id_job' => 'IMP-API-001',
                'algorithm' => 'random_forest',
                'model_version' => 'v1',
                'items' => [
                    ['feature_name' => 'jeda_sandar_pib', 'shap_value' => -0.123456],
                ],
            ]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(): array
    {
        return [
            'id_job' => 'IMP-API-001',
            'tgl_sandar' => '2026-01-01',
            'tgl_pib' => '2026-01-05',
            'jenis_barang' => 'Elektronik',
            'kode_importir' => 'IMP001',
            'pelayaran' => 'Pelayaran A',
            'pelabuhan' => 'Tanjung Priok',
            'jumlah_kontainer' => 2,
            'jenis_kontainer' => '20ft',
        ];
    }
}
