<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientSatisfaction extends Model
{
    protected $fillable = [
        'doc_request_id',
        'document_name',
        'rating',
        'comment',
        'locale',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function docRequest(): BelongsTo
    {
        return $this->belongsTo(DocRequest::class);
    }
}
