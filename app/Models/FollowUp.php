<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class FollowUp extends Model
{
    use HasFactory;

    protected $fillable = [
        'alert_id',
        'assignment_id',
        'issue_description',
        'action_plan',
        'assigned_to_user_id',
        'due_date',
        'status',
        'completion_date',
        'completion_notes',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'completion_date' => 'date',
        ];
    }

    public function alert(): BelongsTo
    {
        return $this->belongsTo(Alert::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function referral(): HasOne
    {
        return $this->hasOne(ClinicalReferral::class);
    }
}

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
