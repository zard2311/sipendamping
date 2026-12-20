<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Services\AsnReportDocxService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AsnReportController extends Controller
{
    private function getAssignmentsForUser(Request $request)
    {
        $user = Auth::user()->load(['asnProfile.opd', 'asnProfile.jabatan']);
        $asn = $user->asnProfile;

        if (!$asn) {
            return [$user, collect()];
        }

        $query = Assignment::where('asn_profile_id', $asn->id)
            ->where('status', 'active')
            ->with([
                'family.village.subDistrict.district',
                'items.child.member',
                'items.pregnantMother.member',
                'eggDistributions',
                'visits',
                'checklistAssessments',
            ]);

        if ($request->filled('assignment_id')) {
            $query->where('id', (int) $request->query('assignment_id'));
        }

        return [$user, $query->get()];
    }

    public function index(Request $request)
    {
        [$user, $assignments] = $this->getAssignmentsForUser($request);

        return view('reports.asn_summary', [
            'user' => $user,
            'asn' => $user->asnProfile,
            'assignments' => $assignments,
        ]);
    }

    public function downloadPdf(Request $request)
    {
        [$user, $assignments] = $this->getAssignmentsForUser($request);
        $isSingle = $request->filled('assignment_id') && $assignments->count() === 1;
        $title = $isSingle
            ? 'REPORT SUMMARY PENDAMPINGAN PER SASARAN'
            : 'REPORT SUMMARY GABUNGAN PENDAMPINGAN ASN';

        $pdf = Pdf::loadView('reports.asn_summary_pdf', [
            'user' => $user,
            'asn' => $user->asnProfile,
            'assignments' => $assignments,
            'title' => $title,
        ])->setPaper('a4', 'portrait');

        $suffix = $isSingle ? 'sasaran_' . $request->query('assignment_id') : 'gabungan';
        return $pdf->download("report_summary_asn_{$suffix}_" . date('Ymd') . '.pdf');
    }

    public function downloadDocx(Request $request, AsnReportDocxService $docxService)
    {
        [$user, $assignments] = $this->getAssignmentsForUser($request);
        $isSingle = $request->filled('assignment_id') && $assignments->count() === 1;
        $title = $isSingle
            ? 'REPORT SUMMARY PENDAMPINGAN PER SASARAN'
            : 'REPORT SUMMARY GABUNGAN PENDAMPINGAN ASN';

        $filePath = $docxService->generate($user, $assignments, $title);
        $suffix = $isSingle ? 'sasaran_' . $request->query('assignment_id') : 'gabungan';

        return response()->download($filePath, "report_summary_asn_{$suffix}_" . date('Ymd') . '.docx')
            ->deleteFileAfterSend(true);
    }
}
