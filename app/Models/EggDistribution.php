<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EggDistribution extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'child_id',
        'pregnant_mother_id',
        'distribution_date',
        'quantity_given',
        'delivery_method',
        'is_consumed_reported',
        'proof_photo_path',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'distribution_date' => 'date',
            'quantity_given' => 'integer',
            'is_consumed_reported' => 'boolean',
        ];
    }

    public function getDeliveryMethodLabelAttribute(): string
    {
        return match ($this->delivery_method) {
            'melalui_kader' => 'Melalui kader posyandu',
            'kemitraan_umkm' => 'Melalui kemitraan dengan UMKM lokal (warung setempat)',
            default => 'Diantar langsung ke sasaran',
        };
    }

    public function getRecipientNameAttribute(): string
    {
        if ($this->child && $this->child->member) {
            return '👶 ' . $this->child->member->name;
        }
        if ($this->pregnantMother && $this->pregnantMother->member) {
            return '🤰 ' . $this->pregnantMother->member->name;
        }
        $targetItem = $this->assignment?->items?->first();
        if ($targetItem?->child?->member) {
            return '👶 ' . $targetItem->child->member->name;
        }
        if ($targetItem?->pregnantMother?->member) {
            return '🤰 ' . $targetItem->pregnantMother->member->name;
        }
        return $this->assignment?->family?->head_of_family_name ?? '-';
    }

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
