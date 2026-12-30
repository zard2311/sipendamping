<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tautkan ulang catatan distribusi telur yang masih menempel pada penugasan lama (non-aktif)
     * atau tidak selaras dengan sasaran (child_id / pregnant_mother_id) ke penugasan aktif milik
     * ASN yang sama agar rekap pada menu Distribusi Telur dan Dashboard selalu sinkron.
     */
    public function up(): void
    {
        if (
            !Schema::hasTable('egg_distributions')
            || !Schema::hasTable('assignments')
            || !Schema::hasTable('assignment_items')
        ) {
            return;
        }

        $distributions = DB::table('egg_distributions as ed')
            ->join('assignments as a', 'ed.assignment_id', '=', 'a.id')
            ->select(
                'ed.id',
                'ed.assignment_id',
                'ed.child_id',
                'ed.pregnant_mother_id',
                'a.asn_profile_id',
                'a.family_id',
                'a.status as assignment_status'
            )
            ->orderBy('ed.id')
            ->get();

        foreach ($distributions as $dist) {
            if (!$dist->asn_profile_id) {
                continue;
            }

            // Cek apakah assignment saat ini sudah aktif dan sesuai dengan target
            if ($dist->assignment_status === 'active') {
                if (!$dist->child_id && !$dist->pregnant_mother_id) {
                    continue;
                }

                $matchesCurrent = DB::table('assignment_items')
                    ->where('assignment_id', $dist->assignment_id)
                    ->where(function ($q) use ($dist) {
                        if ($dist->child_id) {
                            $q->where('child_id', $dist->child_id);
                        }
                        if ($dist->pregnant_mother_id) {
                            $q->orWhere('pregnant_mother_id', $dist->pregnant_mother_id);
                        }
                    })
                    ->exists();

                if ($matchesCurrent) {
                    continue;
                }
            }

            $newAssignmentId = null;

            if ($dist->child_id) {
                $newAssignmentId = DB::table('assignments as na')
                    ->join('assignment_items as nai', 'na.id', '=', 'nai.assignment_id')
                    ->where('na.asn_profile_id', $dist->asn_profile_id)
                    ->where('na.status', 'active')
                    ->where('nai.child_id', $dist->child_id)
                    ->orderByDesc('na.id')
                    ->value('na.id');
            }

            if (!$newAssignmentId && $dist->pregnant_mother_id) {
                $newAssignmentId = DB::table('assignments as na')
                    ->join('assignment_items as nai', 'na.id', '=', 'nai.assignment_id')
                    ->where('na.asn_profile_id', $dist->asn_profile_id)
                    ->where('na.status', 'active')
                    ->where('nai.pregnant_mother_id', $dist->pregnant_mother_id)
                    ->orderByDesc('na.id')
                    ->value('na.id');
            }

            if (!$newAssignmentId && $dist->family_id && $dist->assignment_status !== 'active') {
                $newAssignmentId = DB::table('assignments')
                    ->where('asn_profile_id', $dist->asn_profile_id)
                    ->where('family_id', $dist->family_id)
                    ->where('status', 'active')
                    ->orderByDesc('id')
                    ->value('id');
            }

            if ($newAssignmentId && (int) $newAssignmentId !== (int) $dist->assignment_id) {
                DB::table('egg_distributions')
                    ->where('id', $dist->id)
                    ->update(['assignment_id' => $newAssignmentId]);
            }
        }
    }

    public function down(): void
    {
        // Perbaikan sinkronisasi data bersifat aman dan tidak perlu dikembalikan.
    }
};
