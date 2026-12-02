<?php

namespace App\Http\Controllers\Citizen;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCaseReportRequest;
use App\Services\CaseReportSubmissionService;
use App\Services\UploadLimits;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request, UploadLimits $uploadLimits): View
    {
        abort_unless($request->user()->role === 'ciudadano', 403, 'Esta sección es exclusiva para ciudadanos.');
        $reports = $request->user()->caseReports()->latest()->paginate(8);
        ['maxFileBytes' => $maxFileBytes, 'maxTotalBytes' => $maxTotalBytes] = $uploadLimits->forForms();

        return view('citizen.reports.index', compact('reports', 'maxFileBytes', 'maxTotalBytes'));
    }

    public function store(StoreCaseReportRequest $request, CaseReportSubmissionService $submission): RedirectResponse
    {
        $submission->create(
            $request->user(),
            $request->validated(),
            $request->file('evidencias', []),
        );

        return redirect()->route('ciudadano.reportes')->with('status', 'Caso reportado correctamente.');
    }
}
