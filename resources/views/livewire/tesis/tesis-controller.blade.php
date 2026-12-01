<div>
    <div class="row layout-top-spacing mt-4">
        <div class="col-sm-12">
            <div class="tesis-header">
                <div>
                    <h3 class="tesis-title mb-1">Indicadores de la tesis</h3>
                    <p class="tesis-subtitle mb-0">Mejora antes (O₁) y después (O₂) de la aplicación web, por indicador de la tabla de operacionalización</p>
                </div>
                <div class="tesis-header-actions">
                    <span class="tesis-badge"><i class="fas fa-lock"></i> Datos de la investigación · solo lectura</span>
                    <a href="{{ url('home') }}" class="btn btn-light btn-sm">Volver al dashboard</a>
                </div>
            </div>
        </div>
    </div>

    @if (!$datos)
        <div class="alert alert-warning mt-3">No se encontró el archivo de datos de la tesis.</div>
    @else
        @php
            $fmt = fn ($v, $d = 2) => $v === null ? '—' : number_format((float) $v, $d);
            $ancho = fn ($v) => $v === null ? 0 : max(0, min(100, ((float) $v - 1) / 4 * 100));
            $grupo = $informante;
            $yTotal = $datos['y_total_clientes'];
        @endphp

        <div class="row mt-3">
            <div class="col-sm-12">
                <div class="tesis-nota">
                    <strong>Fuente.</strong> O₁: {{ $datos['fuente']['o1'] }}. O₂: {{ $datos['fuente']['o2'] }}.
                    {{ $datos['fuente']['nota'] }}
                    Escala Likert de 1 a 5. Comparación con {{ $yTotal['comparacion']['prueba'] }}, α = 0.05.
                </div>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-md-4 col-sm-12 mb-3">
                <div class="tesis-kpi">
                    <span>Percepción de optimización (Y total, clientes)</span>
                    <strong>{{ $fmt($yTotal['o1']['media']) }} → {{ $fmt($yTotal['o2']['media']) }}</strong>
                    <small>+{{ $fmt($yTotal['o2']['media'] - $yTotal['o1']['media']) }} puntos · d de Cohen {{ $fmt($yTotal['comparacion']['d_cohen']) }}</small>
                </div>
            </div>
            <div class="col-md-4 col-sm-12 mb-3">
                <div class="tesis-kpi">
                    <span>Prueba de hipótesis (Y total, clientes)</span>
                    <strong>t = {{ $fmt($yTotal['comparacion']['t']) }}</strong>
                    <small>
                        gl = {{ $fmt($yTotal['comparacion']['gl'], 1) }} · p {{ $yTotal['comparacion']['p'] < 0.001 ? '< 0.001' : '= ' . $fmt($yTotal['comparacion']['p'], 3) }} ·
                        {{ $yTotal['comparacion']['significativa'] ? 'Se rechaza H₀' : 'No se rechaza H₀' }}
                    </small>
                </div>
            </div>
            <div class="col-md-4 col-sm-12 mb-3">
                <div class="tesis-kpi">
                    <span>Muestras</span>
                    <strong>{{ $datos['muestras']['clientes_o1'] }} / {{ $datos['muestras']['clientes_o2'] }} clientes</strong>
                    <small>{{ $datos['muestras']['trabajadores_o2'] }} trabajadores en O₂ · {{ $datos['muestras']['trabajadores_o1'] }} en O₁</small>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-sm-12 mb-2">
                <div class="btn-group" role="group" aria-label="Informante">
                    <button type="button" wire:click="verInformante('clientes')" class="btn btn-sm {{ $grupo === 'clientes' ? 'btn-dark' : 'btn-light' }}">Clientes</button>
                    <button type="button" wire:click="verInformante('trabajadores')" class="btn btn-sm {{ $grupo === 'trabajadores' ? 'btn-dark' : 'btn-light' }}">Trabajadores</button>
                </div>
            </div>
        </div>

        <div class="row">
            @foreach ($datos['indicadores'] as $ind)
                @php
                    $likert = $ind[$grupo] ?? null;
                    $obj = $ind['objetivo_o2'];
                @endphp
                <div class="col-xl-4 col-md-6 col-sm-12 mb-3">
                    <div class="tesis-card">
                        <div class="tesis-card-head">
                            <span class="tesis-clave tesis-var-{{ strtolower($ind['variable']) }}">{{ $ind['clave'] }}</span>
                            <h5>{{ $ind['nombre'] }}</h5>
                        </div>

                        <div class="tesis-bloque">
                            <div class="tesis-bloque-titulo">Percepción Likert ({{ $grupo }})</div>
                            @if ($likert)
                                @foreach (['o1' => 'O₁ Antes', 'o2' => 'O₂ Después'] as $med => $etiqueta)
                                    <div class="tesis-barra-fila">
                                        <span class="tesis-barra-etiqueta">{{ $etiqueta }}</span>
                                        <div class="tesis-barra">
                                            @if ($likert[$med])
                                                <div class="tesis-barra-valor tesis-{{ $med }}" style="width: {{ $ancho($likert[$med]['media']) }}%"></div>
                                            @endif
                                        </div>
                                        <span class="tesis-barra-numero">{{ $likert[$med] ? $fmt($likert[$med]['media']) : 'Pendiente' }}</span>
                                    </div>
                                @endforeach
                                @if (isset($likert['comparacion']))
                                    <small class="tesis-prueba">
                                        +{{ $fmt($likert['o2']['media'] - $likert['o1']['media']) }} ·
                                        t = {{ $fmt($likert['comparacion']['t']) }} ·
                                        p {{ $likert['comparacion']['p'] < 0.001 ? '< 0.001' : '= ' . $fmt($likert['comparacion']['p'], 3) }} ·
                                        d = {{ $fmt($likert['comparacion']['d_cohen']) }}
                                    </small>
                                @elseif (!$likert['o1'])
                                    <small class="tesis-prueba">Falta la medición O₁ para comparar.</small>
                                @endif
                            @else
                                <small class="text-muted">Este indicador no tiene ítems para {{ $grupo }}.</small>
                            @endif
                        </div>

                        <div class="tesis-bloque">
                            <div class="tesis-bloque-titulo">Dato objetivo O₂</div>
                            <div class="tesis-objetivo">
                                <strong>{{ $ind['clave'] === 'X-3' ? '$' . $fmt($obj['valor']) : $fmt($obj['valor'], $obj['unidad'] === '%' ? 1 : 2) . ' ' . $obj['unidad'] }}</strong>
                                <span class="tesis-meta {{ $obj['cumple'] ? 'tesis-cumple' : 'tesis-no-cumple' }}">
                                    {{ $obj['cumple'] ? 'Cumple' : 'No cumple' }}
                                </span>
                            </div>
                            <small class="d-block">{{ $obj['formula'] }}</small>
                            <small class="d-block">Meta: {{ $obj['meta'] }}</small>
                            @if (!empty($obj['detalle']))
                                <small class="d-block text-muted">{{ $obj['detalle'] }}</small>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row">
            <div class="col-lg-8 col-sm-12 mb-3">
                <div class="tesis-card">
                    <h5 class="mb-2">Respuestas favorables (4 o 5) por ítem · {{ $grupo }}</h5>
                    <div class="table-responsive">
                        <table class="table table-sm tesis-tabla">
                            <thead>
                                <tr><th>Ítem</th><th>Afirmación</th><th>Ind.</th><th>Media O₁</th><th>Media O₂</th><th>% fav. O₁</th><th>% fav. O₂</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($datos['items'] as $item)
                                    @if (($grupo === 'clientes') === ($item['informante'] === 'Cliente'))
                                        <tr>
                                            <td>{{ $item['n'] }}</td>
                                            <td>{{ $item['texto'] }}</td>
                                            <td>{{ $item['indicador'] }}</td>
                                            <td>{{ $fmt($item['media_o1']) }}</td>
                                            <td>{{ $fmt($item['media_o2']) }}</td>
                                            <td>{{ $item['fav_o1'] === null ? '—' : $fmt($item['fav_o1'], 1) . ' %' }}</td>
                                            <td class="{{ $item['fav_o2'] >= 70 ? 'tesis-cumple-texto' : 'tesis-no-cumple-texto' }}">{{ $fmt($item['fav_o2'], 1) }} %</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <small class="text-muted">Meta por ítem: 70 % o más de respuestas 4 o 5.</small>
                </div>
            </div>
            <div class="col-lg-4 col-sm-12 mb-3">
                <div class="tesis-card mb-3">
                    <h5 class="mb-2">Confiabilidad (alfa de Cronbach)</h5>
                    <table class="table table-sm tesis-tabla mb-0">
                        <thead><tr><th>Instrumento</th><th>Med.</th><th>n</th><th>α</th></tr></thead>
                        <tbody>
                            @foreach ($datos['confiabilidad'] as $c)
                                <tr>
                                    <td>{{ $c['instrumento'] }}</td>
                                    <td>{{ $c['medicion'] }}</td>
                                    <td>{{ $c['n'] }}</td>
                                    <td class="{{ $c['alfa'] >= 0.7 ? 'tesis-cumple-texto' : 'tesis-no-cumple-texto' }}">{{ $fmt($c['alfa'], 3) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <small class="text-muted">Aceptable desde 0.70.</small>
                </div>
                @if (!empty($datos['pendientes']))
                    <div class="tesis-card">
                        <h5 class="mb-2">Pendiente de medir</h5>
                        <ul class="mb-0 pl-3">
                            @foreach ($datos['pendientes'] as $p)
                                <li><small>{{ $p }}</small></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <style>
        .tesis-header { background: #3B3F5C; color: #fff; padding: 20px; border-radius: 8px; display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
        .tesis-title { color: #fff; font-size: 24px; font-weight: 800; }
        .tesis-subtitle { color: rgba(255,255,255,.78); font-size: 13px; }
        .tesis-header-actions { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .tesis-badge { background: rgba(255,255,255,.14); border-radius: 999px; padding: 4px 12px; font-size: 12px; }
        .tesis-nota { background: #f7f7fb; border-left: 4px solid #3B3F5C; border-radius: 6px; padding: 10px 14px; font-size: 13px; color: #3b3f5c; }
        .tesis-kpi, .tesis-card { background: #fff; border-radius: 8px; padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,.08); height: 100%; }
        .tesis-kpi span { display: block; font-size: 12px; color: #6b6f82; }
        .tesis-kpi strong { display: block; font-size: 24px; color: #1b1e2e; margin: 4px 0; }
        .tesis-kpi small { color: #6b6f82; }
        .tesis-card h5 { font-size: 15px; font-weight: 700; color: #1b1e2e; margin: 0; }
        .tesis-card-head { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
        .tesis-clave { font-weight: 800; font-size: 12px; padding: 3px 8px; border-radius: 6px; color: #fff; }
        .tesis-var-y { background: #3B3F5C; }
        .tesis-var-x { background: #b8322a; }
        .tesis-bloque { border-top: 1px solid #eee; padding-top: 10px; margin-top: 10px; }
        .tesis-bloque-titulo { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #6b6f82; margin-bottom: 6px; }
        .tesis-barra-fila { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }
        .tesis-barra-etiqueta { width: 78px; font-size: 12px; color: #3b3f5c; }
        .tesis-barra { flex: 1; height: 12px; background: #eef0f5; border-radius: 6px; overflow: hidden; }
        .tesis-barra-valor { height: 100%; border-radius: 6px; }
        .tesis-o1 { background: #a3a7bd; }
        .tesis-o2 { background: #2e8b57; }
        .tesis-barra-numero { width: 64px; text-align: right; font-weight: 700; font-size: 13px; }
        .tesis-prueba { color: #3b3f5c; }
        .tesis-objetivo { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .tesis-objetivo strong { font-size: 20px; color: #1b1e2e; }
        .tesis-meta { font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; }
        .tesis-cumple { background: #e3f4ea; color: #1e6b41; }
        .tesis-no-cumple { background: #fbe7e5; color: #a12a22; }
        .tesis-cumple-texto { color: #1e6b41; font-weight: 700; }
        .tesis-no-cumple-texto { color: #a12a22; font-weight: 700; }
        .tesis-tabla td, .tesis-tabla th { font-size: 12px; vertical-align: middle; }
    </style>
</div>
