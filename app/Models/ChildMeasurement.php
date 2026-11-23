<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChildMeasurement extends Model
{
    use HasFactory;

    protected $fillable = [
        'child_id',
        'visit_id',
        'measurement_date',
        'age_in_months',
        'weight',
        'height',
        'head_circumference',
        'arm_circumference',
        'bb_u_zscore',
        'tb_u_zscore',
        'bb_tb_zscore',
        'imt_u_zscore',
        'status_bb_u',
        'status_tb_u',
        'status_bb_tb',
        'stunting_risk_indication',
        'wasting_risk_indication',
        'weight_faltering_detected',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'measurement_date' => 'date',
            'age_in_months' => 'integer',
            'weight' => 'decimal:2',
            'height' => 'decimal:2',
            'head_circumference' => 'decimal:2',
            'arm_circumference' => 'decimal:2',
            'bb_u_zscore' => 'decimal:2',
            'tb_u_zscore' => 'decimal:2',
            'bb_tb_zscore' => 'decimal:2',
            'imt_u_zscore' => 'decimal:2',
            'stunting_risk_indication' => 'boolean',
            'wasting_risk_indication' => 'boolean',
            'weight_faltering_detected' => 'boolean',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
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
