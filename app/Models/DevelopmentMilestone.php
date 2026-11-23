<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DevelopmentMilestone extends Model
{
    use HasFactory;

    protected $fillable = [
        'age_group_months',
        'domain',
        'question_text',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'age_group_months' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(ChildDevelopmentDetail::class, 'milestone_id');
    }
}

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

class ChildDevelopmentDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'child_development_id',
        'milestone_id',
        'is_passed',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_passed' => 'boolean',
        ];
    }

    public function development(): BelongsTo
    {
        return $this->belongsTo(ChildDevelopment::class, 'child_development_id');
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(DevelopmentMilestone::class, 'milestone_id');
    }
}
