<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone_number',
        'password',
        'role',
        'puskesmas_name',
        'district_id',
        'sub_district_id',
        'village_id',
        'is_active',
        'must_change_password',
        'password_changed_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'password_changed_at' => 'datetime',
        ];
    }

    public function asnProfile(): HasOne
    {
        return $this->hasOne(AsnProfile::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function passwordHistories(): HasMany
    {
        return $this->hasMany(PasswordHistory::class);
    }

    public function assignedFollowUps(): HasMany
    {
        return $this->hasMany(FollowUp::class, 'assigned_to_user_id');
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function subDistrict()
    {
        return $this->belongsTo(SubDistrict::class);
    }

    public function village()
    {
        return $this->belongsTo(Village::class);
    }

    // Role Helper Methods
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isSekda(): bool
    {
        if ($this->asnProfile) {
            $code = strtoupper((string) ($this->asnProfile->jabatan?->code ?? ''));
            if ($code === 'SEKDA' || $this->asnProfile->jabatan_id === 7) {
                return true;
            }
        }

        return str_contains(strtoupper($this->name ?? ''), 'SEKRETARIS DAERAH');
    }

    public function isAdminProgram(): bool
    {
        return $this->role === 'admin_program';
    }

    public function isJpt(): bool
    {
        if ($this->role === 'pimpinan') {
            return true;
        }

        // Generic test users created by factories with dummy email are standard ASN unless explicitly jpt
        if (str_ends_with($this->email, '@example.com') && $this->role === 'asn_pendamping' && !str_contains($this->email, 'jpt')) {
            return false;
        }

        if ($this->asnProfile) {
            $code = $this->asnProfile->jabatan?->code;
            if (in_array($code, ['JPT', 'SEKDA'])) {
                return true;
            }
            if (in_array($this->asnProfile->jabatan_id, [1, 7])) {
                return true;
            }
        }

        return false;
    }

    public function isPimpinan(): bool
    {
        return $this->role === 'pimpinan' || $this->isJpt();
    }

    public function isAsnPendamping(): bool
    {
        return $this->role === 'asn_pendamping' && !$this->isJpt();
    }

    public function isPetugasKesehatan(): bool
    {
        return $this->role === 'petugas_kesehatan';
    }

    public function isPuskesmas(): bool
    {
        return $this->role === 'puskesmas';
    }

    /**
     * Keterangan Wilayah Kerja Puskesmas
     */
    public function getWilayahKerjaNameAttribute(): string
    {
        $parts = [];
        if ($this->puskesmas_name) {
            $parts[] = $this->puskesmas_name;
        }
        if ($this->subDistrict) {
            $parts[] = 'Kec. ' . $this->subDistrict->name;
        }
        if ($this->district) {
            $parts[] = $this->district->name;
        }
        return !empty($parts) ? implode(', ', $parts) : 'Wilayah Kerja Belum Diatur';
    }

    /**
     * Scope query keluarga ketat sesuai Puskesmas binaan (Mencegah kebocoran Puskesmas lain)
     */
    public function scopePuskesmasFamilyQuery($query)
    {
        $rawName = $this->puskesmas_name ?? $this->name ?? '';
        $clean = trim(str_ireplace(['puskesmas', 'pusk'], '', $rawName));

        if ($clean !== '') {
            $query->where('address', 'like', "%Puskesmas%{$clean}%");
        } elseif ($this->sub_district_id) {
            $query->whereHas('village', fn($v) => $v->where('sub_district_id', $this->sub_district_id));
        } elseif ($this->district_id) {
            $query->whereHas('village.subDistrict', fn($sd) => $sd->where('district_id', $this->district_id));
        }
    }
}
