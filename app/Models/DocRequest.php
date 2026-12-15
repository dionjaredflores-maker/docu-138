<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class DocRequest extends Model
{
    public const VALIDITY_DAYS = 14;

    public const STATUSES = [
        'Submitted',
        'Under Verification',
        'Returned for Correction',
        'Approved',
        'Ready for Release',
        'Released',
        'Rejected',
        'Expired',
    ];

    protected $guarded = [];

    protected $hidden = ['pin_hash', 'ip_hash'];

    protected $casts = [
        'extra_data' => 'array',
        'amount_paid' => 'decimal:2',
        'released_at' => 'datetime',
        'flag_reviewed_at' => 'datetime',
        'expires_at' => 'datetime',
        'validated_at' => 'datetime',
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

    public function satisfaction(): HasOne
    {
        return $this->hasOne(ClientSatisfaction::class);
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

    public function isExpired(): bool
    {
        if ($this->status === 'Expired') {
            return true;
        }

        if (in_array($this->status, ['Released', 'Rejected'], true)) {
            return false;
        }

        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function syncExpiration(): bool
    {
        if (in_array($this->status, ['Released', 'Rejected', 'Expired'], true)) {
            return false;
        }

        if ($this->expires_at && $this->expires_at->isPast()) {
            $this->setStatus(
                'Expired',
                'Request expired after ' . self::VALIDITY_DAYS . '-day validity window'
            );

            return true;
        }

        return false;
    }

    public static function expireOverdueRequests(): int
    {
        $now = now();
        $overdue = self::whereNotIn('status', ['Released', 'Rejected', 'Expired'])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', $now)
            ->get();

        if ($overdue->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($overdue) {
            foreach ($overdue as $req) {
                $req->setStatus(
                    'Expired',
                    'Request expired after ' . self::VALIDITY_DAYS . '-day validity window'
                );
            }
        });

        return $overdue->count();
    }

    public function daysRemaining(): ?int
    {
        if (! $this->expires_at || in_array($this->status, ['Released', 'Rejected'], true)) {
            return null;
        }

        $diff = (int) now()->startOfDay()->diffInDays($this->expires_at->copy()->startOfDay(), false);

        return max(0, $diff);
    }

    public function timeFrameLabel(): string
    {
        $isTl = app()->getLocale() === 'tl';

        if ($this->status === 'Released') {
            if ($isTl) {
                return $this->released_at
                    ? 'Nakuha noong ' . $this->released_at->format('M j, Y')
                    : 'Tapos na at nakuha na';
            }

            return $this->released_at
                ? 'Picked up on ' . $this->released_at->format('M j, Y')
                : 'Completed & picked up';
        }

        if ($this->status === 'Rejected') {
            return $isTl ? 'Sarado (Hindi inaprubahan)' : 'Closed (Not approved)';
        }

        if (! $this->expires_at) {
            return $isTl ? self::VALIDITY_DAYS . ' araw na bisa' : self::VALIDITY_DAYS . '-day validity';
        }

        if ($this->isExpired()) {
            return ($isTl ? 'Nagpaso noong ' : 'Expired on ') . $this->expires_at->format('M j, Y');
        }

        $days = $this->daysRemaining();
        if ($days === 0) {
            return ($isTl ? 'Magpapaso ngayong araw (' : 'Expires today (') . $this->expires_at->format('M j, Y') . ')';
        }

        if ($isTl) {
            return "{$days} araw na natitira · May bisa hanggang " . $this->expires_at->format('M j, Y');
        }

        return "{$days} day(s) left · Valid until " . $this->expires_at->format('M j, Y');
    }

    public function overdue(): bool
    {
        if (in_array($this->status, ['Released', 'Rejected', 'Expired'], true)) {
            return false;
        }

        if (! $this->created_at || ! $this->type) {
            return false;
        }

        return $this->created_at->copy()->addWeekdays($this->type->processing_days)->isPast();
    }

    /**
     * Color-coded metadata for consistent UI badges across public & admin layers.
     *
     * @return array{class: string, label: string, tagalog: string, color_label: string}
     */
    public static function statusMeta(string $status, ?string $locale = null): array
    {
        $loc = $locale ?? app()->getLocale();
        $isTl = $loc === 'tl';

        $map = [
            'Submitted' => ['class' => 'status-submitted', 'color_label' => 'Blue', 'en_label' => 'Submitted'],
            'Under Verification' => ['class' => 'status-verifying', 'color_label' => 'Amber', 'en_label' => 'Under Verification'],
            'Returned for Correction' => ['class' => 'status-returned', 'color_label' => 'Rose', 'en_label' => 'Returned for Correction'],
            'Approved' => ['class' => 'status-approved', 'color_label' => 'Indigo', 'en_label' => 'Approved & Validated'],
            'Ready for Release' => ['class' => 'status-ready', 'color_label' => 'Green', 'en_label' => 'Ready for Pickup'],
            'Released' => ['class' => 'status-released', 'color_label' => 'Emerald', 'en_label' => 'Released'],
            'Rejected' => ['class' => 'status-rejected', 'color_label' => 'Red', 'en_label' => 'Rejected'],
            'Expired' => ['class' => 'status-expired', 'color_label' => 'Gray', 'en_label' => 'Expired'],
        ];

        $cfg = $map[$status] ?? ['class' => 'status-expired', 'color_label' => 'Gray', 'en_label' => $status];
        $keyLabel = "ui.statuses.{$status}.label";
        $keyDesc = "ui.statuses.{$status}.desc";

        $translatedLabel = __($keyLabel, [], $loc);
        $translatedDesc = __($keyDesc, [], $loc);

        return [
            'class' => $cfg['class'],
            'label' => $translatedLabel !== $keyLabel ? $translatedLabel : $cfg['en_label'],
            'tagalog' => $translatedDesc !== $keyDesc
                ? $translatedDesc
                : ($isTl ? 'Sinusuri pa ang katayuan ng iyong kahilingan.' : 'Checking the status of your request.'),
            'color_label' => $cfg['color_label'],
        ];
    }
}
