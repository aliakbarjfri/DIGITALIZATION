<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DigitalizationProcessDocument extends Model
{
    protected $table = 'DIGITALIZATION_process_documents';

    protected $fillable = ['model_process_id', 'original_name', 'file_path', 'mime_type', 'file_size'];

    public function modelProcess(): BelongsTo
    {
        return $this->belongsTo(DigitalizationModelProcess::class, 'model_process_id');
    }

    public function pageVideos(): HasMany
    {
        return $this->hasMany(DigitalizationProcessPageVideo::class, 'document_id')->orderBy('page_number');
    }

    public function pageProcessNames(): HasMany
    {
        return $this->hasMany(DigitalizationProcessPageName::class, 'document_id')->orderBy('page_number');
    }
}
