<?php

namespace App\Actions\Reports;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ReopenReport
{
    /**
     * Back to draft so the technician can fix it. A signature no longer matches the
     * content, so it is dropped with its PDF; the log keeps who had signed and when.
     */
    public function handle(Report $report, User $by): Report
    {
        $previous = [
            'status' => $report->status->value,
            'signed_by' => $report->signed_by,
            'signed_at' => $report->signed_at?->toIso8601String(),
        ];
        $files = array_filter([$report->signature_path, $report->pdf_path]);

        DB::transaction(function () use ($report, $by, $previous) {
            $report->forceFill([
                'status' => ReportStatus::Draft,
                'submitted_at' => null,
                'signature_path' => null,
                'signed_by' => null,
                'signed_at' => null,
                'pdf_path' => null,
                'reopened_at' => now(),
                'reopened_by' => $by->id,
            ])->save();

            $report->log('reopened', $by, $previous);
        });

        Storage::disk('local')->delete($files);

        return $report;
    }
}
