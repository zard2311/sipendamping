<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitKerja extends Model
{
    use HasFactory;

    protected $fillable = ['opd_id', 'name'];

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class);
    }

    public function asnProfiles(): HasMany
    {
        return $this->hasMany(AsnProfile::class);
    }
}
