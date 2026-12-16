<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DigitalizationProcessStep extends Model
{
    protected $table = 'DIGITALIZATION_process_steps';

    protected $fillable = ['model_process_id', 'name', 'sort_order', 'image_path'];

    public function modelProcess(): BelongsTo
    {
        return $this->belongsTo(DigitalizationModelProcess::class, 'model_process_id');
    }
}
