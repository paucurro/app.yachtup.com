<?php

namespace App\Actions\WorkOrderTypes;

use App\Enums\FieldType;
use App\Enums\WorkOrderTypeMode;
use App\Models\WorkOrderType;
use Illuminate\Support\Str;

/**
 * Creates or updates a job type and builds its report form.
 *
 * Each field gets a key from its first label. The key is kept when the field
 * is edited, so answers already saved in reports still match their field.
 */
class SaveWorkOrderType
{
    /**
     * @param  array{name: string, color: string, mode: string, active: bool, fields?: list<array{key?: string|null, label: string, type: string, required: bool, options?: list<string>}>}  $data
     */
    public function handle(array $data, ?WorkOrderType $workOrderType = null): WorkOrderType
    {
        $workOrderType ??= new WorkOrderType;
        $mode = WorkOrderTypeMode::from($data['mode']);

        $workOrderType->fill([
            'name' => $data['name'],
            'color' => $data['color'],
            'mode' => $mode,
            'active' => $data['active'],
            'fields_schema' => $mode === WorkOrderTypeMode::Fields
                ? $this->schema($data['fields'] ?? [], $workOrderType->fields_schema ?? [])
                : null,
        ])->save();

        return $workOrderType;
    }

    /**
     * @param  list<array{key?: string|null, label: string, type: string, required: bool, options?: list<string>}>  $fields
     * @param  array<int, array<string, mixed>>  $currentSchema
     * @return list<array{key: string, label: string, type: string, required: bool, options?: list<string>}>
     */
    private function schema(array $fields, array $currentSchema): array
    {
        $existingKeys = array_values(array_filter(array_column($currentSchema, 'key'), 'is_string'));
        $usedKeys = [];
        $schema = [];

        foreach ($fields as $field) {
            $key = $field['key'] ?? null;

            if (! is_string($key) || ! in_array($key, $existingKeys, true) || in_array($key, $usedKeys, true)) {
                $key = $this->newKey($field['label'], [...$existingKeys, ...$usedKeys]);
            }

            $usedKeys[] = $key;

            $entry = [
                'key' => $key,
                'label' => $field['label'],
                'type' => $field['type'],
                'required' => (bool) $field['required'],
            ];

            if ($field['type'] === FieldType::Select->value) {
                $entry['options'] = $field['options'] ?? [];
            }

            $schema[] = $entry;
        }

        return $schema;
    }

    /**
     * @param  list<string>  $takenKeys
     */
    private function newKey(string $label, array $takenKeys): string
    {
        $base = Str::limit(Str::slug($label, '_'), 50, '') ?: 'campo';
        $key = $base;

        for ($suffix = 2; in_array($key, $takenKeys, true); $suffix++) {
            $key = "{$base}_{$suffix}";
        }

        return $key;
    }
}
