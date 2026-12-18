<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * A report is written as a draft, sent to the office and signed by the client.
 */
enum ReportStatus: string
{
    use HasOptions;

    case Draft = 'borrador';
    case Submitted = 'enviado';
    case Signed = 'firmado';

    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::Submitted => __('Sent'),
            self::Signed => __('Signed'),
        };
    }

    /**
     * Badge colour; the label is always shown next to it.
     *
     * @return 'neutral'|'info'|'success'|'warning'|'danger'
     */
    public function tone(): string
    {
        return match ($this) {
            self::Draft => 'warning',
            self::Submitted => 'info',
            self::Signed => 'success',
        };
    }
}
