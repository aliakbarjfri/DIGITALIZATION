<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DigitalizationModel extends Model
{
    protected $table = 'DIGITALIZATION_models';

    protected $fillable = ['brand', 'model_name', 'cover_path'];

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(DigitalizationMedia::class, 'DIGITALIZATION_model_media', 'model_id', 'media_id')->withTimestamps();
    }

    public function modelProcesses(): HasMany
    {
        return $this->hasMany(DigitalizationModelProcess::class, 'model_id');
    }
}
