<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Visit extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'visit_date',
        'visit_type',
        'general_condition',
        'identified_problems',
        'action_taken',
        'photo_path',
        'latitude',
        'longitude',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }
}
