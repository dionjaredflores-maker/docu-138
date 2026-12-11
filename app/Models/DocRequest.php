<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocRequest extends Model
{
    public const STATUSES = [
        'Submitted',
        'Under Verification',
        'Returned for Correction',
        'Approved',
        'Ready for Release',
        'Released',
        'Rejected',
    ];

    protected $guarded = [];

    protected $hidden = ['pin_hash', 'ip_hash'];

    protected $casts = [
        'extra_data' => 'array',
        'amount_paid' => 'decimal:2',
        'released_at' => 'datetime',
        'flag_reviewed_at' => 'datetime',
        'walk_in' => 'boolean',
        'is_flagged' => 'boolean',
    ];

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class, 'document_type_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function flagReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'flag_reviewed_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(StatusLog::class)->latest('id');
    }

    public function securityFlags(): HasMany
    {
        return $this->hasMany(SecurityFlag::class)->latest('id');
    }

    public function setStatus(string $status, string $action, ?string $note = null, ?string $ipHash = null): void
    {
        $this->update(['status' => $status]);
        $this->logs()->create([
            'status' => $status,
            'action' => $action,
            'note' => $note,
            'user_id' => auth()->id(),
            'ip_hash' => $ipHash,
        ]);
    }

    public function overdue(): bool
    {
        if (in_array($this->status, ['Released', 'Rejected'], true)) {
            return false;
        }

        if (! $this->created_at || ! $this->type) {
            return false;
        }

        return $this->created_at->copy()->addWeekdays($this->type->processing_days)->isPast();
    }
}
