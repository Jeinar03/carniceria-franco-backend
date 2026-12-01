<div>
    <div class="row layout-top-spacing mt-4">
        <div class="col-sm-12">
            <div class="tesis-header">
                <div>
                    <h3 class="tesis-title mb-1">Indicadores de la tesis</h3>
                    <p class="tesis-subtitle mb-0">Mejora antes (O₁) y después (O₂) de la aplicación web, por indicador de la tabla de operacionalización</p>
                </div>
                <div class="tesis-header-actions">
                    <span class="tesis-badge"><i class="fas fa-lock"></i> {{ $datos['etiqueta'] ?? 'Prueba piloto' }} · solo lectura</span>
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
            $pv = fn ($p) => $p < 0.001 ? '< 0.001' : '= ' . number_format((float) $p, 3);
            $ancho = fn ($v) => $v === null ? 0 : max(0, min(100, ((float) $v - 1) / 4 * 100));
            $grupo = $informante;
            $yTotal = $datos['y_total'][$grupo];
            $valorObj = function ($v, $unidad) use ($fmt) {
                if ($v === null) return 'No aplica';
                if ($unidad === '$ MXN') return '$' . $fmt($v);
                return $fmt($v, in_array($unidad, ['%', 'pedidos/día'], true) ? 1 : 2) . ' ' . ($unidad === 'puntos (1–5)' ? 'pts' : $unidad);
            };
        @endphp

        <div class="row mt-3">
            <div class="col-sm-12">
                <div class="tesis-nota">
                    <strong>O₁</strong> {{ $datos['fuente']['o1'] }}. <strong>O₂</strong> {{ $datos['fuente']['o2'] }}.
                    {{ $datos['fuente']['nota'] }} Escala Likert de 1 a 5; prueba t de Student pareada, α = 0.05.
                </div>
            </div>
        </div>

        <div class="row mt-3">
            <div class="col-sm-12 mb-3">
                <div class="btn-group" role="group" aria-label="Informante">
                    <button type="button" wire:click="verInformante('clientes')" class="btn btn-sm {{ $grupo === 'clientes' ? 'btn-dark' : 'btn-light' }}">Clientes ({{ $datos['muestras']['clientes_o2'] }})</button>
                    <button type="button" wire:click="verInformante('trabajadores')" class="btn btn-sm {{ $grupo === 'trabajadores' ? 'btn-dark' : 'btn-light' }}">Trabajadores ({{ $datos['muestras']['trabajadores_o2'] }})</button>
                </div>
            </div>
            <div class="col-md-4 col-sm-12 mb-3">
                <div class="tesis-kpi">
                    <span>Optimización del proceso (Y total, {{ $grupo }})</span>
                    <strong>{{ $fmt($yTotal['o1']['media']) }} → {{ $fmt($yTotal['o2']['media']) }}</strong>
                    <small>+{{ $fmt($yTotal['comparacion']['d_media']) }} puntos · CV {{ $fmt($yTotal['o1']['cv'], 1) }} % → {{ $fmt($yTotal['o2']['cv'], 1) }} %</small>
                </div>
            </div>
            <div class="col-md-4 col-sm-12 mb-3">
                <div class="tesis-kpi">
                    <span>Prueba de hipótesis (Y total, {{ $grupo }})</span>
                    <strong>t = {{ $fmt($yTotal['comparacion']['t']) }}</strong>
                    <small>
                        gl = {{ $yTotal['comparacion']['gl'] }} · t crít. {{ $fmt($yTotal['comparacion']['t_critica'], 3) }} · p {{ $pv($yTotal['comparacion']['p']) }} ·
                        d = {{ $fmt($yTotal['comparacion']['d_cohen']) }} · {{ $yTotal['comparacion']['significativa'] ? 'Se rechaza H₀' : 'No se rechaza H₀' }}
                    </small>
                </div>
            </div>
            <div class="col-md-4 col-sm-12 mb-3">
                <div class="tesis-kpi">
                    <span>Respuestas favorables (4 o 5), {{ $grupo }}</span>
                    <strong>{{ $fmt($datos['favorables_globales'][$grupo]['o1'], 1) }} % → {{ $fmt($datos['favorables_globales'][$grupo]['o2'], 1) }} %</strong>
                    <small>Meta por ítem: 70 % o más</small>
                </div>
            </div>
        </div>

        <div class="row">
            @foreach ($datos['indicadores'] as $ind)
                @php
                    $likert = $ind[$grupo] ?? null;
                    $obj = $ind['objetivo'];
                @endphp
                <div class="col-xl-4 col-md-6 col-sm-12 mb-3">
                    <div class="tesis-card">
                        <div class="tesis-card-head">
                            <span class="tesis-clave tesis-var-{{ strtolower($ind['variable']) }}">{{ $ind['clave'] }}</span>
                            <h5>{{ $ind['nombre'] }}</h5>
                        </div>

                        <dl class="tesis-ficha">
                            <dt>Variable</dt><dd>{{ $ind['variable_nombre'] }}</dd>
                            <dt>Tipo · escala</dt><dd>{{ $ind['tipo_escala'] }}</dd>
                            <dt>Fórmula</dt><dd>{{ $obj['formula'] }}</dd>
                            <dt>Instrumento</dt><dd>{{ $ind['instrumento'] }}</dd>
                            <dt>Ítems Likert</dt><dd>{{ $ind['items'] }}</dd>
                            <dt>Criterios de cotejo</dt><dd>{{ $ind['criterios'] }}</dd>
                        </dl>

                        <div class="tesis-bloque">
                            <div class="tesis-bloque-titulo">Dato del proceso</div>
                            <div class="tesis-antes-despues">
                                <div><small>O₁ Antes</small><strong>{{ $valorObj($obj['o1']['valor'], $obj['unidad']) }}</strong></div>
                                <i class="fas fa-arrow-right"></i>
                                <div><small>O₂ Después</small><strong>{{ $valorObj($obj['o2']['valor'], $obj['unidad']) }}</strong></div>
                                <span class="tesis-meta {{ $obj['cumple'] ? 'tesis-cumple' : 'tesis-no-cumple' }}">{{ $obj['cumple'] ? 'Cumple' : 'No cumple' }}</span>
                            </div>
                            <small class="d-block">Meta: {{ $obj['meta'] }}</small>
                            <small class="d-block text-muted">O₂: {{ $obj['o2']['detalle'] }}</small>
                            @isset($obj['comparacion'])
                                <small class="d-block text-muted">{{ $obj['comparacion']['prueba'] }}: t = {{ $fmt($obj['comparacion']['t']) }}, p {{ $pv($obj['comparacion']['p']) }}</small>
                            @endisset
                        </div>

                        <div class="tesis-bloque">
                            <div class="tesis-bloque-titulo">Percepción Likert ({{ $grupo }})</div>
                            @if ($likert)
                                @foreach (['o1' => 'O₁ Antes', 'o2' => 'O₂ Después'] as $med => $etiqueta)
                                    <div class="tesis-barra-fila">
                                        <span class="tesis-barra-etiqueta">{{ $etiqueta }}</span>
                                        <div class="tesis-barra">
                                            <div class="tesis-barra-valor tesis-{{ $med }}" style="width: {{ $ancho($likert[$med]['media']) }}%"></div>
                                        </div>
                                        <span class="tesis-barra-numero">{{ $fmt($likert[$med]['media']) }}</span>
                                    </div>
                                @endforeach
                                <small class="tesis-prueba">
                                    +{{ $fmt($likert['comparacion']['d_media']) }} · t = {{ $fmt($likert['comparacion']['t']) }} ·
                                    p {{ $pv($likert['comparacion']['p']) }} · d = {{ $fmt($likert['comparacion']['d_cohen']) }}
                                </small>
                            @else
                                <small class="text-muted">Este indicador no tiene ítems para {{ $grupo }}.</small>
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
                                            <td>{{ $fmt($item['fav_o1'], 1) }} %</td>
                                            <td class="{{ $item['fav_o2'] >= 70 ? 'tesis-cumple-texto' : 'tesis-no-cumple-texto' }}">{{ $fmt($item['fav_o2'], 1) }} %</td>
                                        </tr>
                                    @endif
                                @endforeach
                            </tbody>
                        </table>
                    </div>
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
                                    <td>{{ $fmt($c['alfa'], 3) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="tesis-card">
                    <h5 class="mb-2">Modelo de regresión (O₂)</h5>
                    @foreach ($datos['regresion'] as $quien => $m)
                        <div class="tesis-bloque">
                            <div class="tesis-bloque-titulo">{{ ucfirst($quien) }} · predictores {{ $m['predictores'] }}</div>
                            <small class="d-block">
                                Ŷ = {{ $fmt($m['coeficientes'][0], 3) }}
                                @foreach (array_slice($m['coeficientes'], 1) as $n => $b)
                                    {{ $b < 0 ? '−' : '+' }} {{ $fmt(abs($b), 3) }}·X{{ $n + 1 }}
                                @endforeach
                            </small>
                            <small class="d-block">R = {{ $fmt($m['r'], 3) }} · R² = {{ $fmt($m['r2'], 3) }} · F({{ $m['gl'][0] }}, {{ $m['gl'][1] }}) = {{ $fmt($m['f']) }} · p {{ $pv($m['p']) }}</small>
                        </div>
                    @endforeach
                </div>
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
        .tesis-ficha { display: grid; grid-template-columns: 112px 1fr; gap: 2px 8px; margin: 0; font-size: 12px; }
        .tesis-ficha dt { color: #6b6f82; font-weight: 600; }
        .tesis-ficha dd { margin: 0; color: #1b1e2e; }
        .tesis-bloque { border-top: 1px solid #eee; padding-top: 10px; margin-top: 10px; }
        .tesis-bloque-titulo { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #6b6f82; margin-bottom: 6px; }
        .tesis-antes-despues { display: flex; align-items: center; gap: 10px; margin-bottom: 4px; flex-wrap: wrap; }
        .tesis-antes-despues small { display: block; font-size: 11px; color: #6b6f82; }
        .tesis-antes-despues strong { font-size: 18px; color: #1b1e2e; }
        .tesis-antes-despues .tesis-meta { margin-left: auto; }
        .tesis-barra-fila { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }
        .tesis-barra-etiqueta { width: 78px; font-size: 12px; color: #3b3f5c; }
        .tesis-barra { flex: 1; height: 12px; background: #eef0f5; border-radius: 6px; overflow: hidden; }
        .tesis-barra-valor { height: 100%; border-radius: 6px; }
        .tesis-o1 { background: #a3a7bd; }
        .tesis-o2 { background: #2e8b57; }
        .tesis-barra-numero { width: 44px; text-align: right; font-weight: 700; font-size: 13px; }
        .tesis-prueba { color: #3b3f5c; }
        .tesis-meta { font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 999px; }
        .tesis-cumple { background: #e3f4ea; color: #1e6b41; }
        .tesis-no-cumple { background: #fbe7e5; color: #a12a22; }
        .tesis-cumple-texto { color: #1e6b41; font-weight: 700; }
        .tesis-no-cumple-texto { color: #a12a22; font-weight: 700; }
        .tesis-tabla td, .tesis-tabla th { font-size: 12px; vertical-align: middle; }
    </style>
</div>
