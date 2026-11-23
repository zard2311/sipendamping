<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistAssessment extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'asn_profile_id',
        'target_type',
        'target_id',
        'assessment_date',
        'answers',
        'rekapitulasi',
        'temuan_utama',
        'kendala_options',
        'kendala_lainnya',
        'tindak_lanjut',
        'pihak_terlibat',
        'pihak_lainnya',
        'jadwal_berikutnya',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'rekapitulasi' => 'array',
            'kendala_options' => 'array',
            'pihak_terlibat' => 'array',
            'assessment_date' => 'date',
            'jadwal_berikutnya' => 'date',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function asnProfile(): BelongsTo
    {
        return $this->belongsTo(AsnProfile::class);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'target_id');
    }

    public function pregnantMother(): BelongsTo
    {
        return $this->belongsTo(PregnantMother::class, 'target_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
