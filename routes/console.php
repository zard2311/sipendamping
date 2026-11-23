<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('asn:reset-assignments', function () {
    $this->info('Mereset seluruh penugasan sasaran pendampingan ASN...');

    $totalAssignments = \App\Models\Assignment::count();

    \Illuminate\Support\Facades\DB::statement('PRAGMA foreign_keys = ON;');
    \App\Models\Assignment::query()->delete();

    $totalAsn = \App\Models\AsnProfile::count();
    $unassignedAsn = \App\Models\AsnProfile::whereDoesntHave('activeAssignments')->count();

    $this->info("Berhasil! {$totalAssignments} penugasan telah dihapus.");
    $this->info("Status saat ini: {$unassignedAsn} dari {$totalAsn} ASN belum memilih sasaran (100% reset).");
})->purpose('Reset seluruh sasaran pendampingan ASN sehingga semua ASN kembali berstatus belum memilih sasaran');
