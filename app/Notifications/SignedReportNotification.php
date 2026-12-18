<?php

namespace App\Notifications;

use App\Models\Report;
use App\Services\ReportPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Attachment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The signed report, as a PDF, to the client's email. Queued: the technician does not wait.
 */
class SignedReportNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Report $report)
    {
        $this->locale(config('app.locale'));
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $report = $this->report->loadMissing(['workOrder.boat']);
        $message = (new MailMessage)
            ->subject(__('Work report :code · :boat', ['code' => $report->workOrder->code, 'boat' => $report->workOrder->boat->name]))
            ->greeting(__('Hello'))
            ->line(__('Attached is the work report for :boat of :date, signed by :name.', [
                'boat' => $report->workOrder->boat->name,
                'date' => $report->date->isoFormat('LL'),
                'name' => $report->signed_by,
            ]))
            ->line(__('Thank you for trusting us.'));

        if ($report->pdf_path) {
            $message->attach(
                Attachment::fromStorageDisk('local', $report->pdf_path)
                    ->as(app(ReportPdf::class)->fileName($report))
                    ->withMime('application/pdf'),
            );
        }

        return $message;
    }
}
