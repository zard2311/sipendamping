<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\AsnProfile;
use App\Models\District;
use App\Models\SubDistrict;
use App\Models\Village;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

class ProfileController extends Controller
{
    /**
     * Tampilkan Halaman Profil & Update Domisili Mandiri
     */
    public function index()
    {
        $user = Auth::user()->load(['asnProfile.jabatan', 'asnProfile.unitKerja', 'asnProfile.opd', 'asnProfile.district', 'asnProfile.subDistrict', 'asnProfile.village']);
        $districts = District::orderBy('name', 'asc')->get();

        $subDistricts = collect();
        $villages = collect();

        if ($user->asnProfile && $user->asnProfile->district_id) {
            $subDistricts = SubDistrict::where('district_id', $user->asnProfile->district_id)->orderBy('name', 'asc')->get();
        }

        if ($user->asnProfile && $user->asnProfile->sub_district_id) {
            $villages = Village::where('sub_district_id', $user->asnProfile->sub_district_id)->orderBy('name', 'asc')->get();
        }

        return view('profile.index', compact('user', 'districts', 'subDistricts', 'villages'));
    }

    /**
     * Simpan Perubahan Profil & Wilayah Domisili Mandiri
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'phone_number' => 'nullable|string|max:20',
            'district_id' => 'required|exists:districts,id',
            'sub_district_id' => 'required|exists:sub_districts,id',
            'village_id' => 'required|exists:villages,id',
            'domicile_address' => 'required|string|max:500',
        ]);

        DB::beginTransaction();
        try {
            // Update User Phone
            $user->update([
                'phone_number' => $validated['phone_number'],
            ]);

            // Dapatkan nama wilayah untuk sinkronisasi string alamat
            $district = District::find($validated['district_id']);
            $subDistrict = SubDistrict::find($validated['sub_district_id']);
            $village = Village::find($validated['village_id']);

            $fullAddressFormatted = $validated['domicile_address'] . ', Desa ' . $village->name . ', Kec. ' . $subDistrict->name . ', ' . $district->name;

            // Update AsnProfile
            if ($user->asnProfile) {
                $user->asnProfile->update([
                    'district_id' => $validated['district_id'],
                    'sub_district_id' => $validated['sub_district_id'],
                    'village_id' => $validated['village_id'],
                    'domicile_address' => $fullAddressFormatted,
                ]);
            }

            // Log Audit
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'UPDATE_DOMICILE_PROFILE',
                'module' => 'Profil ASN',
                'description' => "ASN {$user->name} memperbarui domisili tinggal ke: Desa {$village->name}, Kec. {$subDistrict->name}, {$district->name}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            DB::commit();

            return redirect()->route('allocations.index', ['asn_id' => $user->asnProfile?->id])
                ->with('status', 'Profil domisili Anda berhasil diperbarui! Sistem kini menampilkan rekomendasi sasaran terdekat di sekitar tempat tinggal Anda.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui domisili: ' . $e->getMessage());
        }
    }

    /**
     * API: Ambil Daftar Kecamatan berdasarkan Kabupaten
     */
    public function getSubDistricts($districtId)
    {
        $subDistricts = SubDistrict::where('district_id', $districtId)->orderBy('name', 'asc')->get(['id', 'name']);
        return response()->json($subDistricts);
    }

    /**
     * API: Ambil Daftar Desa berdasarkan Kecamatan
     */
    public function getVillages($subDistrictId)
    {
        $villages = Village::where('sub_district_id', $subDistrictId)->orderBy('name', 'asc')->get(['id', 'name']);
        return response()->json($villages);
    }
}
