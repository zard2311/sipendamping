<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jabatan extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'default_quota', 'description'];

    protected function casts(): array
    {
        return [
            'default_quota' => 'integer',
        ];
    }

    public function asnProfiles(): HasMany
    {
        return $this->hasMany(AsnProfile::class);
    }
}
