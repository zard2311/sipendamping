<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChildDevelopment extends Model
{
    use HasFactory;

    protected $fillable = [
        'child_id',
        'visit_id',
        'test_date',
        'age_in_months',
        'total_passed',
        'total_tested',
        'result_status',
        'eval_recommendation',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'test_date' => 'date',
            'age_in_months' => 'integer',
            'total_passed' => 'integer',
            'total_tested' => 'integer',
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

    public function details(): HasMany
    {
        return $this->hasMany(ChildDevelopmentDetail::class);
    }
}
