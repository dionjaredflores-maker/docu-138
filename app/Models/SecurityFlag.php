<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityFlag extends Model
{
    protected $guarded = [];

    protected $casts = [
        'details' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function docRequest(): BelongsTo
    {
        return $this->belongsTo(DocRequest::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
