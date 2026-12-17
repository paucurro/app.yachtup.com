<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum Role: string
{
    use HasOptions;

    case Admin = 'admin';
    case Office = 'oficina';
    case Technician = 'tecnico';

    public function label(): string
    {
        return match ($this) {
            self::Admin => __('Administrator'),
            self::Office => __('Office'),
            self::Technician => __('Technician'),
        };
    }

    /**
     * Admin and office staff manage clients, boats, jobs, calendar and billing.
     */
    public function canAccessOffice(): bool
    {
        return $this === self::Admin || $this === self::Office;
    }

    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }

    public function isTechnician(): bool
    {
        return $this === self::Technician;
    }
}
