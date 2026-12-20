<?php

namespace Database\Seeders;

use App\Enums\WorkOrderTypeMode;
use App\Models\WorkOrderType;
use Illuminate\Database\Seeder;

class WorkOrderTypeSeeder extends Seeder
{
    /**
     * The yard works on engines (service, repairs and rebuilds), gearboxes, electronic
     * controls, transmissions, thrusters, stabilisers, generators and onboard electrics.
     */
    public function run(): void
    {
        $types = [
            ['Mantenimiento de motor', '#2563eb', [
                ['key' => 'horas_motor', 'label' => 'Horas de motor', 'type' => 'numero', 'required' => true],
                ['key' => 'cambio_aceite', 'label' => 'Cambio de aceite', 'type' => 'casilla', 'required' => false],
                ['key' => 'cambio_filtros', 'label' => 'Cambio de filtros', 'type' => 'casilla', 'required' => false],
                ['key' => 'impulsor', 'label' => 'Impulsor de la bomba de agua', 'type' => 'selector', 'required' => true, 'options' => ['Correcto', 'Desgastado', 'Sustituido']],
                ['key' => 'correas', 'label' => 'Correas', 'type' => 'selector', 'required' => true, 'options' => ['Correctas', 'Tensadas', 'Sustituidas']],
                ['key' => 'anodos', 'label' => 'Ánodos', 'type' => 'selector', 'required' => true, 'options' => ['Correctos', 'Desgastados', 'Sustituidos']],
                ['key' => 'observaciones', 'label' => 'Observaciones', 'type' => 'texto', 'required' => false],
            ]],
            ['Reparación de motor', '#dc2626', [
                ['key' => 'horas_motor', 'label' => 'Horas de motor', 'type' => 'numero', 'required' => true],
                ['key' => 'averia', 'label' => 'Avería encontrada', 'type' => 'texto', 'required' => true],
                ['key' => 'reparacion', 'label' => 'Reparación realizada', 'type' => 'texto', 'required' => true],
                ['key' => 'prueba_motor', 'label' => 'Prueba de motor', 'type' => 'selector', 'required' => true, 'options' => ['En puerto', 'Navegando', 'Pendiente']],
                ['key' => 'observaciones', 'label' => 'Observaciones', 'type' => 'texto', 'required' => false],
            ]],
            ['Reconstrucción de motor', '#9f1239', [
                ['key' => 'horas_motor', 'label' => 'Horas de motor', 'type' => 'numero', 'required' => true],
                ['key' => 'alcance', 'label' => 'Alcance', 'type' => 'selector', 'required' => true, 'options' => ['Culata', 'Parcial', 'Completa']],
                ['key' => 'piezas', 'label' => 'Piezas sustituidas', 'type' => 'texto', 'required' => true],
                ['key' => 'medidas', 'label' => 'Medidas y tolerancias', 'type' => 'texto', 'required' => false],
                ['key' => 'prueba_motor', 'label' => 'Prueba de motor', 'type' => 'selector', 'required' => true, 'options' => ['En puerto', 'Navegando', 'Pendiente']],
                ['key' => 'observaciones', 'label' => 'Observaciones', 'type' => 'texto', 'required' => false],
            ]],
            ['Cambio de reductora', '#ea580c', [
                ['key' => 'horas_motor', 'label' => 'Horas de motor', 'type' => 'numero', 'required' => true],
                ['key' => 'reductora_retirada', 'label' => 'Reductora retirada (modelo y n.º de serie)', 'type' => 'texto', 'required' => true],
                ['key' => 'reductora_nueva', 'label' => 'Reductora nueva (modelo y n.º de serie)', 'type' => 'texto', 'required' => true],
                ['key' => 'aceite_reductora', 'label' => 'Aceite de reductora (litros)', 'type' => 'numero', 'required' => true],
                ['key' => 'alineacion_eje', 'label' => 'Alineación del eje comprobada', 'type' => 'casilla', 'required' => true],
                ['key' => 'prueba_motor', 'label' => 'Prueba de motor', 'type' => 'selector', 'required' => true, 'options' => ['En puerto', 'Navegando', 'Pendiente']],
                ['key' => 'observaciones', 'label' => 'Observaciones', 'type' => 'texto', 'required' => false],
            ]],
            ['Mandos electrónicos', '#4f46e5', [
                ['key' => 'sistema', 'label' => 'Sistema', 'type' => 'selector', 'required' => true, 'options' => ['ZF SmartCommand', 'ZF ClearCommand', 'Twin Disc EC300', 'Volvo EVC', 'Otro']],
                ['key' => 'codigos_error', 'label' => 'Códigos de error', 'type' => 'texto', 'required' => false],
                ['key' => 'calibracion', 'label' => 'Calibración realizada', 'type' => 'casilla', 'required' => false],
                ['key' => 'prueba_mandos', 'label' => 'Prueba de mandos', 'type' => 'selector', 'required' => true, 'options' => ['En puerto', 'Navegando', 'Pendiente']],
                ['key' => 'observaciones', 'label' => 'Observaciones', 'type' => 'texto', 'required' => false],
            ]],
            ['Mantenimiento de transmisión', '#0f766e', [
                ['key' => 'tipo', 'label' => 'Transmisión', 'type' => 'selector', 'required' => true, 'options' => ['Línea de eje', 'Saildrive', 'Cola (Z-drive)', 'IPS']],
                ['key' => 'cambio_aceite', 'label' => 'Cambio de aceite', 'type' => 'casilla', 'required' => false],
                ['key' => 'fuelles_reten', 'label' => 'Fuelles y retenes', 'type' => 'selector', 'required' => true, 'options' => ['Correctos', 'Desgastados', 'Sustituidos']],
                ['key' => 'anodos', 'label' => 'Ánodos', 'type' => 'selector', 'required' => true, 'options' => ['Correctos', 'Desgastados', 'Sustituidos']],
                ['key' => 'observaciones', 'label' => 'Observaciones', 'type' => 'texto', 'required' => false],
            ]],
            ['Hélices de maniobra', '#0369a1', [
                ['key' => 'posicion', 'label' => 'Hélice', 'type' => 'selector', 'required' => true, 'options' => ['Proa', 'Popa', 'Proa y popa']],
                ['key' => 'accionamiento', 'label' => 'Accionamiento', 'type' => 'selector', 'required' => true, 'options' => ['Eléctrico', 'Hidráulico']],
                ['key' => 'helice_pasador', 'label' => 'Hélice y pasador', 'type' => 'selector', 'required' => true, 'options' => ['Correctos', 'Desgastados', 'Sustituidos']],
                ['key' => 'escobillas', 'label' => 'Escobillas del motor', 'type' => 'selector', 'required' => false, 'options' => ['Correctas', 'Desgastadas', 'Sustituidas']],
                ['key' => 'anodo', 'label' => 'Ánodo', 'type' => 'selector', 'required' => true, 'options' => ['Correcto', 'Desgastado', 'Sustituido']],
                ['key' => 'prueba_empuje', 'label' => 'Prueba de empuje', 'type' => 'casilla', 'required' => false],
                ['key' => 'observaciones', 'label' => 'Observaciones', 'type' => 'texto', 'required' => false],
            ]],
            ['Estabilizadores', '#15803d', [
                ['key' => 'tipo', 'label' => 'Estabilizador', 'type' => 'selector', 'required' => true, 'options' => ['Aletas', 'Giroscópico']],
                ['key' => 'horas', 'label' => 'Horas del estabilizador', 'type' => 'numero', 'required' => false],
                ['key' => 'trabajo', 'label' => 'Trabajo realizado', 'type' => 'selector', 'required' => true, 'options' => ['Mantenimiento', 'Reparación', 'Instalación']],
                ['key' => 'aceite_refrigerante', 'label' => 'Cambio de aceite o refrigerante', 'type' => 'casilla', 'required' => false],
                ['key' => 'prueba', 'label' => 'Prueba', 'type' => 'selector', 'required' => true, 'options' => ['En puerto', 'Navegando', 'Pendiente']],
                ['key' => 'observaciones', 'label' => 'Observaciones', 'type' => 'texto', 'required' => false],
            ]],
            ['Mantenimiento de generador', '#7c2d12', [
                ['key' => 'horas_generador', 'label' => 'Horas de generador', 'type' => 'numero', 'required' => true],
                ['key' => 'cambio_aceite', 'label' => 'Cambio de aceite', 'type' => 'casilla', 'required' => false],
                ['key' => 'cambio_filtros', 'label' => 'Cambio de filtros', 'type' => 'casilla', 'required' => false],
                ['key' => 'impulsor', 'label' => 'Impulsor de la bomba de agua', 'type' => 'selector', 'required' => true, 'options' => ['Correcto', 'Desgastado', 'Sustituido']],
                ['key' => 'prueba_carga', 'label' => 'Prueba con carga', 'type' => 'casilla', 'required' => true],
                ['key' => 'observaciones', 'label' => 'Observaciones', 'type' => 'texto', 'required' => false],
            ]],
            ['Electrónica y navegación', '#7c3aed', null],
            ['Electricidad y baterías', '#ca8a04', null],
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
