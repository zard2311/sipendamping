<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalReferral extends Model
{
    use HasFactory;

    protected $fillable = [
        'follow_up_id',
        'target_type',
        'target_id',
        'referral_reason',
        'target_facility_name',
        'referral_date',
        'feedback_from_facility',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'referral_date' => 'date',
        ];
    }

    public function followUp(): BelongsTo
    {
        return $this->belongsTo(FollowUp::class);
    }
}
