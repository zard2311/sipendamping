<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\EggDistribution;
use App\Models\Assignment;
use App\Models\Child;
use App\Models\AsnProfile;
use App\Services\AuditLogService;
use Carbon\Carbon;

class EggDistributionController extends Controller
{
    /**
     * Halaman Utama Modul Distribusi Telur
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = EggDistribution::with([
            'assignment.family.village',
            'assignment.asnProfile.opd',
            'assignment.items.child.member',
            'assignment.items.pregnantMother.member',
            'child.member',
            'pregnantMother.member',
        ])->latest('distribution_date')->latest('id');

        if (($user->isPimpinan() || $user->isJpt() || $user->isAsnPendamping()) && $user->asnProfile) {
            $asnId = $user->asnProfile->id;
            $query->whereHas('assignment', function ($q) use ($asnId) {
                $q->where('asn_profile_id', $asnId);
            });
        } elseif ($user->isPimpinan() || $user->isJpt()) {
            $userOpdId = $user->asnProfile?->opd_id;
            if ($userOpdId) {
                $query->whereHas('assignment.asnProfile', function ($ap) use ($userOpdId) {
                    $ap->where('opd_id', $userOpdId);
                });
            }
        }

        $selectedMonth = $request->filled('month') ? (int) $request->month : Carbon::now()->month;
        if ($selectedMonth < 1 || $selectedMonth > 12) {
            $selectedMonth = Carbon::now()->month;
        }

        $selectedYear = $request->filled('year') ? (int) $request->year : Carbon::now()->year;
        if ($selectedYear < 2020 || $selectedYear > 2100) {
            $selectedYear = Carbon::now()->year;
        }

        $query->whereMonth('distribution_date', $selectedMonth)
              ->whereYear('distribution_date', $selectedYear);

        $realizationMonthly = (clone $query)->reorder()->sum('quantity_given');
        $orphanDistributionCount = (clone $query)->reorder()
            ->whereHas('assignment', fn($q) => $q->where('status', '!=', 'active'))
            ->count();

        $distributions = $query->paginate(20)->withQueryString();

        // Kalkulasi Statistik (Untuk ASN, JPT & Pimpinan: sinkron dengan sasaran aktif milik sendiri)
        $activeAssignments = collect();
        if (($user->isPimpinan() || $user->isJpt() || $user->isAsnPendamping()) && $user->asnProfile) {
            $activeAssignments = Assignment::where('asn_profile_id', $user->asnProfile->id)
                ->where('status', 'active')
                ->whereHas('items')
                ->with(['items.child.member', 'items.pregnantMother.member', 'family.village', 'eggDistributions'])
                ->get();
        } elseif ($user->isPimpinan() || $user->isJpt()) {
            $userOpdId = $user->asnProfile?->opd_id;
            $activeAssignments = Assignment::where('status', 'active')
                ->whereHas('items')
                ->whereHas('asnProfile', fn($ap) => $ap->where('opd_id', $userOpdId))
                ->with(['items.child.member', 'items.pregnantMother.member', 'family.village', 'eggDistributions'])
                ->get();
        } else {
            $activeAssignments = Assignment::where('status', 'active')
                ->whereHas('items')
                ->with(['items.child.member', 'items.pregnantMother.member', 'family.village', 'eggDistributions'])
                ->get();
        }

        $totalChildren = $activeAssignments->flatMap->items->where('target_type', 'child')->count();
        $totalBumil = $activeAssignments->flatMap->items->where('target_type', 'pregnant_mother')->count();
        $totalTargets = $totalChildren + $totalBumil;
        $daysInMonth = Carbon::create($selectedYear, $selectedMonth, 1)->daysInMonth;
        $targetMonthly = $totalTargets * 2 * $daysInMonth;

        $complianceRate = $targetMonthly > 0 ? round(($realizationMonthly / $targetMonthly) * 100, 1) : 0;

        $deficitAssignments = $activeAssignments->filter(function ($assign) {
            return $assign->egg_compliance_status['is_deficit'];
        });
        $totalEggDeficit = (int) $deficitAssignments->sum(function ($assign) {
            return $assign->egg_compliance_status['deficit'];
        });

        return view('eggs.index', compact(
            'distributions', 'activeAssignments', 'totalChildren', 'totalBumil', 'totalTargets',
            'targetMonthly', 'realizationMonthly', 'complianceRate',
            'deficitAssignments', 'totalEggDeficit',
            'selectedMonth', 'selectedYear', 'daysInMonth', 'orphanDistributionCount'
        ));
    }

    /**
     * Resolusi assignment_id aktif yang paling cocok dengan sasaran (mencegah data telur tidak sinkron ke Dashboard).
     */
    private function resolveTargetAssignment(Assignment $currentAssignment, ?int $childId, ?int $pregnantMotherId, bool $onlyIfInactive = false): Assignment
    {
        if ($onlyIfInactive && $currentAssignment->status === 'active') {
            return $currentAssignment;
        }

        $asnProfileId = $currentAssignment->asn_profile_id;
        if (!$asnProfileId) {
            return $currentAssignment;
        }

        // Cek apakah assignment saat ini sudah aktif dan sesuai dengan target
        if ($currentAssignment->status === 'active') {
            $currentAssignment->loadMissing('items');
            $matchesChild = $childId && $currentAssignment->items->contains('child_id', $childId);
            $matchesBumil = $pregnantMotherId && $currentAssignment->items->contains('pregnant_mother_id', $pregnantMotherId);
            if ($matchesChild || $matchesBumil || (!$childId && !$pregnantMotherId)) {
                return $currentAssignment;
            }
        }

        $candidateQuery = Assignment::where('asn_profile_id', $asnProfileId)
            ->where('status', 'active');

        if ($childId) {
            $candidate = (clone $candidateQuery)
                ->whereHas('items', fn($q) => $q->where('child_id', $childId))
                ->latest('id')
                ->first();
            if ($candidate) {
                return $candidate;
            }
        }

        if ($pregnantMotherId) {
            $candidate = (clone $candidateQuery)
                ->whereHas('items', fn($q) => $q->where('pregnant_mother_id', $pregnantMotherId))
                ->latest('id')
                ->first();
            if ($candidate) {
                return $candidate;
            }
        }

        if ($currentAssignment->family_id) {
            $candidate = (clone $candidateQuery)
                ->where('family_id', $currentAssignment->family_id)
                ->latest('id')
                ->first();
            if ($candidate) {
                return $candidate;
            }
        }

        return $currentAssignment;
    }

