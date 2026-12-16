<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DigitalizationProcessPageName extends Model
{
    protected $table = 'DIGITALIZATION_process_page_names';

    protected $fillable = ['document_id', 'page_number', 'process_name', 'detection_status'];

    public function document(): BelongsTo
    {
        return $this->belongsTo(DigitalizationProcessDocument::class, 'document_id');
    }
}
