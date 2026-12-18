<?php

namespace App\Actions\Reports;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use App\Notifications\SignedReportNotification;
use App\Services\ReportPdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class SignReport
{
    public function __construct(private ReportPdf $pdf) {}

    /**
     * Keep the client's signature, lock the report, store its PDF and, if asked,
     * email it to the client (queued).
     */
    public function handle(Report $report, string $signaturePng, string $signedBy, ?string $email, User $by): Report
    {
        $signaturePath = "reports/{$report->id}/firma.png";
        Storage::disk('local')->put($signaturePath, $signaturePng);

        DB::transaction(function () use ($report, $signaturePath, $signedBy, $by) {
            $report->forceFill([
                'status' => ReportStatus::Signed,
                'submitted_at' => $report->submitted_at ?? now(),
                'signature_path' => $signaturePath,
                'signed_by' => trim($signedBy),
                'signed_at' => now(),
            ])->save();

            $report->log('signed', $by, ['signed_by' => trim($signedBy)]);
        });

        $report->forceFill(['pdf_path' => $this->pdf->store($report)])->save();

        if ($email) {
            Notification::route('mail', $email)->notify(new SignedReportNotification($report));
            $report->log('emailed', $by, ['email' => $email]);
        }

        return $report;
    }
}
