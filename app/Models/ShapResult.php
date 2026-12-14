<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShapResult extends Model
{
    protected $fillable = [
        'prediction_id',
        'feature_name',
        'shap_value',
    ];

    protected function casts(): array
    {
        return [
            'shap_value' => 'float',
        ];
    }

    public function prediction(): BelongsTo
    {
        return $this->belongsTo(Prediction::class);
    }
}
