<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use App\Models\User;
use App\Models\AsnProfile;
use App\Models\District;
use App\Models\SubDistrict;
use App\Models\Village;
use App\Models\AuditLog;
use App\Models\PasswordHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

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
            Log::error('Gagal memperbarui domisili profil', ['error' => $e->getMessage(), 'user_id' => $user->id]);
            return back()->with('error', 'Gagal memperbarui domisili. Silakan coba lagi atau hubungi Administrator.');
        }
    }

    /**
     * Ubah Kata Sandi Akun Sendiri
     */
    public function updatePassword(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => [
                'required',
                'string',
                'confirmed',
                'different:current_password',
                Password::min(12)->mixedCase()->numbers()->symbols(),
            ],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'new_password.different' => 'Kata sandi baru harus berbeda dengan kata sandi saat ini.',
            'new_password.min' => 'Kata sandi baru minimal 12 karakter.',
        ]);

        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);
        }

        if (PasswordHistory::wasRecentlyUsed($user, $validated['new_password'], 5)) {
            return back()->withErrors([
                'new_password' => 'Kata sandi baru tidak boleh sama dengan 5 kata sandi terakhir Anda.',
            ]);
        }

        $hashed = Hash::make($validated['new_password']);
        $user->update([
            'password' => $hashed,
            'must_change_password' => false,
            'password_changed_at' => now(),
        ]);
        PasswordHistory::record($user, $hashed);

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        AuditLog::create([
            'user_id' => $user->id,
            'event' => 'update_own_password',
            'auditable_type' => get_class($user),
            'auditable_id' => $user->id,
            'url' => $request->fullUrl(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);

        return back()->with('status', 'Kata sandi akun Anda berhasil diperbarui.');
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
