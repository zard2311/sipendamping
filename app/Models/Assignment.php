<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'asn_profile_id',
        'family_id',
        'start_date',
        'end_date',
        'status',
        'assigned_by',
        'notes',
        'validation_status',
        'validation_reason',
        'validation_notes',
        'validated_at',
        'validated_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'validated_at' => 'datetime',
        ];
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function getValidationReasonLabelAttribute(): string
    {
        return match ($this->validation_reason) {
            'ibu_sudah_melahirkan' => 'Ibu Hamil Sudah Melahirkan',
            'keluarga_mampu' => 'Keluarga Mampu (Ekonomi Mampu)',
            'pindah_domisili' => 'Sasaran Pindah Domisili / Alamat',
            'meninggal' => 'Sasaran Meninggal Dunia',
            'tidak_ditemukan' => 'Alamat / Sasaran Tidak Ditemukan',
            'lainnya' => 'Lainnya / Tidak Sesuai Kriteria',
            default => $this->validation_reason ?: '-',
        };
    }

    public function isValidated(): bool
    {
        return $this->validation_status === 'valid';
    }

    public function isInvalid(): bool
    {
        return $this->validation_status === 'invalid';
    }

    public function isPendingValidation(): bool
    {
        return empty($this->validation_status) || $this->validation_status === 'pending';
    }

    /**
     * Mendapatkan tanggal akhir pendampingan (default: 3 bulan sejak start_date jika end_date belum terisi)
     */
    public function getEffectiveEndDateAttribute()
    {
        if ($this->end_date) {
            return $this->end_date;
        }

        if ($this->start_date) {
            return $this->start_date->copy()->addMonths(3);
        }

        return now()->addMonths(3);
    }

    /**
     * Mendapatkan tanggal mulai pendampingan (default: now() jika null)
     */
    public function getEffectiveStartDateAttribute()
    {
        return $this->start_date ?? now();
    }

    /**
     * Sisa hari masa pendampingan
     */
    public function getRemainingDaysAttribute(): int
    {
        $today = now()->startOfDay();
        $endDate = $this->effective_end_date->startOfDay();

        return (int) $today->diffInDays($endDate, false);
    }

    /**
     * Keterangan progress durasi (Bulan ke-X dari total bulan)
     */
    public function getProgressInfoAttribute(): array
    {
        $start = $this->effective_start_date->copy()->startOfDay();
        $end = $this->effective_end_date->copy()->startOfDay();
        $today = now()->startOfDay();

        $totalDays = max(1, $start->diffInDays($end));
        $daysPassed = max(0, $start->diffInDays($today));
        $remainingDays = (int) $today->diffInDays($end, false);

        // Estimasi bulan berjalan
        $monthsPassed = min(12, max(1, (int) floor($daysPassed / 30) + 1));
        $totalMonths = max(1, (int) round($totalDays / 30));

        $isExpired = $remainingDays < 0;
        $isNearEnd = $remainingDays >= 0 && $remainingDays <= 14;

        if ($isExpired) {
            $badgeClass = 'bg-danger bg-opacity-10 text-danger border border-danger-subtle';
            $badgeLabel = 'Waktu Berakhir';
        } elseif ($isNearEnd) {
            $badgeClass = 'bg-warning bg-opacity-20 text-dark border border-warning-subtle';
            $badgeLabel = "Sisa {$remainingDays} Hari";
        } else {
            $badgeClass = 'bg-success bg-opacity-10 text-success border border-success-subtle';
            $badgeLabel = "Bulan ke-{$monthsPassed} (Sisa {$remainingDays} Hari)";
        }

        return [
            'start_date_formatted' => $start->translatedFormat('d M Y'),
            'end_date_formatted' => $end->translatedFormat('d M Y'),
            'total_months' => $totalMonths,
            'months_passed' => $monthsPassed,
            'remaining_days' => $remainingDays,
            'is_expired' => $isExpired,
            'badge_class' => $badgeClass,
            'badge_label' => $badgeLabel,
        ];
    }

    /**
     * Menghitung status kepatuhan telur berjalan berdasarkan hari yang telah berlalu
     * Standar: 2 butir telur per hari untuk setiap sasaran dampingan (balita/bumil)
     */
    public function getEggComplianceStatusAttribute(): array
    {
        $start = $this->effective_start_date->copy()->startOfDay();
        $end = $this->effective_end_date->copy()->startOfDay();
        $today = now()->startOfDay();

        if ($start->isFuture()) {
            $daysElapsed = 0;
        } else {
            // Hari berjalan dihitung sejak hari pertama (inklusif)
            $evalDate = $today->gt($end) ? $end : $today;
            $daysElapsed = $evalDate->lt($start)
                ? 0
                : max(0, (int) $start->diffInDays($evalDate, false) + 1);
        }

        $targetCount = max(1, $this->items->count());
        $dailyRate = 2 * $targetCount;
        $expectedEggs = $daysElapsed * $dailyRate;
        $actualEggs = (int) $this->eggDistributions->sum('quantity_given');
        $deficit = max(0, $expectedEggs - $actualEggs);

        return [
            'days_elapsed' => $daysElapsed,
            'target_count' => $targetCount,
            'daily_rate' => $dailyRate,
            'expected_eggs' => $expectedEggs,
            'actual_eggs' => $actualEggs,
            'deficit' => $deficit,
            'is_deficit' => $deficit > 0 && $daysElapsed > 0,
        ];
    }

    public function asnProfile(): BelongsTo
    {
        return $this->belongsTo(AsnProfile::class);
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(AssignmentItem::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function eggDistributions(): HasMany
    {
        return $this->hasMany(EggDistribution::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function activeAlerts(): HasMany
    {
        return $this->hasMany(Alert::class)->where('is_resolved', false);
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class);
    }

    public function checklistAssessments(): HasMany
    {
        return $this->hasMany(ChecklistAssessment::class);
    }
}
