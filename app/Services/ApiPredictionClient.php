<?php

namespace App\Services;

use App\PredictionClient;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ApiPredictionClient implements PredictionClient
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{algorithm: string, probability: float, predicted_class: bool, threshold: float, model_version: string, shap: array<int, array{feature_name: string, shap_value: float}>}
     */
    public function predict(array $data, string $algorithm): array
    {
        $payload = [...$this->payload($data), 'algorithm' => $algorithm];

        try {
            $respons = $this->request()->post($this->url('/predict'), $payload);
        } catch (\Throwable $e) {
            Log::error('Koneksi API prediksi gagal.', ['error' => $e->getMessage(), 'url' => $this->url('/predict')]);
            throw new RuntimeException('Tidak dapat terhubung ke layanan prediksi (FastAPI). Pastikan server API aktif.', 0, $e);
        }

        if (! $respons->successful()) {
            $detail = $respons->json('detail');
            $pesan = is_string($detail) ? $detail : $respons->body();
            Log::warning('API prediksi mengembalikan error.', ['status' => $respons->status(), 'detail' => $pesan]);
            throw new RuntimeException('API prediksi gagal ('.$respons->status().'): '.$pesan);
        }

        $shap = [];
        try {
            $shapRespons = $this->request()->post($this->url('/shap/local'), $payload);
            if ($shapRespons->successful()) {
                foreach ((array) $shapRespons->json('items', []) as $item) {
                    $shap[] = [
                        'feature_name' => (string) ($item['feature_name'] ?? ''),
                        'shap_value' => (float) ($item['shap_value'] ?? 0),
                    ];
                }
            } else {
                Log::warning('API SHAP gagal, prediksi tetap disimpan tanpa SHAP.', [
                    'status' => $shapRespons->status(),
                    'detail' => $shapRespons->json('detail'),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Koneksi API SHAP gagal, prediksi tetap disimpan tanpa SHAP.', ['error' => $e->getMessage()]);
        }

        return [
            'algorithm' => (string) $respons->json('algorithm', $algorithm),
            'probability' => (float) $respons->json('probability'),
            'predicted_class' => (bool) $respons->json('predicted_class'),
            'threshold' => (float) $respons->json('threshold'),
            'model_version' => (string) $respons->json('model_version'),
            'shap' => $shap,
        ];
    }

    public function isDemo(): bool
    {
        return false;
    }

    private function request(): PendingRequest
    {
        return Http::acceptJson()
            ->asJson()
            ->withHeaders([
                'X-API-Token' => (string) config('services.ml_api.token'),
            ])->timeout((int) config('services.ml_api.timeout'));
    }

    private function url(string $path): string
    {
        return rtrim((string) config('services.ml_api.url'), '/').'/'.ltrim($path, '/');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data): array
    {
        return [
            'id_job' => $data['id_job'] ?? $data['id_job_asli'] ?? $data['kode_job_sistem'] ?? 'UNKNOWN',
            'tgl_sandar' => $data['tgl_sandar'],
            'tgl_pib' => $data['tgl_pib'],
            'jenis_barang' => $data['jenis_barang'],
            'kode_importir' => $data['kode_importir'],
            'pelayaran' => $data['pelayaran'],
            'pelabuhan' => $data['pelabuhan'],
            'jumlah_kontainer' => $data['jumlah_kontainer'],
            'jenis_kontainer' => $data['jenis_kontainer'],
        ];
    }
}
