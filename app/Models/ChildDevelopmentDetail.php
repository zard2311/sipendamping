<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
