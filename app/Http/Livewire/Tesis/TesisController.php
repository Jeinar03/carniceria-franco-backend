<?php

namespace App\Http\Livewire\Tesis;

use App\Support\TesisDatos;
use Livewire\Component;

/**
 * Seccion de la tesis: muestra la mejora antes y despues por indicador de la
 * tabla de operacionalizacion. Solo lectura, sin consultas a la base.
 */
class TesisController extends Component
{
    public string $informante = 'clientes';

    public function verInformante(string $informante): void
    {
        $this->informante = in_array($informante, ['clientes', 'trabajadores'], true) ? $informante : 'clientes';
    }

    public function render()
    {
        return view('livewire.tesis.tesis-controller', [
            'datos' => TesisDatos::cargar(),
        ])->extends('layouts.theme.app')
            ->section('content');
    }
}
