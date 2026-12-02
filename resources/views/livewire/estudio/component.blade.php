@php
    use App\Http\Livewire\Estudio\EstudioController as Estudio;

    $porcentaje = fn ($v) => is_numeric($v) ? number_format($v * 100, 1) . '%' : $v;
    $mostrarValor = function ($fila, $campo) use ($porcentaje) {
        $v = $fila[$campo];
        if (!is_numeric($v)) return $v;
        if ($fila['unidad'] === '%') return $porcentaje($v);
        if ($fila['unidad'] === '$ MXN') return '$' . number_format($v, 2);
        return new \Illuminate\Support\HtmlString(e(number_format($v, 2)) . ' <small class="estudio-unidad">' . e($fila['unidad']) . '</small>');
    };
    $mediciones = ['o1' => $estudio['o1'], 'o2' => $estudio['o2']];
@endphp
<div>
    <div class="row layout-top-spacing mt-4">
        <div class="col-sm-12">
            <div class="widget estudio-header">
                <div>
                    <h3 class="estudio-title mb-1">{{ $estudio['titulo'] }}</h3>
                    <p class="estudio-subtitle mb-0">
                        Antes: {{ $estudio['o1']['jornadas'] }} · Después: {{ $estudio['o2']['jornadas'] }}
                    </p>
                </div>
                <span class="estudio-badge">Solo consulta · no modifica ventas ni pedidos</span>
            </div>
        </div>
    </div>

    {{-- Indicadores oficiales O1 -> O2 --}}
    <div class="row mt-3">
        @foreach($estudio['indicadores'] as $fila)
            <div class="col-xl-4 col-md-6 col-sm-12 mb-3">
                <div class="estudio-card">
                    <span class="estudio-label">{{ $fila['indicador'] }}</span>
                    <div class="estudio-valores">
                        <span class="estudio-antes">{{ $mostrarValor($fila, 'o1') }}</span>
                        <span class="estudio-flecha">→</span>
                        <strong>{{ $mostrarValor($fila, 'o2') }}</strong>
                        @if(is_numeric($fila['cambio_pct']))
                            <span class="estudio-cambio">{{ $fila['cambio_pct'] > 0 ? '+' : '' }}{{ number_format($fila['cambio_pct'] * 100, 1) }}%</span>
                        @endif
                    </div>
                    <small>{{ $fila['interpretacion'] }}</small>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Graficas --}}
    <div class="row">
        @foreach([
            'chartTiempo' => 'Y-1 · Tiempo medio de atención (min)',
            'chartErrores' => 'Y-2 · Tasa de errores en pedidos (%)',
            'chartVolumen' => 'Y-3 · Pedidos completados por jornada',
            'chartSugerencias' => 'X-1 · Aceptación de sugerencias (%)',
            'chartSatisfaccion' => 'X-2 · Satisfacción del cliente (1 a 5)',
            'chartTicket' => 'X-3 · Ticket promedio ($ MXN)',
        ] as $id => $titulo)
            <div class="col-xl-6 col-lg-12 mb-4">
                <div class="widget estudio-chart">
                    <h4 class="estudio-chart-title">{{ $titulo }}</h4>
                    <div id="{{ $id }}" wire:ignore></div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Comprobacion de hipotesis --}}
    <div class="row">
        <div class="col-sm-12 mb-4">
            <div class="widget estudio-tabla-card">
                <h4 class="estudio-chart-title text-left">Comprobación de hipótesis (t pareada, α = 0.05)</h4>
                <div class="table-responsive">
                    <table class="table table-sm table-striped estudio-tabla">
                        <thead>
                            <tr><th>Informante</th><th>Indicador</th><th>Media O1</th><th>Media O2</th><th>t</th><th>p-valor</th><th>Decisión</th></tr>
                        </thead>
                        <tbody>
                            @foreach($estudio['hipotesis'] as $h)
                                <tr>
                                    <td>{{ $h['informante'] }}</td>
                                    <td>{{ $h['indicador'] }}</td>
                                    <td>{{ number_format($h['o1'], 2) }}</td>
                                    <td>{{ number_format($h['o2'], 2) }}</td>
                                    <td>{{ number_format($h['t'], 2) }}</td>
                                    <td>{{ $h['p'] < 0.0001 ? '< 0.0001' : number_format($h['p'], 4) }}</td>
                                    <td>{{ $h['decision'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Registros O1 y O2 --}}
    <div class="row">
        <div class="col-sm-12 mb-4">
            <div class="widget estudio-tabla-card">
                <ul class="nav nav-tabs estudio-tabs" role="tablist">
                    @foreach($mediciones as $clave => $m)
                        <li class="nav-item">
                            <a class="nav-link {{ $loop->first ? 'active' : '' }}" data-toggle="tab" href="#estudio-{{ $clave }}" role="tab">
                                {{ $m['nombre'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
                <div class="tab-content pt-3">
                    @foreach($mediciones as $clave => $m)
                        <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="estudio-{{ $clave }}" role="tabpanel">
                            <p class="estudio-subtitle-dark">Jornadas: {{ $m['jornadas'] }} · {{ count($m['clientes']) }} clientes · {{ count($m['trabajadores']) }} trabajadores</p>

                            <h5 class="estudio-seccion">Clientes</h5>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped estudio-tabla">
                                    <thead>
                                        <tr>
                                            <th>Cliente</th><th>Atendió</th><th>Edad</th><th>Medio</th><th>Frecuencia</th><th>Fecha</th>
                                            <th>Creado</th><th>Confirmado</th><th>Tiempo (min)</th><th>Estatus</th><th>Error</th>
                                            <th>Sugerencias (acept./most.)</th><th>Ticket</th><th>Likert prom.</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($m['clientes'] as $c)
                                            <tr>
                                                <td><strong>{{ $c['id'] }}</strong></td>
                                                <td>{{ $c['atendio'] }}</td>
                                                <td>{{ $c['edad'] }}</td>
                                                <td>{{ $c['medio'] }}</td>
                                                <td>{{ $c['frecuencia'] }}</td>
                                                <td>{{ \Carbon\Carbon::parse($c['fecha'])->format('d/m/Y') }}</td>
                                                <td>{{ $c['creado'] }}</td>
                                                <td>{{ $c['confirmado'] }}</td>
                                                <td>{{ number_format($c['minutos'], 2) }}</td>
                                                <td>
                                                    <span class="badge {{ $c['estatus'] === 'Completada' ? 'badge-success' : 'badge-danger' }}">{{ $c['estatus'] }}</span>
                                                </td>
                                                <td>{{ $c['error'] ? 'Sí' : 'No' }}</td>
                                                <td>{{ $c['sug_aceptadas'] }} / {{ $c['sug_mostradas'] }}</td>
                                                <td>${{ number_format($c['ticket'], 2) }}</td>
                                                <td>{{ number_format(Estudio::promedio($c['likert']), 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <h5 class="estudio-seccion mt-4">Trabajadores</h5>
                            <div class="table-responsive">
                                <table class="table table-sm table-striped estudio-tabla">
                                    <thead>
                                        <tr><th>Trabajador</th><th>Rol</th><th>Puesto</th><th>Pedidos atendidos</th><th>Tiempo medio (min)</th><th>Likert prom.</th></tr>
                                    </thead>
                                    <tbody>
                                        @foreach($m['trabajadores'] as $t)
                                            <tr>
                                                <td><strong>{{ $t['id'] }}</strong></td>
                                                <td>{{ $t['rol'] }}</td>
                                                <td>{{ $t['puesto'] }}</td>
                                                <td>{{ $t['pedidos'] }}</td>
                                                <td>{{ number_format($t['minutos'], 2) }}</td>
                                                <td>{{ number_format(Estudio::promedio($t['likert']), 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="estudio-fuente mb-0">Fuente: {{ $estudio['fuente'] }}</p>
            </div>
        </div>
    </div>

    <style>
        .estudio-header { background: #3B3F5C; color: #fff; padding: 20px; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
        .estudio-title { color: #fff; font-size: 24px; font-weight: 800; }
        .estudio-subtitle { color: rgba(255,255,255,.78); font-size: 13px; }
        .estudio-subtitle-dark { color: #697086; font-size: 13px; }
        .estudio-badge { background: rgba(255,255,255,.14); border-radius: 20px; font-size: 12px; font-weight: 700; padding: 6px 12px; }
        .estudio-card { background: #fff; border: 1px solid #e8eaf1; border-radius: 8px; padding: 18px; height: 100%; box-shadow: 0 2px 10px rgba(31,45,61,.06); }
        .estudio-label { color: #3B3F5C; display: block; font-size: 12px; font-weight: 700; text-transform: uppercase; }
        .estudio-valores { align-items: baseline; display: flex; flex-wrap: wrap; gap: 8px; margin: 8px 0 6px; }
        .estudio-valores strong { color: #1f2937; font-size: 26px; font-weight: 800; }
        .estudio-antes { color: #8d93a8; font-size: 18px; font-weight: 700; }
        .estudio-flecha { color: #8d93a8; }
        .estudio-cambio { background: #e6f7f3; border-radius: 12px; color: #0e8a6d; font-size: 12px; font-weight: 700; padding: 2px 8px; }
        .estudio-card small { color: #697086; display: block; font-size: 12px; }
        .estudio-valores small.estudio-unidad { display: inline; font-size: 13px; font-weight: 600; }
        .estudio-chart, .estudio-tabla-card { background: #fff; border-radius: 8px; padding: 16px 18px; }
        .estudio-chart { min-height: 360px; }
        .estudio-chart-title { color: #3B3F5C; font-size: 18px; font-weight: 700; text-align: center; margin-bottom: 8px; }
        .estudio-seccion { color: #3B3F5C; font-size: 15px; font-weight: 700; }
        .estudio-tabla { font-size: 13px; white-space: nowrap; }
        .estudio-tabla th { background: #3B3F5C; color: #fff !important; font-size: 12px; }
        .estudio-tabs .nav-link { font-weight: 700; }
        .estudio-fuente { color: #8d93a8; font-size: 12px; margin-top: 12px; }
    </style>

    @include('livewire.estudio.script')
</div>
