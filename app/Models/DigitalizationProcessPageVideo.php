<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DigitalizationProcessPageVideo extends Model
{
    protected $table = 'DIGITALIZATION_process_page_videos';

    protected $fillable = [
        'document_id', 'page_number', 'process_name', 'video_path',
        'original_name', 'mime_type', 'file_size',
    ];

    public function document(): BelongsTo
    {
        return $this->belongsTo(DigitalizationProcessDocument::class, 'document_id');
    }
}
