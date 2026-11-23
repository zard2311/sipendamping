<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FamilyMember extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'family_id',
        'nik',
        'name',
        'relationship_status',
        'gender',
        'birth_date',
        'blood_type',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function pregnantMother(): HasOne
    {
        return $this->hasOne(PregnantMother::class);
    }

    public function child(): HasOne
    {
        return $this->hasOne(Child::class);
    }
}
