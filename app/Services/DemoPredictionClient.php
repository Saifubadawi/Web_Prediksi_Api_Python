<?php

namespace App\Services;

use App\PredictionClient;

class DemoPredictionClient implements PredictionClient
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{algorithm: string, probability: float, predicted_class: bool, threshold: float, model_version: string, shap: array<int, array{feature_name: string, shap_value: float}>}
     */
    public function predict(array $data, string $algorithm): array
    {
        return [
            'algorithm' => $algorithm,
            'probability' => 0.0,
            'predicted_class' => false,
            'threshold' => 0.0,
            'model_version' => 'DEMO',
            'shap' => [],
        ];
    }

    public function isDemo(): bool
    {
        return true;
    }
}
