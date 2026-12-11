<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Resident extends Model
{
    protected $guarded = [];

    protected $casts = [
        'birthdate' => 'date',
        'years_of_residency' => 'integer',
    ];

    public function requests(): HasMany
    {
        return $this->hasMany(DocRequest::class);
    }

    public function fullName(): string
    {
        $middle = $this->middle_name ? ' ' . trim($this->middle_name) : '';
        $suffix = $this->suffix ? ' ' . trim($this->suffix) : '';

        return trim("{$this->first_name}{$middle} {$this->last_name}{$suffix}");
    }

    public function age(): int
    {
        return $this->birthdate ? $this->birthdate->age : 0;
    }

    public function pronounSubject(): string
    {
        return match (strtolower((string) $this->sex)) {
            'male' => 'He',
            'female' => 'She',
            default => 'He/She',
        };
    }

    public function pronounPossessive(): string
    {
        return match (strtolower((string) $this->sex)) {
            'male' => 'his',
            'female' => 'her',
            default => 'his/her',
        };
    }
}
