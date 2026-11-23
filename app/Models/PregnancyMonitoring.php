<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PregnancyMonitoring extends Model
{
    use HasFactory;

    protected $fillable = [
        'pregnant_mother_id',
        'visit_id',
        'check_date',
        'gestational_age_weeks',
        'weight',
        'lila',
        'systolic_bp',
        'diastolic_bp',
        'hb_level',
        'anc_visit_number',
        'iron_tablets_given',
        'iron_tablets_consumed_compliance',
        'is_kek_warning',
        'is_anemia_warning',
        'is_hypertension_warning',
        'clinical_notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'check_date' => 'date',
            'gestational_age_weeks' => 'integer',
            'weight' => 'decimal:2',
            'lila' => 'decimal:2',
            'systolic_bp' => 'integer',
            'diastolic_bp' => 'integer',
            'hb_level' => 'decimal:2',
            'anc_visit_number' => 'integer',
            'iron_tablets_given' => 'integer',
            'is_kek_warning' => 'boolean',
            'is_anemia_warning' => 'boolean',
            'is_hypertension_warning' => 'boolean',
        ];
    }

    public function pregnantMother(): BelongsTo
    {
        return $this->belongsTo(PregnantMother::class);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
