<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PregnantMother extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'family_member_id',
        'hpht',
        'hpl',
        'gestational_age_weeks_init',
        'pregnancy_number',
        'number_of_living_children',
        'pre_pregnancy_weight',
        'height',
        'initial_lila',
        'initial_hb',
        'is_kek_indicator',
        'is_anemia_indicator',
        'chronic_disease_history',
        'status',
        'exclusion_reason',
        'exclusion_notes',
        'excluded_at',
        'excluded_by',
    ];

    protected function casts(): array
    {
        return [
            'hpht' => 'date',
            'hpl' => 'date',
            'gestational_age_weeks_init' => 'integer',
            'pregnancy_number' => 'integer',
            'number_of_living_children' => 'integer',
            'pre_pregnancy_weight' => 'decimal:2',
            'height' => 'decimal:2',
            'initial_lila' => 'decimal:2',
            'initial_hb' => 'decimal:2',
            'is_kek_indicator' => 'boolean',
            'is_anemia_indicator' => 'boolean',
            'excluded_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class, 'family_member_id');
    }

    public function monitorings(): HasMany
    {
        return $this->hasMany(PregnancyMonitoring::class);
    }

    public function latestMonitoring()
    {
        return $this->hasOne(PregnancyMonitoring::class)->latestOfMany('check_date');
    }

    public function dangerSigns(): HasMany
    {
        return $this->hasMany(DangerSign::class);
    }

    public function assignmentItems(): HasMany
    {
        return $this->hasMany(AssignmentItem::class);
    }

    public function activeAssignmentItem()
    {
        return $this->hasOne(AssignmentItem::class)->whereHas('assignment', function ($q) {
            $q->where('status', 'active');
        });
    }

    public function excludedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'excluded_by');
    }

    public function isExcluded(): bool
    {
        return $this->excluded_at !== null || in_array($this->status, ['delivered', 'aborted', 'moved']);
    }
}

