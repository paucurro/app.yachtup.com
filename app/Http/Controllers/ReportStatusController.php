<?php

namespace App\Http\Controllers;

use App\Actions\Reports\ReopenReport;
use App\Actions\Reports\SignReport;
use App\Actions\Reports\SubmitReport;
use App\Http\Requests\Reports\SignReportRequest;
use App\Http\Requests\Reports\SubmitReportRequest;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use App\Services\ReportPdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Life of a report: sent, signed, reopened; and its PDF.
 */
class ReportStatusController extends Controller
{
    public function submit(SubmitReportRequest $request, Report $report, SubmitReport $submitReport): ReportResource
    {
        $submitReport->handle($report, $request->user());

        return ReportResource::forPage($report);
    }

    public function sign(SignReportRequest $request, Report $report, SignReport $signReport): ReportResource
    {
        $png = $request->signaturePng() ?? throw ValidationException::withMessages([
            'signature' => __('The signature could not be read. Sign again.'),
        ]);

        $signReport->handle(
            $report,
            $png,
            $request->string('signed_by')->toString(),
            $request->boolean('send_email') ? $request->string('email')->toString() : null,
            $request->user(),
        );

        return ReportResource::forPage($report);
    }

    public function reopen(Request $request, Report $report, ReopenReport $reopenReport): RedirectResponse
    {
        Gate::authorize('reopen', $report);

        $reopenReport->handle($report, $request->user());

        $this->toast(__('Report reopened. The technician can change it again.'));

        return back();
    }

    public function pdf(Report $report, ReportPdf $reportPdf): Response
    {
        Gate::authorize('view', $report);
        abort_unless($report->isSigned(), 404);

        $name = $reportPdf->fileName($report);

        if ($report->pdf_path && Storage::disk('local')->exists($report->pdf_path)) {
            return Storage::disk('local')->response($report->pdf_path, $name, ['Content-Type' => 'application/pdf'], 'inline');
        }

        return response($reportPdf->render($report), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$name}\"",
        ]);
    }
}
