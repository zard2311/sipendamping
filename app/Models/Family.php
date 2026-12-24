<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Family extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'family_card_number',
        'head_of_family_name',
        'nik_head',
        'phone_number',
        'address',
        'village_id',
        'economic_status',
        'is_poor_family',
        'bpjs_status',
        'latitude',
        'longitude',
        'validation_status',
        'validation_reason',
        'validation_notes',
    ];

    protected function casts(): array
    {
        return [
            'is_poor_family' => 'boolean',
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
        ];
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(FamilyMember::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function activeAssignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'id', 'family_id')->where('status', 'active');
    }

    public function getCleanAddressAttribute(): string
    {
        $addr = (string) ($this->address ?? '');
        if (preg_match('/^(.*?),\s*[^,]+,\s*Kec\./i', $addr, $m)) {
            $res = trim($m[1]);
        } elseif (preg_match('/^(.*?),\s*Kec\./i', $addr, $m)) {
            $res = trim($m[1]);
        } else {
            $parts = explode(',', $addr);
            $res = trim($parts[0] ?? $addr);
        }

        // Pisahkan tag Posyandu / Puskesmas / Pusk agar tidak menyatu dengan alamat lengkap
        $res = preg_replace('/\s*\((?:Posyandu|Puskesmas|Pusk)\s*:?[^)]*\)/i', '', $res);
        $res = preg_replace('/\s*,?\s*\b(?:Posyandu|Puskesmas|Pusk)\s*:\s*[^,]+/i', '', $res);
        $res = trim((string) $res, " \t\n\r\0\x0B,");

        return $res !== '' ? $res : '-';
    }

    public function getRtRwBadgeAttribute(): ?string
    {
        $addr = (string) ($this->address ?? '');
        if ($addr === '') {
            return null;
        }

        $rt = null;
        $rw = null;

        if (preg_match('/\bRT\s*[:.]?\s*0*([0-9]{1,3})\b/i', $addr, $m)) {
            $rt = str_pad($m[1], 2, '0', STR_PAD_LEFT);
        }
        if (preg_match('/\bRW\s*[:.]?\s*0*([0-9]{1,3})\b/i', $addr, $m)) {
            $rw = str_pad($m[1], 2, '0', STR_PAD_LEFT);
        }
        if ($rt === null && $rw === null && preg_match('/\b0*([0-9]{1,3})\s*\/\s*0*([0-9]{1,3})\b/', $addr, $m)) {
            $rt = str_pad($m[1], 2, '0', STR_PAD_LEFT);
            $rw = str_pad($m[2], 2, '0', STR_PAD_LEFT);
        }

        if ($rt === null && $rw === null) {
            return null;
        }

        return sprintf('RT %s / RW %s', $rt ?? '--', $rw ?? '--');
    }

    public function getPosyanduNameAttribute(): string
    {
        $addr = $this->address ?? '';
        if (preg_match('/Posyandu\s*:?\s*([^,.\)\(\]]+)/i', $addr, $m)) {
            $val = trim($m[1]);
            return $val ?: '-';
        }
        return '-';
    }

    public function getPuskesmasNameAttribute(): string
    {
        $addr = $this->address ?? '';
        if (preg_match('/(?:Puskesmas|Pusk)\s*:?\s*([^,.\)\(\]]+)/i', $addr, $m)) {
            $val = trim($m[1]);
            return $val ?: '-';
        }
        return '-';
    }

    public function getFormattedPuskesmasAttribute(): string
    {
        $name = $this->puskesmas_name;
        if ($name === '-' || empty($name)) {
            $subName = preg_replace('/^(kecamatan|kec\.)\s+/i', '', $this->village?->subDistrict?->name ?? '');
            return $subName ? 'Puskesmas ' . $subName : '-';
        }
        return stripos($name, 'puskesmas') !== false ? $name : 'Puskesmas ' . $name;
    }

    public function getFormattedPosyanduAttribute(): string
    {
        $name = $this->posyandu_name;
        if ($name === '-' || empty($name)) {
            $vilName = preg_replace('/^(desa|kelurahan)\s+/i', '', $this->village?->name ?? '');
            return $vilName ? 'Posyandu ' . $vilName : '-';
        }
        return stripos($name, 'posyandu') !== false ? $name : 'Posyandu ' . $name;
    }
}
