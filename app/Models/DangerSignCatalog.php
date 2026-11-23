<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DangerSignCatalog extends Model
{
    use HasFactory;

    protected $fillable = [
        'target_type',
        'sign_code',
        'sign_name',
        'severity_level',
        'guidance_action',
    ];

    public function dangerSigns(): HasMany
    {
        return $this->hasMany(DangerSign::class, 'catalog_id');
    }

    public function getCategoryAttribute(): string
    {
        return $this->target_type === 'mother' ? 'Ibu Hamil' : 'Balita';
    }

    public function getRecommendedActionAttribute(): string
    {
        return $this->guidance_action;
    }
}
