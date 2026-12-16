<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DigitalizationModelMedia extends Model
{
    protected $table = 'DIGITALIZATION_model_media';

    protected $fillable = ['model_id', 'media_id'];

    public function model(): BelongsTo
    {
        return $this->belongsTo(DigitalizationModel::class, 'model_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(DigitalizationMedia::class, 'media_id');
    }
}
