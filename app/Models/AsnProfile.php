<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AsnProfile extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'nip',
        'name',
        'jabatan_id',
        'rank_group',
        'opd_id',
        'unit_kerja_id',
        'district_id',
        'sub_district_id',
        'village_id',
        'domicile_address',
        'quota_target',
        'status_asn',
    ];

    protected function casts(): array
    {
        return [
            'quota_target' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(Jabatan::class);
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function subDistrict(): BelongsTo
    {
        return $this->belongsTo(SubDistrict::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    public function activeAssignments(): HasMany
    {
        return $this->hasMany(Assignment::class)->where('status', 'active');
    }

    public function getQuotaRules(): array
    {
        $code = $this->jabatan?->code ?? 'JF_MUDA';
        return match ($code) {
            'JPT', 'SEKDA' => [
                'total' => 10,
                'gizi_kurang' => 10,
                'bumil_kek' => 10,
                'type' => 'flexible',
                'label' => $this->jabatan?->name ?? 'JPT / Sekretaris Daerah',
                'description' => '10 Sasaran Fleksibel (Balita Gizi Kurang dan/atau Ibu Hamil KEK)'
            ],
            'ADMINISTRATOR', 'JA', 'JF_MADYA', 'JF_UTAMA' => [
                'total' => 5,
                'gizi_kurang' => 5,
                'bumil_kek' => 5,
                'type' => 'flexible',
                'label' => $this->jabatan?->name ?? 'Administrator / JF Madya / JF Utama',
                'description' => '5 Sasaran Fleksibel (Balita Gizi Kurang dan/atau Ibu Hamil KEK)'
            ],
            default => [
                'total' => 1,
                'gizi_kurang' => 1,
                'bumil_kek' => 1,
                'type' => 'flexible',
                'label' => $this->jabatan?->name ?? 'JF Ahli Muda & Pengawas',
                'description' => '1 Sasaran (Pilihan salah satu: Balita Gizi Kurang ATAU Ibu Hamil KEK)'
            ],
        };
    }


    public function getActiveGiziKurangCount(): int
    {
        return AssignmentItem::whereHas('assignment', function ($q) {
            $q->where('asn_profile_id', $this->id)->where('status', 'active');
        })->where('target_type', 'child')->count();
    }

    public function getActiveBumilKekCount(): int
    {
        return AssignmentItem::whereHas('assignment', function ($q) {
            $q->where('asn_profile_id', $this->id)->where('status', 'active');
        })->where('target_type', 'pregnant_mother')->count();
    }

    public function canSelectGiziKurang(): bool
    {
        $rules = $this->getQuotaRules();
        $current = $this->getActiveGiziKurangCount();
        $totalActive = $this->activeAssignments()->count();

        if ($rules['type'] === 'flexible') {
            return $totalActive < $rules['total'];
        }

        return $current < $rules['gizi_kurang'] && $totalActive < $rules['total'];
    }

    public function canSelectBumilKek(): bool
    {
        $rules = $this->getQuotaRules();
        $current = $this->getActiveBumilKekCount();
        $totalActive = $this->activeAssignments()->count();

        if ($rules['type'] === 'flexible') {
            return $totalActive < $rules['total'];
        }

        return $current < $rules['bumil_kek'] && $totalActive < $rules['total'];
    }
}

