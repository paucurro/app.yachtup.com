<?php

namespace App\Services;

use App\Enums\FieldType;
use App\Models\WorkOrderType;
use Illuminate\Validation\Rule;

/**
 * Validation and cleaning of a report's answers from the form of its job type.
 * Drafts accept empty answers; required fields are checked when the report is sent.
 */
class ReportAnswers
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(WorkOrderType $type, bool $enforceRequired): array
    {
        $rules = ['answers' => ['nullable', 'array']];

        foreach ($type->fields_schema ?? [] as $field) {
            $presence = $enforceRequired && $field['required']
                ? ($field['type'] === FieldType::Checkbox->value ? 'accepted' : 'required')
                : 'nullable';

            $rules["answers.{$field['key']}"] = [$presence, ...match (FieldType::tryFrom($field['type'])) {
                FieldType::Number => ['numeric', 'between:-9999999,9999999'],
                FieldType::Select => ['string', Rule::in($field['options'] ?? [])],
                FieldType::Checkbox => ['boolean'],
                default => ['string', 'max:2000'],
            }];
        }

        return $rules;
    }

    /**
     * Field labels for the error messages.
     *
     * @return array<string, string>
     */
    public function attributes(WorkOrderType $type): array
    {
        $attributes = [];

        foreach ($type->fields_schema ?? [] as $field) {
            $attributes["answers.{$field['key']}"] = $field['label'];
        }

        return $attributes;
    }

    /**
     * Only the fields of the form, with their proper type.
     *
     * @param  array<string, mixed>  $answers
     * @return array<string, string|int|float|bool|null>
     */
    public function clean(WorkOrderType $type, array $answers): array
    {
        $clean = [];

        foreach ($type->fields_schema ?? [] as $field) {
            $value = $answers[$field['key']] ?? null;

            $clean[$field['key']] = match (true) {
                $value === null || $value === '' => null,
                $field['type'] === FieldType::Number->value => is_numeric($value) ? $value + 0 : null,
                $field['type'] === FieldType::Checkbox->value => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                is_scalar($value) => trim((string) $value),
                default => null,
            };
        }

        return $clean;
    }
}
