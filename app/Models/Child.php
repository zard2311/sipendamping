<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Child extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'family_member_id',
        'birth_weight',
        'birth_length',
        'is_premature',
        'gestational_age_at_birth',
        'birth_order',
        'delivery_place',
        'immunization_status',
        'exclusive_breastfeeding',
        'mpasi_start_age_months',
        'latest_stunting_status',
        'latest_wasting_status',
        'latest_underweight_status',
        'latest_development_status',
        'overall_risk_level',
        'status',
        'exclusion_reason',
        'exclusion_notes',
        'excluded_at',
        'excluded_by',
    ];

    protected function casts(): array
    {
        return [
            'birth_weight' => 'decimal:2',
            'birth_length' => 'decimal:2',
            'is_premature' => 'boolean',
            'exclusive_breastfeeding' => 'boolean',
            'gestational_age_at_birth' => 'integer',
            'birth_order' => 'integer',
            'mpasi_start_age_months' => 'integer',
            'excluded_at' => 'datetime',
        ];
    }


    public function member(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class, 'family_member_id');
    }

    public function measurements(): HasMany
    {
        return $this->hasMany(ChildMeasurement::class)->orderBy('measurement_date', 'asc');
    }

    public function latestMeasurement()
    {
        return $this->hasOne(ChildMeasurement::class)->latestOfMany('measurement_date');
    }

    public function developments(): HasMany
    {
        return $this->hasMany(ChildDevelopment::class)->orderBy('test_date', 'asc');
    }

    public function latestDevelopment()
    {
        return $this->hasOne(ChildDevelopment::class)->latestOfMany('test_date');
    }

    public function eggDistributions(): HasMany
    {
        return $this->hasMany(EggDistribution::class);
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

    public function getAgeInMonthsAttribute(): int
    {
        if (!$this->member || !$this->member->birth_date) {
            return 0;
        }
        return (int) Carbon::parse($this->member->birth_date)->diffInMonths(now());
    }

    public function excludedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'excluded_by');
    }

    public function isOverFiveYears(): bool
    {
        return $this->age_in_months >= 60;
    }

    public function isExcluded(): bool
    {
        return in_array($this->status, ['over_5_years', 'graduated_age', 'excluded']);
    }

    /**
     * Label status gizi balita yang rapi sesuai terminologi Kemenkes
     */
    public function getNutritionStatusLabelAttribute(): string
    {
        if ($this->latest_underweight_status === 'gizi_buruk') {
            return 'Gizi Buruk';
        }

        $isStunting = $this->latest_stunting_status === 'indikasi_stunting';
        $isGiziKurang = $this->latest_underweight_status === 'indikasi_underweight'
            || $this->latest_wasting_status === 'indikasi_wasting';

        if ($isStunting && $isGiziKurang) {
            return 'Gizi Kurang & Stunting';
        }

        if ($isStunting) {
            return 'Stunting';
        }

        if ($isGiziKurang) {
            return 'Gizi Kurang';
        }

        return 'Normal';
    }
}