    /**
     * Simpan Distribusi Telur Baru
     */
    public function store(Request $request)
    {
        $maxUpload = ini_get('upload_max_filesize') ?: '2M';
        $validated = $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
            'child_id' => 'nullable|exists:children,id',
            'pregnant_mother_id' => 'nullable|exists:pregnant_mothers,id',
            'distribution_date' => 'required|date',
            'quantity_given' => 'required|integer|min:1|max:500',
            'delivery_method' => 'nullable|in:diantar_langsung,melalui_kader,kemitraan_umkm',
            'is_consumed_reported' => 'nullable|boolean',
            'proof_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'notes' => 'nullable|string|max:1000',
        ], [
            'assignment_id.required' => 'Sasaran penerima telur wajib dipilih.',
            'assignment_id.exists' => 'Data penugasan sasaran tidak ditemukan.',
            'distribution_date.required' => 'Tanggal distribusi wajib diisi.',
            'distribution_date.date' => 'Format tanggal distribusi tidak valid.',
            'quantity_given.required' => 'Jumlah butir telur wajib diisi.',
            'quantity_given.integer' => 'Jumlah butir telur harus berupa angka bulat.',
            'quantity_given.min' => 'Jumlah butir telur minimal 1 butir.',
            'quantity_given.max' => 'Jumlah butir telur maksimal 500 butir per pencatatan.',
            'delivery_method.in' => 'Metode pengiriman telur tidak valid.',
            'proof_photo.uploaded' => "Foto bukti gagal diunggah (kemungkinan ukuran file melebihi batas upload server {$maxUpload} atau koneksi terputus). Silakan gunakan foto JPG/PNG/WebP yang lebih kecil.",
            'proof_photo.image' => 'Bukti foto harus berupa file gambar.',
            'proof_photo.mimes' => 'Format bukti foto harus JPG, JPEG, PNG, atau WebP.',
            'proof_photo.max' => 'Ukuran bukti foto maksimal 5 MB.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        $user = Auth::user();
        $assignment = Assignment::with('items')->findOrFail($validated['assignment_id']);

        $isAdmin = $user->isSuperAdmin() || $user->isAdminProgram();
        $isOwner = $user->asnProfile && (int) $assignment->asn_profile_id === (int) $user->asnProfile->id;

        if (!$isAdmin && !$isOwner) {
            abort(403, 'Anda tidak memiliki izin untuk mencatat distribusi telur pada sasaran ini.');
        }

        $childId = $validated['child_id'] ?? null;
        $pregnantMotherId = $validated['pregnant_mother_id'] ?? null;

        // Pastikan assignment_id selalu sinkron dengan assignment aktif untuk sasaran yang dipilih
        $assignment = $this->resolveTargetAssignment($assignment, $childId ? (int) $childId : null, $pregnantMotherId ? (int) $pregnantMotherId : null, false);
        $assignment->loadMissing('items');

        if (!$childId && !$pregnantMotherId) {
            $childItem = $assignment->items->firstWhere('target_type', 'child');
            $bumilItem = $assignment->items->firstWhere('target_type', 'pregnant_mother');
            if ($childItem) {
                $childId = $childItem->child_id;
            } elseif ($bumilItem) {
                $pregnantMotherId = $bumilItem->pregnant_mother_id;
            }
        }

        $photoPath = null;
        if ($request->hasFile('proof_photo')) {
            $photoPath = $request->file('proof_photo')->store('eggs', 'public');
        }

        $egg = EggDistribution::create([
            'assignment_id' => $assignment->id,
            'child_id' => $childId,
            'pregnant_mother_id' => $pregnantMotherId,
            'distribution_date' => $validated['distribution_date'],
            'quantity_given' => $validated['quantity_given'],
            'delivery_method' => $request->input('delivery_method') ?: 'diantar_langsung',
            'is_consumed_reported' => $request->has('is_consumed_reported') ? $request->boolean('is_consumed_reported') : true,
            'proof_photo_path' => $photoPath,
            'notes' => $validated['notes'] ?? null,
        ]);

        AuditLogService::log('created', $egg, null, $egg->toArray());

        $savedDate = Carbon::parse($validated['distribution_date']);
        $redirectParams = [];
        if ($savedDate->month !== Carbon::now()->month || $savedDate->year !== Carbon::now()->year) {
            $redirectParams = ['month' => $savedDate->month, 'year' => $savedDate->year];
        }

        return redirect()->route('eggs.index', $redirectParams)
            ->with('status', 'Catatan distribusi ' . $validated['quantity_given'] . ' butir telur berhasil disimpan.');
    }

