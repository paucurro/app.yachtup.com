<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * The three lists of the billing page, one per status at the end of a job's life.
 */
enum BillingTab: string
{
    use HasOptions;

    case ToInvoice = 'por_facturar';
    case ToCollect = 'por_cobrar';
    case Collected = 'cobrados';

    public function label(): string
    {
        return match ($this) {
            self::ToInvoice => __('To invoice'),
            self::ToCollect => __('To collect'),
            self::Collected => __('Collected'),
        };
    }

    public function status(): WorkOrderStatus
    {
        return match ($this) {
            self::ToInvoice => WorkOrderStatus::Finished,
            self::ToCollect => WorkOrderStatus::Invoiced,
            self::Collected => WorkOrderStatus::Paid,
        };
    }
}
