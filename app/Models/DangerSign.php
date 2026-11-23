<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DangerSign extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'target_type',
        'child_id',
        'pregnant_mother_id',
        'catalog_id',
        'reported_at',
        'notes',
        'status',
        'reported_by',
    ];

    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function catalog(): BelongsTo
    {
        return $this->belongsTo(DangerSignCatalog::class, 'catalog_id');
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function pregnantMother(): BelongsTo
    {
        return $this->belongsTo(PregnantMother::class);
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
