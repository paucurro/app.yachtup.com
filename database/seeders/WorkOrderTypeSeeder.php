<?php

namespace Database\Seeders;

use App\Enums\WorkOrderTypeMode;
use App\Models\WorkOrderType;
use Illuminate\Database\Seeder;

class WorkOrderTypeSeeder extends Seeder
{
    /**
     * Usual jobs of a repair yard in the Balearics.
     */
    public function run(): void
    {
        $types = [
            ['Mantenimiento de motor', '#2563eb', [
                ['key' => 'horas_motor', 'label' => 'Horas de motor', 'type' => 'numero', 'required' => true],
                ['key' => 'cambio_aceite', 'label' => 'Cambio de aceite', 'type' => 'casilla', 'required' => false],
                ['key' => 'cambio_filtros', 'label' => 'Cambio de filtros', 'type' => 'casilla', 'required' => false],
                ['key' => 'impulsor', 'label' => 'Impulsor de la bomba de agua', 'type' => 'selector', 'required' => true, 'options' => ['Correcto', 'Desgastado', 'Sustituido']],
                ['key' => 'anodos', 'label' => 'Ánodos', 'type' => 'selector', 'required' => true, 'options' => ['Correctos', 'Desgastados', 'Sustituidos']],
                ['key' => 'observaciones', 'label' => 'Observaciones', 'type' => 'texto', 'required' => false],
            ]],
            ['Antifouling y obra viva', '#b91c1c', [
                ['key' => 'superficie_m2', 'label' => 'Superficie (m²)', 'type' => 'numero', 'required' => true],
                ['key' => 'capas', 'label' => 'Capas aplicadas', 'type' => 'numero', 'required' => true],
                ['key' => 'producto', 'label' => 'Producto', 'type' => 'texto', 'required' => true],
                ['key' => 'color', 'label' => 'Color', 'type' => 'selector', 'required' => false, 'options' => ['Negro', 'Azul', 'Rojo', 'Blanco']],
                ['key' => 'lijado', 'label' => 'Lijado previo', 'type' => 'casilla', 'required' => false],
            ]],
            ['Revisión de invernaje', '#0f766e', [
                ['key' => 'motor_invernado', 'label' => 'Motor invernado', 'type' => 'casilla', 'required' => true],
                ['key' => 'baterias', 'label' => 'Estado de las baterías', 'type' => 'selector', 'required' => true, 'options' => ['Bien', 'Carga baja', 'Sustituir']],
                ['key' => 'lona', 'label' => 'Lona colocada', 'type' => 'casilla', 'required' => false],
                ['key' => 'observaciones', 'label' => 'Observaciones', 'type' => 'texto', 'required' => false],
            ]],
            ['Electricidad', '#ca8a04', null],
            ['Electrónica y navegación', '#7c3aed', null],
            ['Fontanería y sanitarios', '#0891b2', null],
            ['Reparación general', '#475569', null],
        ];

        foreach ($types as [$name, $color, $fields]) {
            WorkOrderType::query()->updateOrCreate(['name' => $name], [
                'color' => $color,
                'mode' => $fields === null ? WorkOrderTypeMode::FreeText : WorkOrderTypeMode::Fields,
                'fields_schema' => $fields,
                'active' => true,
            ]);
        }
    }
}
