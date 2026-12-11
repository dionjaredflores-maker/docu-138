<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        if ($this->status === 'Released') {
            return $this->released_at
                ? 'Picked up on ' . $this->released_at->format('M j, Y')
                : 'Completed & picked up';
        }

        if ($this->status === 'Rejected') {
            return 'Closed (Not approved)';
        }

        if (! $this->expires_at) {
            return self::VALIDITY_DAYS . '-day validity';
        }

        if ($this->isExpired()) {
            return 'Expired on ' . $this->expires_at->format('M j, Y');
        }

        $days = $this->daysRemaining();
        if ($days === 0) {
            return 'Expires today (' . $this->expires_at->format('M j, Y') . ')';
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
    public static function statusMeta(string $status): array
    {
        return match ($status) {
            'Submitted' => [
                'class' => 'status-submitted',
                'label' => 'Submitted',
                'tagalog' => 'Natanggap na ng Barangay 138 ang iyong request. Hintayin lamang ang pag-check ng staff.',
                'color_label' => 'Blue',
            ],
            'Under Verification' => [
                'class' => 'status-verifying',
                'label' => 'Under Verification',
                'tagalog' => 'Kasalukuyang tsine-check ng Barangay 138 staff ang iyong detalye.',
                'color_label' => 'Amber',
            ],
            'Returned for Correction' => [
                'class' => 'status-returned',
                'label' => 'Returned for Correction',
                'tagalog' => 'Kabarangay, may kailangan i-update sa detalye mo. Pakisagutan ang form sa ibaba.',
                'color_label' => 'Rose',
            ],
            'Approved' => [
                'class' => 'status-approved',
                'label' => 'Approved & Validated',
                'tagalog' => 'Aprubado at na-validate na! Inihahanda na ang dokumento para sa pirma at dry seal.',
                'color_label' => 'Indigo',
            ],
            'Ready for Release' => [
                'class' => 'status-ready',
                'label' => 'Ready for Pickup',
                'tagalog' => 'Handa na ang dokumento mo! Pumunta sa Barangay 138 Hall at dalhin ang valid ID.',
                'color_label' => 'Green',
            ],
            'Released' => [
                'class' => 'status-released',
                'label' => 'Released',
                'tagalog' => 'Nakuha na ang dokumento sa Barangay 138 Hall. Maraming salamat, Kabarangay!',
                'color_label' => 'Emerald',
            ],
            'Rejected' => [
                'class' => 'status-rejected',
                'label' => 'Rejected',
                'tagalog' => 'Paumanhin Kabarangay, hindi naaprubahan ang request na ito.',
                'color_label' => 'Red',
            ],
            'Expired' => [
                'class' => 'status-expired',
                'label' => 'Expired',
                'tagalog' => 'Lumagpas na sa 14-day validity ang request na ito. Maaari kang mag-submit ng bago.',
                'color_label' => 'Gray',
            ],
            default => [
                'class' => 'status-expired',
                'label' => $status,
                'tagalog' => 'Sinusuri pa ang status ng iyong request.',
                'color_label' => 'Gray',
            ],
        };
    }
}
