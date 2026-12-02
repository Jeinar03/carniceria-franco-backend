<?php

namespace App\Http\Livewire\Estudio;

use Livewire\Component;

/**
 * Estudio de indicadores O1 (antes) vs O2 (despues) del Libro Maestro.
 *
 * Solo muestra: los datos viven en resources/data/estudio-o1-o2.json
 * (sacados del Excel) y no se leen ni se escriben en la base de datos,
 * asi que no afectan ventas, pedidos ni el dashboard del dia a dia.
 */
class EstudioController extends Component
{
    public static function datos(): array
    {
        $ruta = resource_path('data/estudio-o1-o2.json');

        return json_decode(file_get_contents($ruta), true) ?? [];
    }

    public static function promedio(array $valores): float
    {
        $valores = array_filter($valores, 'is_numeric');

        return $valores ? array_sum($valores) / count($valores) : 0;
    }

    public function render()
    {
        return view('livewire.estudio.component', [
            'estudio' => self::datos(),
        ])->extends('layouts.theme.app')
            ->section('content');
    }
}
