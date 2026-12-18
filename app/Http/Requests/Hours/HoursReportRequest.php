<?php

namespace App\Http\Requests\Hours;

use App\Enums\Role;
use App\Http\Requests\FormRequest;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;

/**
 * Period (a year at most), technician and grouping of the hours report.
 * Without dates it shows the current month.
 */
class HoursReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role->canAccessOffice();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:'.$this->from()->addYear()->toDateString()],
            'user' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', Role::Technician->value)],
            'group' => ['nullable', Rule::in(['technician', 'job'])],
        ];
    }

    public function from(): CarbonImmutable
    {
        $from = $this->query('from');

        return is_string($from) && $from !== '' && ($date = CarbonImmutable::createFromFormat('Y-m-d', $from)) !== null
            ? $date->startOfDay()
            : CarbonImmutable::today()->startOfMonth();
    }

    public function to(): CarbonImmutable
    {
        $to = $this->query('to');

        return is_string($to) && $to !== '' && ($date = CarbonImmutable::createFromFormat('Y-m-d', $to)) !== null
            ? $date->startOfDay()
            : $this->from()->endOfMonth()->startOfDay();
    }

    public function userId(): ?int
    {
        return $this->integer('user') ?: null;
    }

    public function groupBy(): string
    {
        return $this->query('group') === 'job' ? 'job' : 'technician';
    }
}
