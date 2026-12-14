<?php

namespace App\Services;

use App\PredictionClient;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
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
        $respons = $this->request()->post($this->url('/predict'), $payload);

        if (! $respons->successful()) {
            throw new RuntimeException(
                'API prediksi gagal ('.$respons->status().'): '.(string) $respons->json('detail', $respons->body())
            );
        }

        $shap = [];
        $shapRespons = $this->request()->post($this->url('/shap/local'), $payload);

        if ($shapRespons->successful()) {
            foreach ((array) $shapRespons->json('items', []) as $item) {
                $shap[] = [
                    'feature_name' => (string) $item['feature_name'],
                    'shap_value' => (float) $item['shap_value'],
                ];
            }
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
        return Http::withHeaders([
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
            'id_job' => $data['id_job'],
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
