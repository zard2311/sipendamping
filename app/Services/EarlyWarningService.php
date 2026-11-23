<?php

namespace App\Services;

use App\Models\Assignment;
use App\Models\Child;
use App\Models\PregnantMother;
use App\Models\Alert;
use App\Models\FollowUp;
use App\Models\ClinicalReferral;
use Carbon\Carbon;

class EarlyWarningService
{
    /**
     * Otomatis membuat Rencana Intervensi Komprehensif (4 Prinsip Layanan: Skrining, Rujukan, Intervensi, Follow-up)
     */
    public static function generateComprehensivePlan(Assignment $assignment, array $screeningData, int $userId): array
    {
        $createdPlans = [];
        $today = Carbon::now()->toDateString();
        $dueDate = Carbon::now()->addDays(7)->toDateString();

        // 1. Skrining Ibu Hamil
        if (!empty($screeningData['is_bumil'])) {
            if (!empty($screeningData['anemia'])) {
                $createdPlans[] = FollowUp::create([
                    'assignment_id' => $assignment->id,
                    'issue_description' => 'Risiko / Indikasi Anemia Ibu Hamil',
                    'action_plan' => 'Pastikan pemeriksaan kadar Hb, evaluasi kepatuhan konsumsi Tablet Tambah Darah (TTD), konseling gizi seimbang, dan tatalaksana sesuai derajat anemia.',
                    'assigned_to_user_id' => $userId,
                    'due_date' => $dueDate,
                    'status' => 'open',
                ]);
            }

            if (!empty($screeningData['kek'])) {
                $createdPlans[] = FollowUp::create([
                    'assignment_id' => $assignment->id,
                    'issue_description' => 'KEK / Risiko Kurang Energi Kronis',
                    'action_plan' => 'Pemantauan berkala LiLA dan kenaikan berat badan, konseling makanan padat gizi beragam, dan koordinasi intervensi PMT Bumil KEK dengan Puskesmas.',
                    'assigned_to_user_id' => $userId,
                    'due_date' => $dueDate,
                    'status' => 'open',
                ]);
            }

            if (!empty($screeningData['anc'])) {
                $createdPlans[] = FollowUp::create([
                    'assignment_id' => $assignment->id,
                    'issue_description' => 'Kunjungan ANC Belum Lengkap / Risiko Obstetri',
                    'action_plan' => 'Pastikan kepatuhan kunjungan ANC minimal 6x (termasuk 2x USG dokter), skrining faktor risiko kehamilan, dan fasilitasi rujukan bila ada komplikasi.',
                    'assigned_to_user_id' => $userId,
                    'due_date' => $dueDate,
                    'status' => 'open',
                ]);
            }

            if (!empty($screeningData['akses'])) {
                $createdPlans[] = FollowUp::create([
                    'assignment_id' => $assignment->id,
                    'issue_description' => 'Hambatan Akses Layanan Kesehatan & Transportasi',
                    'action_plan' => 'Koordinasi dengan kader Posyandu, pihak Desa/Kelurahan, dan layanan sosial untuk fasilitasi BPJS, transportasi, atau pendampingan adm.',
                    'assigned_to_user_id' => $userId,
                    'due_date' => $dueDate,
                    'status' => 'open',
                ]);
            }
        }

        // 2. Skrining Balita
        if (!empty($screeningData['is_child'])) {
            if (!empty($screeningData['stunting'])) {
                $createdPlans[] = FollowUp::create([
                    'assignment_id' => $assignment->id,
                    'issue_description' => 'Gangguan Pertumbuhan Linear / Indikasi Stunting',
                    'action_plan' => 'Validasi antropometri berkala (TB/U), asesmen faktor penyebab, konseling MPASI kaya protein hewani (2 butir telur/hari), dan evaluasi tumbuh kembang.',
                    'assigned_to_user_id' => $userId,
                    'due_date' => $dueDate,
                    'status' => 'open',
                ]);
            }

            if (!empty($screeningData['wasting'])) {
                $createdPlans[] = FollowUp::create([
                    'assignment_id' => $assignment->id,
                    'issue_description' => 'Wasting / Gizi Kurang / Gizi Buruk',
                    'action_plan' => 'Lakukan asesmen klinis dan tatalaksana gizi darurat oleh TPK/Puskesmas; fasilitasi rujukan segera bila ditemukan komplikasi medis.',
                    'assigned_to_user_id' => $userId,
                    'due_date' => $dueDate,
                    'status' => 'open',
                ]);
            }

            if (!empty($screeningData['bb_tidak_naik'])) {
                $createdPlans[] = FollowUp::create([
                    'assignment_id' => $assignment->id,
                    'issue_description' => 'Weight Faltering / Berat Badan Tidak Naik 2x Berturut-turut',
                    'action_plan' => 'Tingkatkan frekuensi pemantauan KMS digital, evaluasi asupan kalori & riwayat infeksi, dan susun intervensi PMT pemulihan individual.',
                    'assigned_to_user_id' => $userId,
                    'due_date' => $dueDate,
                    'status' => 'open',
                ]);
            }

            if (!empty($screeningData['sakit'])) {
                $createdPlans[] = FollowUp::create([
                    'assignment_id' => $assignment->id,
                    'issue_description' => 'Penyakit Penyerta / Keluhan Infeksi Berulang (ISPA/Diare)',
                    'action_plan' => 'Pemeriksaan tatalaksana infeksi di Puskesmas, evaluasi sanitasi air bersih keluarga, dan pemantauan respons terapi.',
                    'assigned_to_user_id' => $userId,
                    'due_date' => $dueDate,
                    'status' => 'open',
                ]);
            }
        }

        // 3. Faktor Sosial / Lingkungan
        if (!empty($screeningData['faktor_sosial'])) {
            $createdPlans[] = FollowUp::create([
                'assignment_id' => $assignment->id,
                'issue_description' => 'Faktor Determinan Sosial, Ekonomi & Sanitasi Keluarga',
                'action_plan' => 'Asesmen ketahanan pangan keluarga, sanitasi jamban sehat & air bersih; koordinasikan dengan program bansos/lintas sektor OPD terkait.',
                'assigned_to_user_id' => $userId,
                'due_date' => Carbon::now()->addDays(14)->toDateString(),
                'status' => 'open',
                'completion_notes' => 'Catatan Sosial: ' . $screeningData['faktor_sosial'],
            ]);
        }

        return $createdPlans;
    }
}
