<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'target_type',
        'child_id',
        'pregnant_mother_id',
    ];

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function pregnantMother(): BelongsTo
    {
        return $this->belongsTo(PregnantMother::class);
    }
}
