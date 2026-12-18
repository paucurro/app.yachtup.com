<?php

namespace App\Actions\Reports;

use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\User;

class SubmitReport
{
    /**
     * The technician hands the report to the office; it can no longer be edited by them.
     */
    public function handle(Report $report, User $by): Report
    {
        $report->forceFill(['status' => ReportStatus::Submitted, 'submitted_at' => now()])->save();
        $report->log('submitted', $by);

        return $report;
    }
}
