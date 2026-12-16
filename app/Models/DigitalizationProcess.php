<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DigitalizationProcess extends Model
{
    protected $table = 'DIGITALIZATION_processes';

    protected $fillable = ['media_id', 'name', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean'];

    public function media(): BelongsTo
    {
        return $this->belongsTo(DigitalizationMedia::class, 'media_id');
    }

    public function modelProcesses(): HasMany
    {
        return $this->hasMany(DigitalizationModelProcess::class, 'process_id');
    }
}
