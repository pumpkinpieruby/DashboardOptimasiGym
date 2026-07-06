<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OptimizationRun extends Model
{
    protected $fillable = ['meta','baseline_evaluation','pso_evaluation','convergence_history'];
    protected $casts = [
        'meta'                => 'array',
        'baseline_evaluation' => 'array',
        'pso_evaluation'      => 'array',
        'convergence_history' => 'array',
    ];
}
