<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\AsnProfile;
use App\Models\Assignment;
use App\Models\AssignmentItem;
use App\Models\Family;
use App\Models\Child;
use App\Models\PregnantMother;
use App\Models\Opd;
use App\Models\Jabatan;
use App\Models\District;
use App\Models\SubDistrict;
use App\Models\Village;
use App\Models\FamilyMember;
use App\Models\AuditLog;
use App\Services\QuotaAllocationService;
use App\Services\AuditLogService;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Pagination\LengthAwarePaginator;

class AllocationController extends Controller
{
    /**
     * Halaman Manajemen Alokasi & Rekap ASN yang Sudah Memilih Sasaran
     * Sesuai Poin 2: Alokasi wilayah domisili diisi daftar ASN yang sudah memilih data sasaran,
     * dan dapat dicari berdasarkan NIP, Dinas / Unit Kerja, Nama Sasaran, Alamat Sasaran.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $isLeader = ($user->isPimpinan() || $user->isJpt()) && $user->asnProfile?->opd_id;
        $leaderOpdId = $isLeader ? $user->asnProfile->opd_id : null;
        $leaderOpd = $isLeader ? $user->asnProfile->opd : null;
        $leaderOpdName = $leaderOpd?->name ?? 'Dinas / OPD';

        // 1. Query Rekap ASN yang SUDAH Memilih Sasaran Dampingan (dengan Search NIP, Dinas, Sasaran, Alamat)
        $asnPickedQuery = AsnProfile::with([
            'user', 'opd', 'unitKerja', 'jabatan',
            'activeAssignments.family.village.subDistrict.district',
            'activeAssignments.items.child.member',
            'activeAssignments.items.pregnantMother.member',
            'activeAssignments.eggDistributions'
        ])->whereHas('activeAssignments');

        // Filter Dinas jika Kepala Dinas / Pimpinan OPD (BKD, Dinkes, dll.)
        if ($isLeader) {
            $asnPickedQuery->where('opd_id', $leaderOpdId);
        }

        // Filter NIP
        if ($request->filled('search_nip')) {
            $nip = trim($request->search_nip);
            $asnPickedQuery->where('nip', 'like', "%{$nip}%");
        }

        // Filter Nama ASN
        if ($request->filled('search_asn')) {
            $name = trim($request->search_asn);
            $asnPickedQuery->where('name', 'like', "%{$name}%");
        }

        // Filter Dinas / Badan / Biro (dropdown terstruktur)
        if ($request->filled('opd_filter')) {
            $opdFilter = trim((string) $request->input('opd_filter'));
            if (str_starts_with($opdFilter, 'opd:')) {
                $asnPickedQuery->where('opd_id', (int) substr($opdFilter, 4));
            } elseif (str_starts_with($opdFilter, 'biro:')) {
                $asnPickedQuery->where('unit_kerja_id', (int) substr($opdFilter, 5));
            }
        } elseif ($request->filled('search_opd')) {
            $opdSearch = trim($request->search_opd);
            $asnPickedQuery->where(function ($q) use ($opdSearch) {
                $q->whereHas('opd', function ($opd) use ($opdSearch) {
                    $opd->where('name', 'like', "%{$opdSearch}%");
                })->orWhereHas('unitKerja', function ($u) use ($opdSearch) {
                    $u->where('name', 'like', "%{$opdSearch}%");
                });
            });
        }

        // Filter Nama Sasaran (Balita atau Bumil)
        if ($request->filled('search_sasaran')) {
            $sasaranSearch = trim($request->search_sasaran);
            $asnPickedQuery->whereHas('activeAssignments.items', function ($itemQ) use ($sasaranSearch) {
                $itemQ->whereHas('child.member', function ($cm) use ($sasaranSearch) {
                    $cm->where('name', 'like', "%{$sasaranSearch}%");
                })->orWhereHas('pregnantMother.member', function ($pm) use ($sasaranSearch) {
                    $pm->where('name', 'like', "%{$sasaranSearch}%");
                })->orWhereHas('assignment.family', function ($f) use ($sasaranSearch) {
                    $f->where('head_of_family_name', 'like', "%{$sasaranSearch}%");
                });
            });
        }

        // Filter Alamat Sasaran (Desa/Kec/Kab/Alamat)
        if ($request->filled('search_alamat')) {
            $alamatSearch = trim($request->search_alamat);
            $asnPickedQuery->whereHas('activeAssignments.family', function ($f) use ($alamatSearch) {
                $f->where('address', 'like', "%{$alamatSearch}%")
                  ->orWhereHas('village', function ($v) use ($alamatSearch) {
                      $v->where('name', 'like', "%{$alamatSearch}%")
                        ->orWhereHas('subDistrict', function ($sd) use ($alamatSearch) {
                            $sd->where('name', 'like', "%{$alamatSearch}%")
                              ->orWhereHas('district', function ($d) use ($alamatSearch) {
                                  $d->where('name', 'like', "%{$alamatSearch}%");
                              });
                        });
                  });
            });
        }

        // 2. Query Rekap ASN yang BELUM Memilih Sasaran Dampingan
        $asnUnassignedQuery = AsnProfile::with([
            'user', 'opd', 'unitKerja', 'jabatan', 'district', 'subDistrict', 'village'
        ])->whereDoesntHave('activeAssignments');

        // Filter Dinas jika Kepala Dinas / Pimpinan OPD
        if ($isLeader) {
            $asnUnassignedQuery->where('opd_id', $leaderOpdId);
        }

        // Filter NIP (Unassigned)
        if ($request->filled('unassigned_nip')) {
            $nip = trim($request->unassigned_nip);
            $asnUnassignedQuery->where('nip', 'like', "%{$nip}%");
        }

        // Filter Nama Pegawai (Unassigned)
        if ($request->filled('unassigned_name')) {
            $name = trim($request->unassigned_name);
            $asnUnassignedQuery->where('name', 'like', "%{$name}%");
        }

        // Filter Dinas / Badan / Biro (Unassigned)
        if ($request->filled('unassigned_opd_filter')) {
            $opdFilter = trim((string) $request->input('unassigned_opd_filter'));
            if (str_starts_with($opdFilter, 'opd:')) {
                $asnUnassignedQuery->where('opd_id', (int) substr($opdFilter, 4));
            } elseif (str_starts_with($opdFilter, 'biro:')) {
                $asnUnassignedQuery->where('unit_kerja_id', (int) substr($opdFilter, 5));
            }
        } elseif ($request->filled('unassigned_opd')) {
            $opdSearch = trim($request->unassigned_opd);
            $asnUnassignedQuery->where(function ($q) use ($opdSearch) {
                $q->whereHas('opd', function ($opd) use ($opdSearch) {
                    $opd->where('name', 'like', "%{$opdSearch}%");
                })->orWhereHas('unitKerja', function ($u) use ($opdSearch) {
                    $u->where('name', 'like', "%{$opdSearch}%");
                });
            });
        }

        // Filter Jabatan (Unassigned)
        if ($request->filled('unassigned_jabatan')) {
            $jabatanVal = trim($request->unassigned_jabatan);
            if (is_numeric($jabatanVal)) {
                $asnUnassignedQuery->where('jabatan_id', $jabatanVal);
            } else {
                $asnUnassignedQuery->whereHas('jabatan', function ($j) use ($jabatanVal) {
                    $j->where('code', $jabatanVal)->orWhere('name', 'like', "%{$jabatanVal}%");
                });
            }
        }

        // Filter Domisili (Unassigned)
        if ($request->filled('unassigned_domisili')) {
            $domSearch = trim($request->unassigned_domisili);
            $asnUnassignedQuery->where(function ($q) use ($domSearch) {
                $q->where('domicile_address', 'like', "%{$domSearch}%")
                  ->orWhereHas('district', function ($d) use ($domSearch) {
                      $d->where('name', 'like', "%{$domSearch}%");
                  })
                  ->orWhereHas('subDistrict', function ($sd) use ($domSearch) {
                      $sd->where('name', 'like', "%{$domSearch}%");
                  })
                  ->orWhereHas('village', function ($v) use ($domSearch) {
                      $v->where('name', 'like', "%{$domSearch}%");
                  });
            });
        }

        // Filter Pencarian Sasaran Mandiri (Nama, Alamat, Puskesmas, Kelurahan, Kecamatan, Kab/Kota)
        $searchName = trim($request->query('search_name', ''));
        $searchAddress = trim($request->query('search_address', ''));
        $searchPuskesmas = trim($request->query('search_puskesmas', ''));
        $searchKelurahan = trim($request->query('search_kelurahan', ''));
        $searchKecamatan = trim($request->query('search_kecamatan', ''));
        $searchDistrict = trim($request->query('search_district', ''));
        
        $isSearchingSasaran = ($searchName !== '' || $searchAddress !== '' || $searchPuskesmas !== '' || $searchKelurahan !== '' || $searchKecamatan !== '' || $searchDistrict !== '');

        // Tentukan Tab Aktif
        $activeTab = $request->get('tab');
        if ($user->isAsnPendamping()) {
            $activeTab = 'mandiri';
        } elseif (!$activeTab) {
            if ($isSearchingSasaran || $request->has('sasaran_page')) {
                $activeTab = 'mandiri';
            } elseif ($request->hasAny(['unassigned_page', 'unassigned_nip', 'unassigned_name', 'unassigned_opd', 'unassigned_jabatan', 'unassigned_domisili'])) {
                $activeTab = 'unassigned';
            } elseif ($request->filled('asn_id') || $request->has('tab_mandiri')) {
                $activeTab = 'mandiri';
            } else {
                $activeTab = 'assigned';
            }
        }

        // Hitung Statistik & Daftar ASN (Hanya jika Admin / Pimpinan, karena ASN biasa tidak melihat tab ini)
        if (!$user->isAsnPendamping()) {
            $statsAssignedQuery = AsnProfile::whereHas('activeAssignments');
            $statsUnassignedQuery = AsnProfile::whereDoesntHave('activeAssignments');

            if ($isLeader) {
                $statsAssignedQuery->where('opd_id', $leaderOpdId);
                $statsUnassignedQuery->where('opd_id', $leaderOpdId);
            }

            $totalAssigned = $statsAssignedQuery->count();
            $totalUnassigned = $statsUnassignedQuery->count();
            $totalAsn = $totalAssigned + $totalUnassigned;

            // Jika tab aktif saat ini adalah unassigned, aktifkan bila totalAssigned 0
            if (!$request->filled('tab') && $totalAssigned === 0 && !$isSearchingSasaran) {
                $activeTab = 'unassigned';
            }

            $asnWithAssignments = $asnPickedQuery->paginate(15, ['*'], 'assigned_page')->withQueryString();
            $asnWithoutAssignments = $asnUnassignedQuery->orderBy('name', 'asc')->paginate(15, ['*'], 'unassigned_page')->withQueryString();
        } else {
            $totalAssigned = 0;
            $totalUnassigned = 0;
            $totalAsn = 0;
            $asnWithAssignments = new LengthAwarePaginator([], 0, 15, 1, ['path' => request()->url(), 'pageName' => 'assigned_page']);
            $asnWithoutAssignments = new LengthAwarePaginator([], 0, 15, 1, ['path' => request()->url(), 'pageName' => 'unassigned_page']);
        }

        // Jika login sebagai Kepala Dinas / Pimpinan OPD
        if ($user->isPimpinan() || $user->isJpt()) {
            $asnQuery = AsnProfile::with(['user', 'opd', 'unitKerja', 'jabatan', 'district', 'subDistrict', 'village', 'activeAssignments.items']);
            if ($user->asnProfile?->opd_id) {
                $asnQuery->where('opd_id', $user->asnProfile->opd_id);
            }
            $asnList = $asnQuery->orderBy('name', 'asc')->get();
            $selectedAsnId = $request->asn_id ?? $user->asnProfile?->id ?? $asnList->first()?->id;
            $selectedAsn = $selectedAsnId ? AsnProfile::with(['district', 'subDistrict', 'village', 'jabatan', 'opd', 'unitKerja', 'activeAssignments.family.village.subDistrict.district', 'activeAssignments.items.child.member', 'activeAssignments.items.pregnantMother.member'])->find($selectedAsnId) : null;
        } elseif ($user->isAsnPendamping() && $user->asnProfile) {
            $selectedAsn = $user->asnProfile->load(['district', 'subDistrict', 'village', 'jabatan', 'opd', 'unitKerja', 'activeAssignments.family.village.subDistrict.district', 'activeAssignments.items.child.member', 'activeAssignments.items.pregnantMother.member']);
            $asnList = collect([$selectedAsn]);
        } else {
            $asnList = AsnProfile::with(['user', 'opd', 'unitKerja', 'jabatan', 'district', 'subDistrict', 'village', 'activeAssignments.items'])
                ->orderBy('name', 'asc')
                ->limit(200)
                ->get();
            $selectedAsnId = $request->asn_id ?? $asnList->first()?->id;
            $selectedAsn = $selectedAsnId ? AsnProfile::with(['district', 'subDistrict', 'village', 'jabatan', 'opd', 'unitKerja', 'activeAssignments.family.village.subDistrict.district', 'activeAssignments.items.child.member', 'activeAssignments.items.pregnantMother.member'])->find($selectedAsnId) : null;
        }

        $allDistricts = District::orderBy('name', 'asc')->get();

        // 3. Ambil Sasaran: Menampilkan calon sasaran jika di tab mandiri atau user adalah ASN pendamping
        if ($user->isAsnPendamping() || $activeTab === 'mandiri' || $isSearchingSasaran) {
            $assignedFamilyIds = Assignment::where('status', 'active')->pluck('family_id');

            $sasaranQuery = Family::whereNotIn('families.id', $assignedFamilyIds)
                ->where(function ($q) {
                    $q->whereNull('families.validation_status')
                      ->orWhere('families.validation_status', '!=', 'invalid');
                })
                ->where(function ($q) {
                    $q->whereHas('members.child', function ($cq) {
                        $cq->where('status', 'active');
                    })->orWhereHas('members.pregnantMother');
                })
                ->with(['village.subDistrict.district', 'members.child', 'members.pregnantMother']);

        if ($isSearchingSasaran) {
            if ($searchName !== '') {
                $memberFamilyIds = FamilyMember::where('name', 'like', "%{$searchName}%")->pluck('family_id');
                $sasaranQuery->where(function ($q) use ($searchName, $memberFamilyIds) {
                    $q->where('families.head_of_family_name', 'like', "%{$searchName}%");
                    if ($memberFamilyIds->isNotEmpty()) {
                        $q->orWhereIn('families.id', $memberFamilyIds);
                    }
                });
            }

            if ($searchAddress !== '') {
                $sasaranQuery->where('families.address', 'like', "%{$searchAddress}%");
            }

            if ($searchPuskesmas !== '') {
                $sasaranQuery->where('families.address', 'like', "%{$searchPuskesmas}%");
            }

            if ($searchKelurahan !== '') {
                if (is_numeric($searchKelurahan)) {
                    $sasaranQuery->where('families.village_id', (int) $searchKelurahan);
                } else {
                    $kelVillageIds = Village::where('name', 'like', "%{$searchKelurahan}%")->pluck('id');
                    $sasaranQuery->whereIn('families.village_id', $kelVillageIds);
                }
            }

            if ($searchKecamatan !== '') {
                if (is_numeric($searchKecamatan)) {
                    $kecVillageIds = Village::where('sub_district_id', (int) $searchKecamatan)->pluck('id');
                    $sasaranQuery->whereIn('families.village_id', $kecVillageIds);
                } else {
                    $kecSubIds = SubDistrict::where('name', 'like', "%{$searchKecamatan}%")->pluck('id');
                    $kecVillageIds = Village::whereIn('sub_district_id', $kecSubIds)->pluck('id');
                    $sasaranQuery->whereIn('families.village_id', $kecVillageIds);
                }
            }

            if ($searchDistrict !== '') {
                if (is_numeric($searchDistrict)) {
                    $distSubIds = SubDistrict::where('district_id', $searchDistrict)->pluck('id');
                } else {
                    $distSubIds = SubDistrict::whereHas('district', fn($d) => $d->where('name', 'like', "%{$searchDistrict}%"))->pluck('id');
                }
                $distVillageIds = Village::whereIn('sub_district_id', $distSubIds)->pluck('id');
                $sasaranQuery->whereIn('families.village_id', $distVillageIds);
            }
        }

        // Urutkan berdasarkan kedekatan domisili tempat tinggal ASN
        if ($selectedAsn) {
            $vId = (int) ($selectedAsn->village_id ?? 0);
            $sId = (int) ($selectedAsn->sub_district_id ?? 0);
            $dId = (int) ($selectedAsn->district_id ?? 0);

            $sasaranQuery->leftJoin('villages as sasaran_villages', 'families.village_id', '=', 'sasaran_villages.id')
                ->leftJoin('sub_districts as sasaran_sub_districts', 'sasaran_villages.sub_district_id', '=', 'sasaran_sub_districts.id')
                ->select('families.*')
                ->orderByRaw("
                    CASE 
                        WHEN families.village_id = {$vId} AND {$vId} > 0 THEN 3
                        WHEN sasaran_villages.sub_district_id = {$sId} AND {$sId} > 0 THEN 2
                        WHEN sasaran_sub_districts.district_id = {$dId} AND {$dId} > 0 THEN 1
                        ELSE 0
                    END DESC
                ")
                ->orderBy('families.id', 'asc');
        } else {
            $sasaranQuery->orderBy('families.id', 'asc');
        }

        $recommendations = $sasaranQuery->paginate(15, ['*'], 'sasaran_page')->withQueryString();

            if ($selectedAsn) {
                foreach ($recommendations as $family) {
                    $score = 0;
                    $matchLevel = 'Lainnya (Jawa Barat)';
                    if ($selectedAsn->village_id && $family->village_id == $selectedAsn->village_id) {
                        $score = 100;
                        $matchLevel = 'Satu Desa / Kelurahan (' . ($family->village->name ?? '') . ')';
                    } elseif ($selectedAsn->sub_district_id && $family->village?->sub_district_id == $selectedAsn->sub_district_id) {
                        $score = 75;
                        $matchLevel = 'Satu Kecamatan (' . ($family->village?->subDistrict?->name ?? '') . ')';
                    } elseif ($selectedAsn->district_id && $family->village?->subDistrict?->district_id == $selectedAsn->district_id) {
                        $score = 50;
                        $matchLevel = 'Satu Kabupaten / Kota (' . ($family->village?->subDistrict?->district?->name ?? '') . ')';
                    }
                    $family->proximity_score = $score;
                    $family->match_level = $matchLevel;
                }
            }
        } else {
            $recommendations = new LengthAwarePaginator([], 0, 15, 1, ['path' => request()->url(), 'pageName' => 'sasaran_page']);
        }

        if ($user->isAsnPendamping()) {
            $allOpds = collect();
            $allJabatans = collect();
            $opdGroups = ['dinas' => collect(), 'badan' => collect(), 'biro' => collect(), 'lainnya' => collect()];
        } else {
            $allOpds = Opd::orderBy('name', 'asc')->get();
            $allJabatans = Jabatan::orderBy('id', 'asc')->get();

            $biroUnits = \App\Models\UnitKerja::whereHas('opd', fn($q) => $q->where('name', 'like', '%SEKRETARIAT DAERAH%'))
                ->where('name', 'like', '%BIRO%')
                ->orderBy('name', 'asc')
                ->get();

            $opdGroups = [
                'dinas' => $allOpds->filter(fn($o) => str_contains(strtoupper($o->name), 'DINAS'))->values(),
                'badan' => $allOpds->filter(fn($o) => str_contains(strtoupper($o->name), 'BADAN'))->values(),
                'biro' => $biroUnits,
                'lainnya' => $allOpds->filter(fn($o) => !str_contains(strtoupper($o->name), 'DINAS') && !str_contains(strtoupper($o->name), 'BADAN'))->values(),
            ];
        }

        return view('admin.allocations.index', compact(
            'asnList', 'selectedAsn', 'recommendations', 'asnWithAssignments',
            'asnWithoutAssignments', 'allOpds', 'allJabatans', 'opdGroups',
            'totalAssigned', 'totalUnassigned', 'totalAsn', 'activeTab',
            'allDistricts', 'isSearchingSasaran',
            'searchName', 'searchAddress', 'searchPuskesmas', 'searchKelurahan', 'searchKecamatan', 'searchDistrict',
            'isLeader', 'leaderOpdName'
        ));
    }

    /**
     * Unduh Data ASN yang Belum Memilih Sasaran dalam Format CSV / Excel
     */
    public function exportUnassigned(Request $request): StreamedResponse
    {
        $user = Auth::user();
        $isLeader = ($user->isPimpinan() || $user->isJpt()) && $user->asnProfile?->opd_id;
        $leaderOpdId = $isLeader ? $user->asnProfile->opd_id : null;

        $query = AsnProfile::with(['opd', 'unitKerja', 'jabatan', 'district', 'subDistrict', 'village'])
            ->whereDoesntHave('activeAssignments');

        if ($isLeader) {
            $query->where('opd_id', $leaderOpdId);
        }

        if ($request->filled('unassigned_nip')) {
            $query->where('nip', 'like', '%' . trim($request->unassigned_nip) . '%');
        }
        if ($request->filled('unassigned_name')) {
            $query->where('name', 'like', '%' . trim($request->unassigned_name) . '%');
        }
        if ($request->filled('unassigned_opd')) {
            $opdSearch = trim($request->unassigned_opd);
            $query->where(function ($q) use ($opdSearch) {
                $q->whereHas('opd', fn($opd) => $opd->where('name', 'like', "%{$opdSearch}%"))
                  ->orWhereHas('unitKerja', fn($u) => $u->where('name', 'like', "%{$opdSearch}%"));
            });
        }
        if ($request->filled('unassigned_jabatan')) {
            $jabatanVal = trim($request->unassigned_jabatan);
            if (is_numeric($jabatanVal)) {
                $query->where('jabatan_id', $jabatanVal);
            } else {
                $query->whereHas('jabatan', fn($j) => $j->where('code', $jabatanVal)->orWhere('name', 'like', "%{$jabatanVal}%"));
            }
        }
        if ($request->filled('unassigned_domisili')) {
            $domSearch = trim($request->unassigned_domisili);
            $query->where(function ($q) use ($domSearch) {
                $q->where('domicile_address', 'like', "%{$domSearch}%")
                  ->orWhereHas('district', fn($d) => $d->where('name', 'like', "%{$domSearch}%"))
                  ->orWhereHas('subDistrict', fn($sd) => $sd->where('name', 'like', "%{$domSearch}%"));
            });
        }

        $filename = 'asn_belum_memilih_sasaran_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            // Menulis BOM UTF-8 agar karakter Indonesia terbaca rapi di Microsoft Excel
            fputs($handle, "\xEF\xBB\xBF");

            // Header Kolom
            fputcsv($handle, [
                'No', 'NIP', 'Nama Pegawai', 'Golongan', 'Jabatan',
                'Ketentuan Kuota', 'Dinas / OPD', 'Unit Kerja',
                'Alamat Domisili', 'Status Dampingan'
            ]);

            $no = 1;
            $query->chunk(200, function ($asns) use ($handle, &$no) {
                foreach ($asns as $asn) {
                    $rules = $asn->getQuotaRules();
                    fputcsv($handle, [
                        $no++,
                        "'" . $asn->nip,
                        $this->csvSafe($asn->name),
                        $this->csvSafe($asn->rank_group ?? '-'),
                        $this->csvSafe($asn->jabatan->name ?? '-'),
                        $this->csvSafe($rules['description'] ?? '-'),
                        $this->csvSafe($asn->opd->name ?? '-'),
                        $this->csvSafe($asn->unitKerja->name ?? '-'),
                        $this->csvSafe($asn->domicile_address ?? '-'),
                        'Belum Memilih Sasaran'
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }



    private function authorizeAsnManagement(?AsnProfile $targetAsn, string $actionLabel = 'mengelola sasaran ini')
    {
        $user = Auth::user();
        if (!$user || !$targetAsn) {
            abort(403, "Anda tidak memiliki hak untuk {$actionLabel}.");
        }

        if ($user->isSuperAdmin() || $user->isAdminProgram()) {
            return $user;
        }

        if ($user->asnProfile && (int) $user->asnProfile->id === (int) $targetAsn->id) {
            return $user;
        }

        if (($user->isPimpinan() || $user->isJpt()) && $user->asnProfile?->opd_id) {
            if ((int) $targetAsn->opd_id === (int) $user->asnProfile->opd_id) {
                return $user;
            }
        }

        abort(403, "Anda tidak memiliki hak untuk {$actionLabel}.");
    }

    private function csvSafe(?string $value): string
    {
        $val = (string) ($value ?? '');
        if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $val;
        }
        return $val;
    }

    /**
     * Eksekusi Pilih Mandiri Sasaran Tertentu (dengan Aturan Kuota Baru & Kunci Sasaran)
     * Sesuai Poin 3:
     * - Eselon 1 & 2 (JPT): 10 sasaran (5 gizi kurang dan 5 hamil kek)
     * - JF Madya: 5 sasaran (3 gizi kurang dan 2 hamil kek)
     * - Sekdis / Kabid (JA): 5 sasaran (3 gizi kurang dan 2 hamil kek)
     * - JF Muda & Pengawas: 1 sasaran (1 gizi kurang ATAU 1 hamil kek)
     * - Sasaran yang sudah dipilih ASN lain TIDAK BISA dipilih lagi (muncul keterangan sudah dipilih).
     */
    public function manualAssign(Request $request)
    {
        $request->validate([
            'asn_profile_id' => 'required|exists:asn_profiles,id',
            'family_id' => 'required|exists:families,id',
            'target_type' => 'nullable|in:child,pregnant_mother',
            'target_id' => 'nullable|integer',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);

        $asn = AsnProfile::with(['jabatan', 'activeAssignments'])->findOrFail($request->asn_profile_id);
        $this->authorizeAsnManagement($asn, 'memilih sasaran atas nama pegawai ini');
        $family = Family::with(['members.child', 'members.pregnantMother'])->findOrFail($request->family_id);

        $rules = $asn->getQuotaRules();
        $activeCount = $asn->activeAssignments()->count();

        if ($activeCount >= $rules['total']) {
            return back()->with('error', "Kuota pendampingan Anda sudah penuh ({$activeCount}/{$rules['total']} sasaran untuk jabatan {$rules['label']}). Lepas atau ganti sasaran aktif terlebih dahulu jika ingin memilih sasaran baru.");
        }

        // Tentukan target yang dipilih
        $child = null;
        $pregnantMother = null;

        if ($request->target_type === 'child' && $request->target_id) {
            $child = Child::findOrFail($request->target_id);
        } elseif ($request->target_type === 'pregnant_mother' && $request->target_id) {
            $pregnantMother = PregnantMother::findOrFail($request->target_id);
        } else {
            // Ambil dari member keluarga
            foreach ($family->members as $m) {
                if ($m->child && !$child) $child = $m->child;
                if ($m->pregnantMother && !$pregnantMother) $pregnantMother = $m->pregnantMother;
            }
        }

        // Validasi Aturan Kuota Komposisi
        if ($child) {
            if ($child->isExcluded()) {
                return back()->with('error', "Sasaran Balita ({$child->member->name}) tidak dapat dipilih karena telah dikeluarkan dari sasaran aktif ({$child->exclusion_reason}).");
            }

            if (!$asn->canSelectGiziKurang()) {
                return back()->with('error', "Kuota Balita Gizi Kurang Anda sudah terpenuhi ({$asn->getActiveGiziKurangCount()}/{$rules['gizi_kurang']} anak). Sesuai aturan untuk {$rules['label']}, Anda harus melengkapi sasaran Ibu Hamil KEK.");
            }

            // Validasi Kunci Sasaran: Apakah balita ini sudah dipilih ASN lain?
            $alreadyAssignedChild = AssignmentItem::where('child_id', $child->id)
                ->whereHas('assignment', fn($q) => $q->where('status', 'active'))
                ->with('assignment.asnProfile.opd')
                ->first();

            if ($alreadyAssignedChild) {
                $chosenBy = $alreadyAssignedChild->assignment->asnProfile;
                return back()->with('error', "Sasaran Balita ({$child->member->name}) sudah dipilih oleh ASN: {$chosenBy->name} (NIP: {$chosenBy->nip}) dari {$chosenBy->opd->name}. Tidak dapat dipilih kembali.");
            }
        }

        if ($pregnantMother) {
            if (!$asn->canSelectBumilKek()) {
                return back()->with('error', "Kuota Ibu Hamil KEK Anda sudah terpenuhi ({$asn->getActiveBumilKekCount()}/{$rules['bumil_kek']} ibu hamil). Sesuai aturan untuk {$rules['label']}, Anda harus melengkapi sasaran Balita Gizi Kurang.");
            }

            // Validasi Kunci Sasaran: Apakah bumil ini sudah dipilih ASN lain?
            $alreadyAssignedBumil = AssignmentItem::where('pregnant_mother_id', $pregnantMother->id)
                ->whereHas('assignment', fn($q) => $q->where('status', 'active'))
                ->with('assignment.asnProfile.opd')
                ->first();

            if ($alreadyAssignedBumil) {
                $chosenBy = $alreadyAssignedBumil->assignment->asnProfile;
                return back()->with('error', "Sasaran Ibu Hamil ({$pregnantMother->member->name}) sudah dipilih oleh ASN: {$chosenBy->name} (NIP: {$chosenBy->nip}) dari {$chosenBy->opd->name}. Tidak dapat dipilih kembali.");
            }
        }

        // Tanggal mulai dan selesai ditentukan oleh ASN (default 3 bulan jika tidak diisi)
        $startDate = $request->filled('start_date') ? \Carbon\Carbon::parse($request->start_date)->startOfDay() : now()->startOfDay();
        $endDate = $request->filled('end_date') ? \Carbon\Carbon::parse($request->end_date)->startOfDay() : $startDate->copy()->addMonths(3);

        $result = \Illuminate\Support\Facades\DB::transaction(function () use ($asn, $family, $child, $pregnantMother, $startDate, $endDate) {
            $lockedAsn = AsnProfile::with('jabatan')->whereKey($asn->id)->lockForUpdate()->firstOrFail();
            $lockedRules = $lockedAsn->getQuotaRules();
            $lockedActiveCount = $lockedAsn->activeAssignments()->count();

            if ($lockedActiveCount >= $lockedRules['total']) {
                return ['error' => "Kuota pendampingan Anda sudah penuh ({$lockedActiveCount}/{$lockedRules['total']} sasaran untuk jabatan {$lockedRules['label']}). Lepas atau ganti sasaran aktif terlebih dahulu jika ingin memilih sasaran baru."];
            }

            if ($child) {
                $lockedChild = Child::whereKey($child->id)->lockForUpdate()->firstOrFail();
                if ($lockedChild->isExcluded()) {
                    return ['error' => "Sasaran Balita ({$lockedChild->member->name}) tidak dapat dipilih karena telah dikeluarkan dari sasaran aktif ({$lockedChild->exclusion_reason})."];
                }

                if (!$lockedAsn->canSelectGiziKurang()) {
                    return ['error' => "Kuota Balita Gizi Kurang Anda sudah terpenuhi ({$lockedAsn->getActiveGiziKurangCount()}/{$lockedRules['gizi_kurang']} anak). Sesuai aturan untuk {$lockedRules['label']}, Anda harus melengkapi sasaran Ibu Hamil KEK."];
                }

                $alreadyAssignedChild = AssignmentItem::where('child_id', $lockedChild->id)
                    ->whereHas('assignment', fn($q) => $q->where('status', 'active'))
                    ->with('assignment.asnProfile.opd')
                    ->lockForUpdate()
                    ->first();

                if ($alreadyAssignedChild) {
                    $chosenBy = $alreadyAssignedChild->assignment->asnProfile;
                    return ['error' => "Sasaran Balita ({$lockedChild->member->name}) sudah dipilih oleh ASN: {$chosenBy->name} (NIP: {$chosenBy->nip}) dari {$chosenBy->opd->name}. Tidak dapat dipilih kembali."];
                }
            }

            if ($pregnantMother) {
                $lockedBumil = PregnantMother::whereKey($pregnantMother->id)->lockForUpdate()->firstOrFail();
                if (!$lockedAsn->canSelectBumilKek()) {
                    return ['error' => "Kuota Ibu Hamil KEK Anda sudah terpenuhi ({$lockedAsn->getActiveBumilKekCount()}/{$lockedRules['bumil_kek']} ibu hamil). Sesuai aturan untuk {$lockedRules['label']}, Anda harus melengkapi sasaran Balita Gizi Kurang."];
                }

                $alreadyAssignedBumil = AssignmentItem::where('pregnant_mother_id', $lockedBumil->id)
                    ->whereHas('assignment', fn($q) => $q->where('status', 'active'))
                    ->with('assignment.asnProfile.opd')
                    ->lockForUpdate()
                    ->first();

                if ($alreadyAssignedBumil) {
                    $chosenBy = $alreadyAssignedBumil->assignment->asnProfile;
                    return ['error' => "Sasaran Ibu Hamil ({$lockedBumil->member->name}) sudah dipilih oleh ASN: {$chosenBy->name} (NIP: {$chosenBy->nip}) dari {$chosenBy->opd->name}. Tidak dapat dipilih kembali."];
                }
            }

            $assignment = Assignment::create([
                'asn_profile_id' => $lockedAsn->id,
                'family_id' => $family->id,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'status' => 'active',
                'assigned_by' => Auth::id(),
                'notes' => 'Sasaran dipilih mandiri oleh ' . Auth::user()->name . ' (Periode: ' . $startDate->translatedFormat('d M Y') . ' s/d ' . $endDate->translatedFormat('d M Y') . ') pada ' . now()->format('d/m/Y H:i'),
            ]);

            if ($child) {
                AssignmentItem::create([
                    'assignment_id' => $assignment->id,
                    'target_type' => 'child',
                    'child_id' => $child->id,
                ]);
            }

            if ($pregnantMother) {
                AssignmentItem::create([
                    'assignment_id' => $assignment->id,
                    'target_type' => 'pregnant_mother',
                    'pregnant_mother_id' => $pregnantMother->id,
                ]);
            }

            // Sinkronkan riwayat distribusi telur lama milik ASN yang sama untuk sasaran yang sama
            // agar realisasi di menu Distribusi Telur dan Dashboard tetap konsisten setelah pilih ulang.
            $previousAssignmentIds = Assignment::where('asn_profile_id', $lockedAsn->id)
                ->where('id', '!=', $assignment->id)
                ->where('status', '!=', 'active')
                ->pluck('id');

            if ($previousAssignmentIds->isNotEmpty()) {
                \App\Models\EggDistribution::whereIn('assignment_id', $previousAssignmentIds)
                    ->where(function ($q) use ($child, $pregnantMother, $family) {
                        if ($child) {
                            $q->orWhere('child_id', $child->id);
                        }
                        if ($pregnantMother) {
                            $q->orWhere('pregnant_mother_id', $pregnantMother->id);
                        }
                        $q->orWhere(function ($sub) use ($family) {
                            $sub->whereNull('child_id')
                                ->whereNull('pregnant_mother_id')
                                ->whereHas('assignment', fn($aq) => $aq->where('family_id', $family->id));
                        });
                    })
                    ->update(['assignment_id' => $assignment->id]);
            }

            return ['assignment' => $assignment];
        });

        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        $sasaranName = $child ? $child->member->name : ($pregnantMother ? $pregnantMother->member->name : $family->head_of_family_name);

        $villageName = $family->village->name ?? 'Wilayah Terdekat';
        return back()->with('status', "Berhasil memilih sasaran '{$sasaranName}' ({$villageName}) untuk periode " . $startDate->translatedFormat('d M Y') . " s/d " . $endDate->translatedFormat('d M Y') . ". Sasaran ini sekarang terkunci ke dalam pendampingan Anda.");
    }

    /**
     * Update Periode Tanggal Mulai & Selesai Pendampingan oleh ASN
     */
    public function updatePeriod(Request $request, $assignmentId)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ], [
            'start_date.required' => 'Tanggal mulai pendampingan wajib diisi.',
            'end_date.required' => 'Tanggal selesai pendampingan wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        ]);

        $assignment = Assignment::with(['family', 'asnProfile'])->findOrFail($assignmentId);
        $user = $this->authorizeAsnManagement($assignment->asnProfile, 'mengubah periode pendampingan sasaran ini');

        $start = \Carbon\Carbon::parse($request->start_date)->startOfDay();
        $end = \Carbon\Carbon::parse($request->end_date)->startOfDay();

        $assignment->update([
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'notes' => ($assignment->notes ? $assignment->notes . "\n" : '') . 'Periode pendampingan diatur oleh ' . $user->name . ' (' . $start->translatedFormat('d M Y') . ' s/d ' . $end->translatedFormat('d M Y') . ') pada ' . now()->format('d/m/Y H:i'),
        ]);

        $familyName = $assignment->family->head_of_family_name ?? 'Sasaran';
        return back()->with('status', "Periode pendampingan untuk sasaran {$familyName} berhasil diperbarui (Mulai: " . $start->translatedFormat('d M Y') . " s/d Selesai: " . $end->translatedFormat('d M Y') . ").");
    }

    /**
     * Perpanjang Durasi Masa Pendampingan (+1 Bulan)
     */
    public function extendAssignment(Request $request, $assignmentId)
    {
        $assignment = Assignment::with(['family', 'asnProfile'])->findOrFail($assignmentId);
        $user = $this->authorizeAsnManagement($assignment->asnProfile, 'memperpanjang sasaran ini');

        $currentEnd = $assignment->effective_end_date;
        $newEnd = $currentEnd->copy()->addMonth();

        $assignment->update([
            'end_date' => $newEnd->toDateString(),
            'notes' => ($assignment->notes ? $assignment->notes . "\n" : '') . 'Masa pendampingan diperpanjang +1 bulan oleh ' . $user->name . ' pada ' . now()->format('d/m/Y H:i'),
        ]);

        $familyName = $assignment->family->head_of_family_name ?? 'Sasaran';
        return back()->with('status', "Masa pendampingan untuk sasaran {$familyName} berhasil diperpanjang 1 bulan hingga " . $newEnd->translatedFormat('d F Y') . ".");
    }

    /**
     * Selesaikan Pendampingan (Target tercapai / Melahirkan / Lulus / Periode selesai)
     */
    public function completeAssignment(Request $request, $assignmentId)
    {
        $assignment = Assignment::with(['family', 'asnProfile', 'items.child', 'items.pregnantMother'])->findOrFail($assignmentId);
        $user = $this->authorizeAsnManagement($assignment->asnProfile, 'menyelesaikan pendampingan sasaran ini');

        $reason = trim((string) $request->input('completion_reason', 'Pendampingan selesai'));
        $notesInput = trim((string) $request->input('notes', ''));
        $extra = $notesInput !== '' ? " - Catatan: {$notesInput}" : '';

        $familyName = $assignment->family->head_of_family_name ?? 'Sasaran';
        $assignment->update([
            'status' => 'completed',
            'end_date' => now()->toDateString(),
            'notes' => ($assignment->notes ? $assignment->notes . "\n" : '') . "Pendampingan diselesaikan oleh {$user->name} pada " . now()->format('d/m/Y H:i') . " [Alasan: {$reason}]" . $extra,
        ]);

        // Kecualikan sasaran dari pool agar tidak dipilih ulang dan bebaskan kuota ASN
        foreach ($assignment->items as $item) {
            if ($item->child) {
                $item->child->update([
                    'status' => 'excluded',
                    'exclusion_reason' => $reason,
                    'excluded_at' => now(),
                    'excluded_by' => $user->id,
                ]);
            }
            if ($item->pregnantMother) {
                $bumilStatus = str_contains(strtolower($reason), 'abortus') ? 'aborted' : 'delivered';
                $item->pregnantMother->update([
                    'status' => $bumilStatus,
                ]);
            }
        }

        AuditLog::create([
            'user_id' => $user->id,
            'event' => 'complete_assignment',
            'auditable_type' => get_class($assignment),
            'auditable_id' => $assignment->id,
            'new_values' => [
                'family_id' => $assignment->family_id,
                'completion_reason' => $reason,
                'notes' => $notesInput,
            ],
            'url' => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return back()->with('status', "Pendampingan untuk sasaran {$familyName} telah ditandai selesai ({$reason}). Kuota Anda kini terbuka untuk memilih sasaran baru.");
    }

    /**
     * Lepas / Ganti Sasaran Dampingan Aktif
     */
    public function releaseAssignment(Request $request, $assignmentId)
    {
        $assignment = Assignment::with(['family', 'asnProfile'])->findOrFail($assignmentId);
        $user = $this->authorizeAsnManagement($assignment->asnProfile, 'melepas sasaran ini');

        $actionMode = $request->input('action_mode', 'cancel');
        $reason = trim((string) $request->input('reason', ''));
        $notesInput = trim((string) $request->input('notes', ''));

        $reasonLine = $reason !== '' ? " [Alasan: {$reason}]" : '';
        $extraNote = $notesInput !== '' ? " - Catatan: {$notesInput}" : '';
        $actionLabel = $actionMode === 'replace' ? 'diganti' : 'dibatalkan/dilepas';

        $familyName = $assignment->family->head_of_family_name ?? 'Sasaran';
        $assignment->update([
            'status' => 'released',
            'end_date' => now()->toDateString(),
            'notes' => ($assignment->notes ? $assignment->notes . "\n" : '') . "Sasaran {$actionLabel} oleh {$user->name} pada " . now()->format('d/m/Y H:i') . $reasonLine . $extraNote,
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'event' => $actionMode === 'replace' ? 'replace_assignment' : 'cancel_assignment',
            'auditable_type' => get_class($assignment),
            'auditable_id' => $assignment->id,
            'new_values' => [
                'family_id' => $assignment->family_id,
                'reason' => $reason,
                'notes' => $notesInput,
            ],
            'url' => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        if ($actionMode === 'replace') {
            return redirect()->route('allocations.index', ['tab' => 'mandiri', 'asn_id' => $assignment->asn_profile_id])
                ->with('status', "Sasaran {$familyName} telah dilepas dan kuota Anda dikembalikan. Silakan pilih sasaran pengganti di bawah ini.");
        }

        return back()->with('status', "Sasaran {$familyName} telah dibatalkan dan dilepas. Sasaran ini kini dapat dipilih kembali oleh ASN lain.");
    }

    /**
     * Simpan Status Validasi Sasaran oleh ASN Pendamping
     */
    public function validateTarget(Request $request, $assignmentId)
    {
        $request->validate([
            'validation_status' => 'required|in:valid,invalid',
            'validation_reason' => 'nullable|string|max:50',
            'validation_notes' => 'nullable|string|max:1000',
            'action_after_invalid' => 'nullable|in:keep,release',
        ]);

        $assignment = Assignment::with(['family', 'items.child', 'items.pregnantMother', 'asnProfile'])->findOrFail($assignmentId);
        $user = $this->authorizeAsnManagement($assignment->asnProfile, 'memvalidasi sasaran ini');

        $status = $request->validation_status;
        $reason = $status === 'invalid' ? $request->validation_reason : null;
        $notes = $request->validation_notes;

        $assignment->update([
            'validation_status' => $status,
            'validation_reason' => $reason,
            'validation_notes' => $notes,
            'validated_at' => now(),
            'validated_by' => $user->id,
        ]);

        // Perbarui data status validasi pada Family dan target terkait untuk data governance
        if ($assignment->family) {
            $assignment->family->update([
                'validation_status' => $status,
                'validation_reason' => $reason,
                'validation_notes' => $notes,
            ]);

            // Jika alasan keluarga mampu, perbarui indikator is_poor_family
            if ($reason === 'keluarga_mampu') {
                $assignment->family->update(['is_poor_family' => false]);
            }
        }

        // Jika alasan ibu hamil sudah melahirkan atau pindah domisili, perbarui status pregnant mother
        foreach ($assignment->items as $item) {
            if ($item->target_type === 'pregnant_mother' && $item->pregnantMother) {
                if ($reason === 'ibu_sudah_melahirkan') {
                    $item->pregnantMother->update(['status' => 'delivered']);
                } elseif ($reason === 'pindah_domisili') {
                    $item->pregnantMother->update(['status' => 'moved']);
                }
            }
        }

        $familyName = $assignment->family->head_of_family_name ?? 'Sasaran';
        $statusLabel = $status === 'valid' ? 'Valid & Layak Dampingan' : 'Tidak Sesuai (' . $assignment->validation_reason_label . ')';

        // Jika ASN memilih untuk langsung melepas sasaran invalid agar kuota kembali dan bisa memilih pengganti
        if ($status === 'invalid' && $request->action_after_invalid === 'release') {
            $assignment->update([
                'status' => 'released',
                'end_date' => now()->toDateString(),
                'notes' => ($assignment->notes ? $assignment->notes . "\n" : '') . "Sasaran dilepas otomatis karena tidak sesuai ({$assignment->validation_reason_label}) oleh {$user->name} pada " . now()->format('d/m/Y H:i'),
            ]);

            return redirect()->route('allocations.index', ['tab' => 'mandiri'])
                ->with('status', "Status sasaran {$familyName} berhasil disimpan sebagai '{$statusLabel}'. Sasaran telah dilepas dari daftar Anda agar kuota kembali dan Anda dapat memilih sasaran baru.");
        }

        return back()->with('status', "Status validasi sasaran {$familyName} berhasil disimpan sebagai '{$statusLabel}'.");
    }

    /**
     * Reset seluruh penugasan sasaran pendampingan ASN (Kembalikan ke status belum memilih sasaran)
     */
    public function resetAllAssignments(Request $request)
    {
        $user = Auth::user();
        if (!$user->isSuperAdmin() && !$user->isAdminProgram()) {
            return back()->with('error', 'Hanya Administrator yang berwenang mereset seluruh sasaran.');
        }

        if (\Illuminate\Support\Facades\DB::getDriverName() === 'sqlite') {
            \Illuminate\Support\Facades\DB::statement('PRAGMA foreign_keys = ON;');
        }
        $count = Assignment::count();
        Assignment::query()->delete();

        \App\Services\AuditLogService::log('reset_all_assignments', null, null, [
            'total_reset' => $count,
            'reset_by' => $user->name,
        ]);

        return back()->with('status', "Seluruh penugasan ({$count} sasaran) berhasil direset. Seluruh ASN kini berstatus belum memilih sasaran.");
    }
}
