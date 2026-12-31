<?php

namespace App\Services;

use App\Models\AsnProfile;
use App\Models\Family;
use App\Models\Assignment;
use App\Models\AssignmentItem;
use App\Models\Child;
use App\Models\PregnantMother;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class QuotaAllocationService
{
    /**
     * Algoritma Rekomendasi Alokasi Berbasis Kedekatan Wilayah Domisili (Geographic Proximity)
     * Prioritas:
     * 1. Sama Desa / Kelurahan (Score 100)
     * 2. Sama Kecamatan (Score 75)
     * 3. Sama Kabupaten / Kota (Score 50)
     */
    public static function getRecommendedFamiliesForAsn(AsnProfile $asn, int $limit = 20): Collection
    {
        // Ambil ID keluarga yang sudah memiliki pendampingan aktif
        $assignedFamilyIds = Assignment::where('status', 'active')->pluck('family_id');

        // Optimasi query: Jika ASN sudah punya sub_district_id atau district_id, prioritaskan query di wilayah tersebut
        $query = Family::whereNotIn('id', $assignedFamilyIds)
            ->with(['village.subDistrict.district', 'members.child', 'members.pregnantMother']);

        if ($asn->village_id) {
            $subId = $asn->sub_district_id;
            $candidates = (clone $query)->whereHas('village', function ($v) use ($subId) {
                if ($subId) $v->where('sub_district_id', $subId);
            })->limit(200)->get();

            if ($candidates->count() < $limit && $asn->district_id) {
                $distId = $asn->district_id;
                $candidates = (clone $query)->whereHas('village.subDistrict', function ($sd) use ($distId) {
                    $sd->where('district_id', $distId);
                })->limit(300)->get();
            }
        } elseif ($asn->sub_district_id) {
            $subId = $asn->sub_district_id;
            $candidates = (clone $query)->whereHas('village', function ($v) use ($subId) {
                $v->where('sub_district_id', $subId);
            })->limit(200)->get();
        } elseif ($asn->district_id) {
            $distId = $asn->district_id;
            $candidates = (clone $query)->whereHas('village.subDistrict', function ($sd) use ($distId) {
                $sd->where('district_id', $distId);
            })->limit(200)->get();
        } else {
            $candidates = $query->limit(100)->get();
        }

        // Hitung skor kecocokan geografis
        $scoredFamilies = $candidates->map(function ($family) use ($asn) {
            $score = 0;
            $matchLevel = 'Lainnya';

            $villageMatch = $asn->village_id && $family->village_id == $asn->village_id;
            $subDistrictMatch = $asn->sub_district_id && $family->village?->sub_district_id == $asn->sub_district_id;
            $districtMatch = $asn->district_id && $family->village?->subDistrict?->district_id == $asn->district_id;

            if ($villageMatch) {
                $score = 100;
                $matchLevel = 'Satu Desa / Kelurahan (' . ($family->village->name ?? '') . ')';
            } elseif ($subDistrictMatch) {
                $score = 75;
                $matchLevel = 'Satu Kecamatan (' . ($family->village?->subDistrict?->name ?? '') . ')';
            } elseif ($districtMatch) {
                $score = 50;
                $matchLevel = 'Satu Kabupaten / Kota (' . ($family->village?->subDistrict?->district?->name ?? '') . ')';
            }

            // Tambahkan bobot jika keluarga memiliki kasus berisiko tinggi
            $hasHighRisk = false;
            foreach ($family->members as $member) {
                if ($member->child && ($member->child->overall_risk_level === 'high' || $member->child->latest_underweight_status === 'indikasi_underweight')) {
                    $hasHighRisk = true;
                    $score += 15;
                }
                if ($member->pregnantMother && ($member->pregnantMother->is_kek_indicator || $member->pregnantMother->is_anemia_indicator)) {
                    $hasHighRisk = true;
                    $score += 15;
                }
            }

            $family->proximity_score = $score;
            $family->match_level = $matchLevel;
            $family->has_high_risk = $hasHighRisk;

            return $family;
        });

        // Urutkan dari skor kecocokan tertinggi
        return $scoredFamilies->sortByDesc('proximity_score')->take($limit)->values();
    }

    /**
     * Auto-Assign Sasaran ke ASN Berdasarkan Kuota & Kedekatan Wilayah Sesuai Komposisi
     */
    public static function autoAssignByProximity(AsnProfile $asn, ?int $assignedBy = null): array
    {
        $rules = $asn->getQuotaRules();
        $currentActiveCount = $asn->activeAssignments()->count();
        $needed = max(0, $rules['total'] - $currentActiveCount);

        if ($needed <= 0) {
            return ['status' => false, 'message' => "Kuota pendampingan ASN ini sudah terpenuhi ({$currentActiveCount}/{$rules['total']} sasaran untuk jabatan {$rules['label']})."];
        }

        $candidates = self::getRecommendedFamiliesForAsn($asn, $needed * 3);

        if ($candidates->isEmpty()) {
            return ['status' => false, 'message' => 'Tidak ditemukan sasaran yang belum memiliki pendamping di sekitar wilayah Anda.'];
        }

        return DB::transaction(function () use ($asn, $assignedBy, $rules, $candidates, $needed) {
            $lockedAsn = AsnProfile::whereKey($asn->id)->lockForUpdate()->firstOrFail();
            $currentActiveCount = $lockedAsn->activeAssignments()->count();
            $remaining = max(0, $rules['total'] - $currentActiveCount);
            if ($remaining <= 0) {
                return ['status' => false, 'message' => "Kuota pendampingan ASN ini sudah terpenuhi ({$currentActiveCount}/{$rules['total']} sasaran untuk jabatan {$rules['label']})."];
            }

            $assigned = [];
            $currentGizi = $lockedAsn->getActiveGiziKurangCount();
            $currentBumil = $lockedAsn->getActiveBumilKekCount();

            foreach ($candidates as $family) {
                if (count($assigned) >= $remaining) break;

                $hasChild = false;
                $hasBumil = false;
                $child = null;
                $bumil = null;

                foreach ($family->members as $m) {
                    if ($m->child && ($m->child->status ?? 'active') === 'active' && !$child) {
                        $child = $m->child;
                        $hasChild = true;
                    }
                    if ($m->pregnantMother && !$bumil) {
                        $bumil = $m->pregnantMother;
                        $hasBumil = true;
                    }
                }

                // Periksa kesesuaian dengan aturan kuota komposisi
                $canAddChild = $hasChild && ($rules['type'] === 'flexible' || $currentGizi < $rules['gizi_kurang']);
                $canAddBumil = $hasBumil && ($rules['type'] === 'flexible' || $currentBumil < $rules['bumil_kek']);

                if (!$canAddChild && !$canAddBumil) {
                    continue;
                }

                $assignment = Assignment::create([
                    'asn_profile_id' => $lockedAsn->id,
                    'family_id' => $family->id,
                    'start_date' => now()->toDateString(),
                    'status' => 'active',
                    'assigned_by' => $assignedBy,
                    'notes' => 'Alokasi otomatis kedekatan domisili: ' . $family->match_level,
                ]);

                if ($canAddChild && $child) {
                    AssignmentItem::create([
                        'assignment_id' => $assignment->id,
                        'target_type' => 'child',
                        'child_id' => $child->id,
                    ]);
                    $currentGizi++;
                } elseif ($canAddBumil && $bumil) {
                    AssignmentItem::create([
                        'assignment_id' => $assignment->id,
                        'target_type' => 'pregnant_mother',
                        'pregnant_mother_id' => $bumil->id,
                    ]);
                    $currentBumil++;
                }

                $assigned[] = $family->head_of_family_name;
            }

            if (empty($assigned)) {
                return ['status' => false, 'message' => 'Tidak ada sasaran yang cocok dengan sisa komposisi kuota Anda di wilayah terdekat saat ini.'];
            }

            return [
                'status' => true,
                'count' => count($assigned),
                'message' => count($assigned) . " sasaran di wilayah terdekat berhasil dialokasikan kepada {$lockedAsn->name} sesuai komposisi kuota {$rules['label']}.",
                'families' => $assigned,
            ];
        });
    }
}
