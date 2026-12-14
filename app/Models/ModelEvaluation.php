<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModelEvaluation extends Model
{
    protected $fillable = [
        'algorithm',
        'accuracy',
        'precision',
        'recall',
        'f1_score',
        'roc_auc',
        'training_size',
        'testing_size',
        'model_version',
    ];

    protected function casts(): array
    {
        return [
            'accuracy' => 'float',
            'precision' => 'float',
            'recall' => 'float',
            'f1_score' => 'float',
            'roc_auc' => 'float',
            'training_size' => 'integer',
            'testing_size' => 'integer',
        ];
    }
}