    /**
     * Perbarui / Edit Catatan Distribusi Telur (mis. koreksi jumlah butir, tanggal, metode, catatan, atau foto bukti)
     */
    public function update(Request $request, EggDistribution $eggDistribution)
    {
        $user = Auth::user();
        $eggDistribution->loadMissing('assignment');

        $isAdmin = $user->isSuperAdmin() || $user->isAdminProgram();
        $isOwner = $user->asnProfile && $eggDistribution->assignment
            && (int) $eggDistribution->assignment->asn_profile_id === (int) $user->asnProfile->id;

        if (!$isAdmin && !$isOwner) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah catatan distribusi telur ini.');
        }

        $maxUpload = ini_get('upload_max_filesize') ?: '2M';
        $validated = $request->validate([
            'distribution_date' => 'required|date',
            'quantity_given' => 'required|integer|min:1|max:500',
            'delivery_method' => 'required|in:diantar_langsung,melalui_kader,kemitraan_umkm',
            'proof_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'notes' => 'nullable|string|max:1000',
        ], [
            'distribution_date.required' => 'Tanggal distribusi wajib diisi.',
            'distribution_date.date' => 'Format tanggal distribusi tidak valid.',
            'quantity_given.required' => 'Jumlah butir telur wajib diisi.',
            'quantity_given.integer' => 'Jumlah butir telur harus berupa angka bulat.',
            'quantity_given.min' => 'Jumlah butir telur minimal 1 butir.',
            'quantity_given.max' => 'Jumlah butir telur maksimal 500 butir per pencatatan.',
            'delivery_method.required' => 'Metode pengiriman telur wajib dipilih.',
            'delivery_method.in' => 'Metode pengiriman telur tidak valid.',
            'proof_photo.uploaded' => "Foto bukti gagal diunggah (kemungkinan ukuran file melebihi batas upload server {$maxUpload} atau koneksi terputus). Silakan gunakan foto JPG/PNG/WebP yang lebih kecil.",
            'proof_photo.image' => 'Bukti foto harus berupa file gambar.',
            'proof_photo.mimes' => 'Format bukti foto harus JPG, JPEG, PNG, atau WebP.',
            'proof_photo.max' => 'Ukuran bukti foto maksimal 5 MB.',
            'notes.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        $oldValues = $eggDistribution->toArray();
        $photoPath = $eggDistribution->proof_photo_path;

        if ($request->hasFile('proof_photo')) {
            if ($photoPath && Storage::disk('public')->exists($photoPath)) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('proof_photo')->store('eggs', 'public');
        }

        // Jika catatan sebelumnya menempel pada penugasan lama (non-aktif) atau tidak sinkron dengan target,
        // otomatis tautkan kembali ke penugasan aktif milik ASN yang sama agar Dashboard langsung terupdate.
        $targetAssignmentId = $eggDistribution->assignment_id;
        $relinked = false;
        if ($eggDistribution->assignment) {
            $resolvedAssignment = $this->resolveTargetAssignment(
                $eggDistribution->assignment,
                $eggDistribution->child_id,
                $eggDistribution->pregnant_mother_id,
                true
            );
            if ((int) $resolvedAssignment->id !== (int) $eggDistribution->assignment_id) {
                $targetAssignmentId = $resolvedAssignment->id;
                $relinked = true;
            }
        }

        $eggDistribution->update([
            'assignment_id' => $targetAssignmentId,
            'distribution_date' => $validated['distribution_date'],
            'quantity_given' => $validated['quantity_given'],
            'delivery_method' => $validated['delivery_method'],
            'proof_photo_path' => $photoPath,
            'notes' => $validated['notes'] ?? null,
        ]);

        AuditLogService::log('updated', $eggDistribution, $oldValues, $eggDistribution->fresh()->toArray());

        $updatedDate = Carbon::parse($validated['distribution_date']);
        $message = 'Catatan distribusi telur berhasil diperbarui menjadi ' . $validated['quantity_given'] . ' butir.';
        if ($relinked) {
            $message .= ' Data juga otomatis disinkronkan ke sasaran aktif Anda di Dashboard.';
        }

        $referer = (string) $request->headers->get('referer', '');
        if (str_contains($referer, '/telur')) {
            $params = [];
            if ($updatedDate->month !== Carbon::now()->month || $updatedDate->year !== Carbon::now()->year) {
                $params = ['month' => $updatedDate->month, 'year' => $updatedDate->year];
            }
            return redirect()->route('eggs.index', $params)->with('status', $message);
        }

        return redirect()->back()->with('status', $message);
    }

    /**
     * Hapus Catatan Distribusi Telur (mencegah / menghapus input ganda)
     */
    public function destroy(EggDistribution $eggDistribution)
    {
        $user = Auth::user();
        $eggDistribution->loadMissing('assignment');

        $isAdmin = $user->isSuperAdmin() || $user->isAdminProgram();
        $isOwner = $user->asnProfile && $eggDistribution->assignment
            && (int) $eggDistribution->assignment->asn_profile_id === (int) $user->asnProfile->id;

        if (!$isAdmin && !$isOwner) {
            abort(403, 'Anda tidak memiliki izin untuk menghapus catatan distribusi telur ini.');
        }

        $oldValues = $eggDistribution->toArray();
        $qty = $eggDistribution->quantity_given;
        $date = $eggDistribution->distribution_date
            ? Carbon::parse($eggDistribution->distribution_date)->format('d M Y')
            : '-';

        if ($eggDistribution->proof_photo_path && Storage::disk('public')->exists($eggDistribution->proof_photo_path)) {
            Storage::disk('public')->delete($eggDistribution->proof_photo_path);
        }

        AuditLogService::log('deleted', $eggDistribution, $oldValues, null);
        $eggDistribution->delete();

        return redirect()->back()->with('status', "Catatan distribusi telur ({$qty} butir, tanggal {$date}) berhasil dihapus.");
    }
}
