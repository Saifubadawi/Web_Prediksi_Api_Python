<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prediction extends Model
{
    protected $fillable = [
        'job_id',
        'algorithm',
        'probability',
        'predicted_class',
        'threshold',
        'model_version',
    ];

    protected function casts(): array
    {
        return [
            'probability' => 'float',
            'predicted_class' => 'boolean',
            'threshold' => 'float',
        ];
    }

    public function jobImpor(): BelongsTo
    {
        return $this->belongsTo(JobImpor::class, 'job_id');
    }

    public function shapResults(): HasMany
    {
        return $this->hasMany(ShapResult::class);
    }
}
