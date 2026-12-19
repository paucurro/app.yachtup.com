<?php

namespace App\Http\Requests\Hours;

use App\Enums\Role;
use App\Http\Requests\FormRequest;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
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
        return $this->day('from') ?? CarbonImmutable::today()->startOfMonth();
    }

    public function to(): CarbonImmutable
    {
        return $this->day('to') ?? $this->from()->endOfMonth()->startOfDay();
    }

    /**
     * The day in the query, or null when it is missing or not a Y-m-d date (the rules
     * then report it; the rules themselves need a day to build the one-year limit).
     */
    private function day(string $key): ?CarbonImmutable
    {
        $value = $this->query($key);

        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('Y-m-d', $value)?->startOfDay();
        } catch (InvalidFormatException) {
            return null;
        }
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
