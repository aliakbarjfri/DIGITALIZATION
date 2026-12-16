<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DigitalizationMedia extends Model
{
    protected $table = 'DIGITALIZATION_media';

    protected $fillable = ['code', 'name', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean'];

    public function models(): BelongsToMany
    {
        return $this->belongsToMany(DigitalizationModel::class, 'DIGITALIZATION_model_media', 'media_id', 'model_id')->withTimestamps();
    }

    public function processes(): HasMany
    {
        return $this->hasMany(DigitalizationProcess::class, 'media_id')->orderBy('sort_order');
    }
}
