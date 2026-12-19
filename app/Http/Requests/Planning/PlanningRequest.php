<?php

namespace App\Http\Requests\Planning;

use App\Enums\Role;
use App\Http\Requests\FormRequest;
use App\Models\WorkOrder;
use App\Services\PlanningConflicts;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Shared checks when planning technicians: an absence that blocks planning stops the
 * request, unless an admin forces it and says why. Warnings never stop it.
 */
abstract class PlanningRequest extends FormRequest
{
    /**
     * @return list<int>
     */
    abstract public function userIds(): array;

    /**
     * @return list<CarbonImmutable>
     */
    abstract public function dates(): array;

    abstract protected function workOrder(): WorkOrder;

    /**
     * Field that shows the "can't plan" error.
     */
    protected function conflictKey(): string
    {
        return 'user_ids';
    }

    protected function ignoredAssignmentId(): ?int
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function timeRules(): array
    {
        return [
            'starts_at' => ['nullable', 'date_format:H:i', 'required_with:ends_at'],
            'ends_at' => ['nullable', 'date_format:H:i', 'required_with:starts_at', 'after:starts_at'],
            'force_reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return list<mixed>
     */
    protected function technicianRule(): array
    {
        return ['required', 'integer', Rule::exists('users', 'id')->where('role', Role::Technician->value)->where('active', true)];
    }

    public function startsAt(): ?string
    {
        return $this->filled('starts_at') ? $this->string('starts_at')->toString() : null;
    }

    public function endsAt(): ?string
    {
        return $this->filled('ends_at') ? $this->string('ends_at')->toString() : null;
    }

    public function forceReason(): ?string
    {
        return $this->filled('force_reason') ? trim($this->string('force_reason')->toString()) : null;
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! $this->workOrder()->canBePlanned()) {
                    $validator->errors()->add($this->conflictKey(), __('A finished job can no longer be planned.'));

                    return;
                }

                if ($this->dates() === []) {
                    $validator->errors()->add('from', __('Every day chosen is a Saturday or a Sunday.'));

                    return;
                }

                $blocking = array_values(array_filter(
                    app(PlanningConflicts::class)->check(
                        $this->userIds(),
                        $this->dates(),
                        $this->startsAt(),
                        $this->endsAt(),
                        $this->workOrder()->id,
                        $this->ignoredAssignmentId(),
                    ),
                    fn (array $conflict) => $conflict['blocking'],
                ));

                if ($blocking === []) {
                    return;
                }

                if (! $this->user()->role->isAdmin()) {
                    $validator->errors()->add($this->conflictKey(), implode(' ', array_column($blocking, 'message')).' '.__('Only an admin can force it.'));

                    return;
                }

                if ($this->forceReason() === null) {
                    $validator->errors()->add('force_reason', __('Say why you are planning over the absence.'));
                }
            },
        ];
    }
}
