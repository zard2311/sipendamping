<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Assignment;
use App\Models\AssignmentItem;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Child;
use App\Models\PregnantMother;
use App\Models\FollowUp;
use App\Models\AsnProfile;
use App\Models\Village;
use App\Models\District;
use App\Models\SubDistrict;
use App\Models\ChecklistAssessment;
use App\Models\EggDistribution;
use App\Models\Opd;
use App\Services\EarlyWarningService;
use App\Services\AuditLogService;
use App\Services\ExcelImportService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TargetAndInterventionController extends Controller
{
    /**
     * Halaman Data Sasaran (Poin 4 Rapat: 2 Tab Pilihan Ibu Hamil KEK & Balita Gizi Kurang)
     */
    public function dataSasaranIndex(Request $request)
    {
        $tab = $request->query('tab', 'gizi_kurang'); // 'gizi_kurang' or 'bumil_kek'
        $search = $request->query('q');
        $statusFilter = $request->query('status'); // 'assigned', 'unassigned', or all
        $districtFilter = $request->query('district_id');
        $subDistrictFilter = $request->query('sub_district_id');
        $ageFilter = $request->query('age_filter'); // 'all', 'under_5', 'over_5', 'baduta'
        $targetStatusFilter = $request->query('target_status', 'active'); // 'all', 'active', 'excluded'

        $user = Auth::user();
        $selectedAsn = $user->asnProfile ?? null;

        // Kunci wilayah kerja jika login sebagai Puskesmas (tidak bisa melihat di luar wilayah kerja)
        if ($user->isPuskesmas()) {
            $districtFilter = $user->district_id;
            $subDistrictFilter = $user->sub_district_id;
        }

        $cutoff5Years = now()->subMonths(60)->toDateString();
        $cutoff2Years = now()->subMonths(24)->toDateString();

        $children = collect();
        $pregnantMothers = collect();

        if ($tab === 'gizi_kurang') {
            $query = Child::with([
                'member.family.village.subDistrict.district',
                'activeAssignmentItem.assignment.asnProfile.opd',
                'activeAssignmentItem.assignment.asnProfile.user',
                'latestMeasurement',
                'excludedByUser'
            ]);

            if ($user->isPuskesmas()) {
                $this->applyPuskesmasScope($query, $user);
            }

            // Filter Status Sasaran (Aktif / Dikeluarkan / Semua)
            if ($targetStatusFilter === 'active') {
                $query->where('status', 'active');
            } elseif ($targetStatusFilter === 'excluded') {
                $query->whereIn('status', ['over_5_years', 'graduated_age', 'excluded']);
            }

            // Filter Rentang Usia Balita
            if ($ageFilter === 'over_5') {
                $query->whereHas('member', fn($m) => $m->where('birth_date', '<=', $cutoff5Years));
            } elseif ($ageFilter === 'under_5') {
                $query->whereHas('member', fn($m) => $m->where('birth_date', '>', $cutoff5Years));
            } elseif ($ageFilter === 'baduta') {
                $query->whereHas('member', fn($m) => $m->where('birth_date', '>', $cutoff2Years));
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('member', function ($m) use ($search) {
                        $m->where('name', 'like', "%{$search}%")
                          ->orWhere('nik', 'like', "%{$search}%");
                    })->orWhereHas('member.family', function ($f) use ($search) {
                        $f->where('head_of_family_name', 'like', "%{$search}%")
                          ->orWhere('address', 'like', "%{$search}%");
                    });
                });
            }

            if ($districtFilter && !$user->isPuskesmas()) {
                $query->whereHas('member.family.village.subDistrict', function ($sd) use ($districtFilter) {
                    $sd->where('district_id', $districtFilter);
                });
            }

            if ($subDistrictFilter && !$user->isPuskesmas()) {
                $query->whereHas('member.family.village', function ($v) use ($subDistrictFilter) {
                    $v->where('sub_district_id', $subDistrictFilter);
                });
            }

            if ($statusFilter === 'assigned') {
                $query->whereHas('activeAssignmentItem');
            } elseif ($statusFilter === 'unassigned') {
                $query->whereDoesntHave('activeAssignmentItem');
            }

            $children = $query->latest('id')->paginate(15)->withQueryString();
        } else {
            $query = PregnantMother::with([
                'member.family.village.subDistrict.district',
                'activeAssignmentItem.assignment.asnProfile.opd',
                'activeAssignmentItem.assignment.asnProfile.user',
                'latestMonitoring'
            ]);

            if ($user->isPuskesmas()) {
                $this->applyPuskesmasScope($query, $user);
            }

            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->whereHas('member', function ($m) use ($search) {
                        $m->where('name', 'like', "%{$search}%")
                          ->orWhere('nik', 'like', "%{$search}%");
                    })->orWhereHas('member.family', function ($f) use ($search) {
                        $f->where('head_of_family_name', 'like', "%{$search}%")
                          ->orWhere('address', 'like', "%{$search}%");
                    });
                });
            }

            if ($districtFilter && !$user->isPuskesmas()) {
                $query->whereHas('member.family.village.subDistrict', function ($sd) use ($districtFilter) {
                    $sd->where('district_id', $districtFilter);
                });
            }

            if ($subDistrictFilter && !$user->isPuskesmas()) {
                $query->whereHas('member.family.village', function ($v) use ($subDistrictFilter) {
                    $v->where('sub_district_id', $subDistrictFilter);
                });
            }

            if ($statusFilter === 'assigned') {
                $query->whereHas('activeAssignmentItem');
            } elseif ($statusFilter === 'unassigned') {
                $query->whereDoesntHave('activeAssignmentItem');
            }

            $pregnantMothers = $query->latest('id')->paginate(15)->withQueryString();
        }

        // Hitung Deteksi Balita Lewat Usia 5 Tahun (>= 60 Bulan)
        $qOverAge = Child::where('status', 'active')
            ->whereHas('member', fn($m) => $m->where('birth_date', '<=', $cutoff5Years));
        $qActiveChildren = Child::where('status', 'active');
        $qExcludedChildren = Child::whereIn('status', ['over_5_years', 'graduated_age', 'excluded']);

        if ($user->isPuskesmas()) {
            $this->applyPuskesmasScope($qOverAge, $user);
            $this->applyPuskesmasScope($qActiveChildren, $user);
            $this->applyPuskesmasScope($qExcludedChildren, $user);

            $qBalita = Child::query();
            $this->applyPuskesmasScope($qBalita, $user);
            $totalGiziKurang = $qBalita->count();

            $qBumil = PregnantMother::query();
            $this->applyPuskesmasScope($qBumil, $user);
            $totalBumilKek = $qBumil->count();

            $districts = $user->district ? collect([$user->district]) : collect();
            $subDistricts = $user->subDistrict ? collect([$user->subDistrict]) : collect();
        } else {
            $totalGiziKurang = Child::count();
            $totalBumilKek = PregnantMother::count();
            $districts = District::orderBy('name')->get();
            $subDistricts = $districtFilter ? SubDistrict::where('district_id', $districtFilter)->orderBy('name')->get() : collect();
        }

        $overAgeActiveCount = $qOverAge->count();
        $totalActiveChildren = $qActiveChildren->count();
        $totalExcludedChildren = $qExcludedChildren->count();

        return view('targets.index', compact(
            'tab', 'children', 'pregnantMothers', 'totalGiziKurang', 'totalBumilKek',
            'districts', 'subDistricts', 'selectedAsn', 'overAgeActiveCount',
            'totalActiveChildren', 'totalExcludedChildren', 'ageFilter', 'targetStatusFilter'
        ));
    }

    /**
     * Terapkan Filter Wilayah Kerja Khusus Role Puskesmas
     */
    private function applyPuskesmasScope($query, $user)
    {
        $query->whereHas('member.family', function ($f) use ($user) {
            $user->scopePuskesmasFamilyQuery($f);
        });
    }

    /**
     * Upload Tambahan Data Sasaran Menggunakan Excel (Poin 4 Rapat)
     */
    public function uploadExcelSasaran(Request $request, ExcelImportService $excelService)
    {
        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:25600',
            'target_type' => 'required|in:gizi_kurang,bumil_kek',
        ], [
            'excel_file.required' => 'Silakan pilih berkas Excel atau CSV untuk diunggah.',
            'excel_file.mimes' => 'Format berkas harus berupa .xlsx, .xls, atau .csv.',
            'excel_file.max' => 'Ukuran berkas maksimal 25 MB.',
        ]);

        $file = $request->file('excel_file');
        $result = $excelService->importSasaran($file->getRealPath(), $request->target_type);

        if (!$result['status']) {
            return back()->with('error', 'Gagal Impor Excel: ' . ($result['message'] ?? 'Terjadi kesalahan saat memproses data.'));
        }

        return redirect()->route('targets.index', ['tab' => $request->target_type])
            ->with('status', $result['message']);
    }

    /**
     * Keluarkan Sasaran Balita (Single Action)
     */
    public function excludeChildTarget(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:150',
            'notes' => 'nullable|string|max:500',
        ], [
            'reason.required' => 'Pilih atau masukkan alasan pengeluaran sasaran.',
        ]);

        $child = Child::with(['member.family', 'activeAssignmentItem.assignment'])->findOrFail($id);

        $isOverAge = $child->isOverFiveYears() || str_contains(strtolower($request->reason), '5 tahun') || str_contains(strtolower($request->reason), 'lewat usia');
        $newStatus = $isOverAge ? 'over_5_years' : 'excluded';

        $oldValues = $child->only(['status', 'exclusion_reason', 'exclusion_notes', 'excluded_at', 'excluded_by']);

        $child->update([
            'status' => $newStatus,
            'exclusion_reason' => $request->reason,
            'exclusion_notes' => $request->notes,
            'excluded_at' => now(),
            'excluded_by' => Auth::id(),
        ]);

        // Jika balita sedang didampingi ASN, lepaskan item penugasan
        if ($child->activeAssignmentItem) {
            $assignment = $child->activeAssignmentItem->assignment;
            $child->activeAssignmentItem->delete();
            if ($assignment && $assignment->items()->count() === 0) {
                $assignment->update([
                    'status' => 'completed',
                    'notes' => ($assignment->notes ? $assignment->notes . " | " : "") . "Sasaran dikeluarkan: " . $request->reason,
                ]);
            }
        }

        // Update status keluarga jika seluruh sasaran telah dikeluarkan
        $family = $child->member?->family;
        if ($family) {
            $hasOtherActiveChild = $family->members()->whereHas('child', fn($q) => $q->where('status', 'active'))->exists();
            $hasPregnantMother = $family->members()->whereHas('pregnantMother')->exists();
            if (!$hasOtherActiveChild && !$hasPregnantMother) {
                $family->update([
                    'validation_status' => 'invalid',
                    'validation_reason' => 'Semua sasaran balita telah dikeluarkan: ' . $request->reason,
                ]);
            }
        }

        AuditLogService::log(
            'child_target_excluded',
            $child,
            $oldValues,
            $child->only(['status', 'exclusion_reason', 'exclusion_notes', 'excluded_at', 'excluded_by'])
        );

        $childName = $child->member?->name ?? 'Balita';
        return back()->with('status', "Sasaran balita {$childName} berhasil dikeluarkan dari sasaran aktif.");
    }

    /**
     * Pulihkan Sasaran Balita ke Aktif (Restore)
     */
    public function restoreChildTarget(Request $request, $id)
    {
        $child = Child::with('member.family')->findOrFail($id);

        $oldValues = $child->only(['status', 'exclusion_reason', 'exclusion_notes', 'excluded_at', 'excluded_by']);

        $child->update([
            'status' => 'active',
            'exclusion_reason' => null,
            'exclusion_notes' => null,
            'excluded_at' => null,
            'excluded_by' => null,
        ]);

        $family = $child->member?->family;
        if ($family && $family->validation_status === 'invalid') {
            $family->update([
                'validation_status' => 'valid',
                'validation_reason' => null,
            ]);
        }

        AuditLogService::log(
            'child_target_restored',
            $child,
            $oldValues,
            $child->only(['status', 'exclusion_reason', 'exclusion_notes', 'excluded_at', 'excluded_by'])
        );

        $childName = $child->member?->name ?? 'Balita';
        return back()->with('status', "Sasaran balita {$childName} berhasil dipulihkan kembali ke sasaran aktif.");
    }

    /**
     * Keluarkan Seluruh Balita yang Telah Berusia di Atas 5 Tahun (Bulk Action)
     */
    public function bulkExcludeOverAgeChildren(Request $request)
    {
        $user = Auth::user();
        $cutoff5Years = now()->subMonths(60)->toDateString();

        $query = Child::where('status', 'active')
            ->whereHas('member', fn($m) => $m->where('birth_date', '<=', $cutoff5Years))
            ->with(['member.family', 'activeAssignmentItem.assignment']);

        if ($user->isPuskesmas()) {
            $this->applyPuskesmasScope($query, $user);
        }

        $overAgeChildren = $query->get();
        $count = $overAgeChildren->count();

        if ($count === 0) {
            return back()->with('info', 'Tidak ada balita aktif yang berusia di atas 5 tahun (≥ 60 bulan).');
        }

        DB::transaction(function () use ($overAgeChildren, $user) {
            $now = now();
            $familyIds = [];

            foreach ($overAgeChildren as $child) {
                $child->update([
                    'status' => 'over_5_years',
                    'exclusion_reason' => 'Telah melewati batas usia balita 5 tahun (≥ 60 bulan)',
                    'exclusion_notes' => 'Dikeluarkan secara massal melalui fitur deteksi sasaran balita > 5 tahun',
                    'excluded_at' => $now,
                    'excluded_by' => $user->id,
                ]);

                if ($child->activeAssignmentItem) {
                    $assignment = $child->activeAssignmentItem->assignment;
                    $child->activeAssignmentItem->delete();
                    if ($assignment && $assignment->items()->count() === 0) {
                        $assignment->update([
                            'status' => 'completed',
                            'notes' => ($assignment->notes ? $assignment->notes . " | " : "") . "Sasaran lewat usia 5 tahun",
                        ]);
                    }
                }

                if ($child->member && $child->member->family_id) {
                    $familyIds[$child->member->family_id] = true;
                }
            }

            if (!empty($familyIds)) {
                $families = Family::whereIn('id', array_keys($familyIds))->get();
                foreach ($families as $family) {
                    $hasOtherActiveChild = $family->members()->whereHas('child', fn($q) => $q->where('status', 'active'))->exists();
                    $hasPregnantMother = $family->members()->whereHas('pregnantMother')->exists();
                    if (!$hasOtherActiveChild && !$hasPregnantMother) {
                        $family->update([
                            'validation_status' => 'invalid',
                            'validation_reason' => 'Semua sasaran balita telah melewati usia 5 tahun',
                        ]);
                    }
                }
            }

            AuditLogService::log('bulk_exclude_over_age_children', null, null, [
                'total_excluded' => $overAgeChildren->count(),
                'excluded_by' => $user->name,
            ]);
        });

        return back()->with('status', "Berhasil mengeluarkan {$count} balita yang telah melewati batas usia 5 tahun (≥ 60 bulan) dari sasaran aktif.");
    }

    /**
     * Halaman Peran ASN Pendamping (Poin 1 Rapat: Sebelumnya Skrining & Rencana)
     */
    public function skriningIndex(Request $request)
    {
        $user = Auth::user();
        $query = Assignment::where('status', 'active')
            ->with([
                'family.village.subDistrict.district', 
                'asnProfile.opd', 
                'items.child.member', 
                'items.pregnantMother.member', 
                'followUps',
                'eggDistributions',
                'visits',
                'checklistAssessments'
            ]);

        if ($user->isPimpinan() || $user->isJpt()) {
            $userOpdId = $user->asnProfile?->opd_id;
            if ($userOpdId) {
                $query->whereHas('asnProfile', function ($ap) use ($userOpdId) {
                    $ap->where('opd_id', $userOpdId);
                });
            }
        } elseif ($user->isAsnPendamping() && $user->asnProfile) {
            $query->where('asn_profile_id', $user->asnProfile->id);
        }

        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->whereHas('asnProfile', function ($ap) use ($search) {
                    $ap->where('name', 'like', "%{$search}%")
                      ->orWhere('nip', 'like', "%{$search}%");
                })->orWhereHas('family', function ($f) use ($search) {
                    $f->where('head_of_family_name', 'like', "%{$search}%")
                      ->orWhere('address', 'like', "%{$search}%");
                });
            });
        }

        $assignments = $query->latest()->paginate(15);

        return view('interventions.screening', compact('assignments'));
    }

    /**
     * Proses Rencana Intervensi Peran ASN Pendamping
     */
    public function generateInterventionPlan(Request $request)
    {
        $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
        ]);

        $assignment = Assignment::findOrFail($request->assignment_id);

        $screeningData = [
            'is_bumil' => $request->boolean('is_bumil'),
            'anemia' => $request->boolean('anemia'),
            'kek' => $request->boolean('kek'),
            'anc' => $request->boolean('anc'),
            'akses' => $request->boolean('akses'),
            
            'is_child' => $request->boolean('is_child'),
            'stunting' => $request->boolean('stunting'),
            'wasting' => $request->boolean('wasting'),
            'bb_tidak_naik' => $request->boolean('bb_tidak_naik'),
            'sakit' => $request->boolean('sakit'),

            'faktor_sosial' => $request->faktor_sosial,
        ];

        EarlyWarningService::generateComprehensivePlan($assignment, $screeningData, Auth::id());

        AuditLogService::log('updated', $assignment, null, ['screening_performed' => true]);

        return redirect()->route('interventions.screening')->with('status', 'Rencana peran pendampingan berhasil diperbarui.');
    }

    /**
     * Halaman Rekap Pemberian PMT & Telur oleh ASN (Poin 1 Rapat: Sebelumnya Monitoring Intervensi)
     * Dilengkapi Search NIP, Dinas / Unit Kerja, Nama Sasaran, Alamat Sasaran serta Daftar Tilik.
     */
    public function monitoringIntervensiIndex(Request $request)
    {
        $query = Assignment::where('status', 'active')->with([
            'asnProfile.opd', 
            'asnProfile.unitKerja', 
            'family.village.subDistrict.district',
            'items.child.member',
            'items.pregnantMother.member',
            'eggDistributions',
            'visits',
            'checklistAssessments'
        ]);

        $user = Auth::user();
        if ($user->isPimpinan() || $user->isJpt()) {
            // Kepala Dinas / Pimpinan OPD: memantau seluruh ASN di lingkup dinasnya
            $userOpdId = $user->asnProfile?->opd_id;
            if ($userOpdId) {
                $query->whereHas('asnProfile', function ($ap) use ($userOpdId) {
                    $ap->where('opd_id', $userOpdId);
                });
            }
        } elseif ($user->isAsnPendamping() && $user->asnProfile) {
            $query->where('asn_profile_id', $user->asnProfile->id);
        }

        if ($user->isPuskesmas()) {
            $query->whereHas('family', function ($f) use ($user) {
                $user->scopePuskesmasFamilyQuery($f);
            });
        }

        // 1. Search NIP
        if ($request->filled('search_nip')) {
            $nip = trim($request->search_nip);
            $query->whereHas('asnProfile', function ($ap) use ($nip) {
                $ap->where('nip', 'like', "%{$nip}%");
            });
        }

        // 2. Search Dinas / Unit Kerja
        if ($request->filled('search_dinas')) {
            $dinas = trim($request->search_dinas);
            $query->whereHas('asnProfile', function ($ap) use ($dinas) {
                $ap->whereHas('opd', function ($opd) use ($dinas) {
                    $opd->where('name', 'like', "%{$dinas}%");
                })->orWhereHas('unitKerja', function ($u) use ($dinas) {
                    $u->where('name', 'like', "%{$dinas}%");
                });
            });
        }

        // 3. Search Nama Sasaran
        if ($request->filled('search_sasaran')) {
            $sasaran = trim($request->search_sasaran);
            $query->where(function ($q) use ($sasaran) {
                $q->whereHas('items.child.member', function ($cm) use ($sasaran) {
                    $cm->where('name', 'like', "%{$sasaran}%");
                })->orWhereHas('items.pregnantMother.member', function ($pm) use ($sasaran) {
                    $pm->where('name', 'like', "%{$sasaran}%");
                })->orWhereHas('family', function ($f) use ($sasaran) {
                    $f->where('head_of_family_name', 'like', "%{$sasaran}%");
                });
            });
        }

        // 4. Search Alamat Sasaran
        if ($request->filled('search_alamat')) {
            $alamat = trim($request->search_alamat);
            $query->whereHas('family', function ($f) use ($alamat) {
                $f->where('address', 'like', "%{$alamat}%")
                  ->orWhereHas('village', function ($v) use ($alamat) {
                      $v->where('name', 'like', "%{$alamat}%")
                        ->orWhereHas('subDistrict', function ($sd) use ($alamat) {
                            $sd->where('name', 'like', "%{$alamat}%")
                              ->orWhereHas('district', function ($d) use ($alamat) {
                                  $d->where('name', 'like', "%{$alamat}%");
                              });
                        });
                  });
            });
        }

        $assignments = $query->latest()->paginate(15)->withQueryString();
        $allOpds = Opd::orderBy('name')->get();

        return view('interventions.index', compact('assignments', 'allOpds'));
    }

    /**
     * Simpan Isian Form Daftar Tilik Pemantauan Pendampingan ASN (Poin 1 Rapat)
     * Mengadopsi 28 butir instrumen baku Balita Gizi Kurang & Bumil KEK
     */
    public function storeChecklistAssessment(Request $request)
    {
        $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
            'assessment_date' => 'required|date',
            'answers' => 'nullable|array',
            'temuan_utama' => 'nullable|string',
            'tindak_lanjut' => 'nullable|string',
            'jadwal_berikutnya' => 'nullable|date',
        ]);

        $assignment = Assignment::with(['asnProfile', 'items'])->findOrFail($request->assignment_id);

        $targetItem = $assignment->items->first();
        $targetType = $targetItem?->target_type ?? 'child';
        $targetId = $targetItem?->child_id ?? ($targetItem?->pregnant_mother_id ?? 0);

        $assessmentId = $request->input('assessment_id');
        $assessmentDate = $request->input('assessment_date');

        $assessment = null;
        if ($assessmentId) {
            $assessment = ChecklistAssessment::where('id', $assessmentId)
                ->where('assignment_id', $assignment->id)
                ->first();
        }

        if (!$assessment) {
            // Cek apakah sudah pernah ada skrining di tanggal yang persis sama untuk sasaran ini
            $assessment = ChecklistAssessment::where('assignment_id', $assignment->id)
                ->where('assessment_date', $assessmentDate)
                ->first();
        }

        $payload = [
            'assignment_id' => $assignment->id,
            'asn_profile_id' => $assignment->asn_profile_id,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'assessment_date' => $assessmentDate,
            'answers' => $request->input('answers', []),
            'rekapitulasi' => [
                'bb_awal' => $request->input('rekap_bb_awal'),
                'bb_akhir' => $request->input('rekap_bb_akhir'),
                'tb_awal' => $request->input('rekap_tb_awal'),
                'tb_akhir' => $request->input('rekap_tb_akhir'),
                'lila_awal' => $request->input('rekap_lila_awal'),
                'lila_akhir' => $request->input('rekap_lila_akhir'),
                'status_gizi' => $request->input('rekap_status_gizi'),
                'kepatuhan_konsumsi' => $request->input('rekap_kepatuhan_konsumsi'),
                'kendala_utama_keluarga' => $request->input('kendala_utama_keluarga'),
                'usia_kehamilan' => $request->input('usia_kehamilan'),
                'kontak_faskes' => $request->input('kontak_faskes'),
                'kunjungan_ke' => $request->input('kunjungan_ke'),
                'bantuan_koordinasi' => $request->input('bantuan_koordinasi'),
            ],
            'temuan_utama' => $request->input('temuan_utama') ?: $request->input('kendala_ibu'),
            'kendala_options' => $request->input('kendala_options', []),
            'kendala_lainnya' => $request->input('kendala_lainnya'),
            'tindak_lanjut' => $request->input('tindak_lanjut'),
            'pihak_terlibat' => $request->input('pihak_terlibat', []),
            'pihak_lainnya' => $request->input('pihak_lainnya'),
            'jadwal_berikutnya' => $request->input('jadwal_berikutnya'),
            'created_by' => Auth::id(),
        ];

        if ($assessment) {
            $assessment->update($payload);
        } else {
            $assessment = ChecklistAssessment::create($payload);
        }

        return back()->with('status', 'Daftar Tilik Pemantauan Pendampingan ASN berhasil disimpan!');
    }

    /**
     * Ambil Detail Daftar Tilik (JSON)
     */
    public function showChecklistAssessment($id)
    {
        $checklist = ChecklistAssessment::with(['assignment.family.village', 'asnProfile.opd'])->findOrFail($id);
        return response()->json($checklist);
    }
}
