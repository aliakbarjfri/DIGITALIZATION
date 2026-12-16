<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DigitalizationModelProcess extends Model
{
    protected $table = 'DIGITALIZATION_model_processes';

    protected $fillable = ['model_id', 'process_id'];

    public function model(): BelongsTo
    {
        return $this->belongsTo(DigitalizationModel::class, 'model_id');
    }

    public function process(): BelongsTo
    {
        return $this->belongsTo(DigitalizationProcess::class, 'process_id');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(DigitalizationProcessStep::class, 'model_process_id')->orderBy('sort_order');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DigitalizationProcessDocument::class, 'model_process_id');
    }
}
