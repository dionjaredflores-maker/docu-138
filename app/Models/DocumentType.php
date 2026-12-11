<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentType extends Model
{
    protected $guarded = [];

    protected $casts = [
        'fee' => 'decimal:2',
        'processing_days' => 'integer',
        'active' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function requests(): HasMany
    {
        return $this->hasMany(DocRequest::class);
    }
}
