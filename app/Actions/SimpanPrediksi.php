<?php

namespace App\Actions;

use App\Models\JobImpor;
use App\Models\Prediction;
use App\PredictionClient;
use App\SumberData;

class SimpanPrediksi
{
    public function __construct(private PredictionClient $predictionClient) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Prediction
    {
        $sumberData = $this->predictionClient->isDemo()
            ? SumberData::Demo
            : SumberData::Actual;

        $job = JobImpor::create([
            'id_job' => $data['id_job'],
            'tgl_sandar' => $data['tgl_sandar'],
            'tgl_pib' => $data['tgl_pib'],
            'jenis_barang' => $data['jenis_barang'],
            'kode_importir' => $data['kode_importir'],
            'pelayaran' => $data['pelayaran'],
            'pelabuhan' => $data['pelabuhan'],
            'jumlah_kontainer' => $data['jumlah_kontainer'],
            'jenis_kontainer' => $data['jenis_kontainer'],
            'jeda_sandar_pib' => $data['jeda_sandar_pib'],
            'hari_pib' => $data['hari_pib'],
            'bulan_pib' => $data['bulan_pib'],
            'sumber_data' => $sumberData,
        ]);

        $hasil = $this->predictionClient->predict($data, $data['algorithm']);

        $prediksi = $job->predictions()->create([
            'algorithm' => $hasil['algorithm'],
            'probability' => $hasil['probability'],
            'predicted_class' => $hasil['predicted_class'],
            'threshold' => $hasil['threshold'],
            'model_version' => $hasil['model_version'],
        ]);

        foreach ($hasil['shap'] ?? [] as $nilaiShap) {
            $prediksi->shapResults()->create($nilaiShap);
        }

        return $prediksi;
    }
}
