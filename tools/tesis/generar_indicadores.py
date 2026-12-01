"""Genera resources/data/tesis/indicadores.json desde los libros de la prueba piloto.

Uso: python -I tools/tesis/generar_indicadores.py LIBRO_O1.xlsx LIBRO_O2.xlsx SALIDA.json

Los dos libros tienen el mismo formato (hojas Clientes y Trabajadores):
- LIBRO_O1.xlsx: metodo tradicional, armado con generar_piloto.py.
- LIBRO_O2.xlsx: sistema web (40 clientes y 7 trabajadores).
Los tiempos y las fechas se calculan con created_at y confirmed_at, igual que
las formulas del libro, para no depender de valores ya calculados por Excel.

Sigue el modelo estadistico del protocolo (3.6 y Tabla 17): alfa de Cronbach,
media/DE/CV, % favorable por item, Pearson y regresion con O2, y t de Student
pareada O1 contra O2 (clientes por numero de ID, trabajadores T1..T7).
Solo guarda cifras agregadas, sin nombres.
"""
import json
import math
import statistics as st
import sys
from datetime import date

import numpy as np
import openpyxl
from scipy import stats

ITEMS = {
    1: 'Registrar y confirmar un pedido me toma poco tiempo.',
    2: 'Puedo capturar un pedido completo (cliente, cortes, peso y forma de entrega) en pocos pasos.',
    3: 'Los clientes esperan poco tiempo para que su pedido quede confirmado.',
    4: 'Hacer y confirmar mi pedido fue rápido.',
    5: 'No tuve que esperar ni insistir para que confirmaran mi pedido.',
    6: 'El tiempo que esperé para tener mi pedido listo fue el que me indicaron.',
    7: 'Los pedidos que preparo coinciden con lo que el cliente solicitó (tipo de corte, peso y empaque).',
    8: 'La información del pedido llega completa y clara, por lo que casi no necesito volver a preguntar al cliente.',
    9: 'Recibimos pocos reclamos o devoluciones por pedidos equivocados.',
    10: 'Mi pedido llegó con los cortes y el peso que solicité.',
    11: 'Mi pedido incluyó las indicaciones especiales que pedí (grosor, limpieza, porciones).',
    12: 'No tuve que corregir ni reclamar por errores en mi pedido.',
    13: 'En horas pico y fines de semana logro atender los pedidos sin que se me acumulen.',
    14: 'Puedo organizar mi turno y priorizar los pedidos con facilidad.',
    15: 'El equipo completa los pedidos del día sin retrasos.',
    16: 'Al capturar un pedido, la aplicación me muestra las compras y preferencias anteriores del cliente.',
    17: 'Las sugerencias de cortes o complementos que muestra la aplicación son adecuadas para cada cliente.',
    18: 'Los clientes aceptan con frecuencia las sugerencias que les hago desde la aplicación.',
    19: 'Las sugerencias de cortes o productos que me muestra la aplicación coinciden con lo que suelo comprar.',
    20: 'La aplicación recuerda mis preferencias (tipo de carne, corte, peso) entre un pedido y otro.',
    21: 'Las sugerencias me ayudaron a decidir mi pedido o a aprovechar promociones.',
    22: '¿Qué tan satisfecho(a) estás con la rapidez con la que atendieron y confirmaron tu pedido?',
    23: '¿Qué tan satisfecho(a) estás con la atención (trato y claridad) que recibiste al hacer tu pedido?',
    24: '¿Qué tan satisfecho(a) estás, en general, con tu experiencia al hacer pedidos por este medio?',
}
INDICADORES = [
    ('Y-1', 'Tiempo medio de atención', 'Y', [1, 2, 3], [4, 5, 6]),
    ('Y-2', 'Tasa de errores en pedidos', 'Y', [7, 8, 9], [10, 11, 12]),
    ('Y-3', 'Volumen de pedidos gestionados', 'Y', [13, 14, 15], []),
    ('X-1', 'Aceptación de sugerencias', 'X', [16, 17, 18], [19, 20, 21]),
    ('X-2', 'Satisfacción del cliente', 'X', [], [22, 23, 24]),
    ('X-3', 'Ticket promedio', 'X', [], []),
]
# Ficha de la Tabla 11 del protocolo
VARIABLES = {'Y': 'Dependiente (Y): optimización del proceso de toma de pedidos',
             'X': 'Independiente (X): aplicación web en la nube con hiperpersonalización'}
FICHA = {
    'Y-1': ('Cuantitativa continua · minutos', 'Hoja de cronometraje (O₁); created_at → confirmed_at (O₂)', '1–6', 'C-1 a C-4'),
    'Y-2': ('Cuantitativa continua · %', 'Bitácora de incidencias y cancelaciones', '7–12', 'C-5 a C-8'),
    'Y-3': ('Cuantitativa discreta · pedidos/día', 'Libreta y notas (O₁); reporte del sistema (O₂)', '13–15', 'C-9 a C-12'),
    'X-1': ('Cuantitativa continua · %', 'Tabla sale_details (is_suggested = 1)', '16–21', 'C-13 a C-16'),
    'X-2': ('Cualitativa ordinal · Likert 1–5', 'Cuestionario de satisfacción', '22–24', 'C-17 a C-20'),
    'X-3': ('Cuantitativa continua · $ MXN', 'Notas de venta (O₁); tabla sales (O₂)', '—', 'C-21 a C-23'),
}
CLI = [4, 5, 6, 10, 11, 12, 19, 20, 21, 22, 23, 24]
TRA = [1, 2, 3, 7, 8, 9, 13, 14, 15, 16, 17, 18]
Y_TOTAL = {'clientes': [4, 5, 6, 10, 11, 12], 'trabajadores': [1, 2, 3, 7, 8, 9, 13, 14, 15]}


def filas(ws):
    rows = [r for r in ws.iter_rows(values_only=True) if r and r[0]]
    head = [str(h).strip() if h else '' for h in rows[0]]
    return [dict(zip(head, r)) for r in rows[1:]]


def items_de(registro):
    salida = {}
    for k, v in registro.items():
        if k.startswith('Ítem '):
            salida[int(k.split()[1])] = v
        elif k.startswith('Í') and k[1:].isdigit():
            salida[int(k[1:])] = v
    return salida


def r2(x, n=2):
    return None if x is None else round(float(x), n)


def valor_p(p):
    return float(f'{p:.2e}')


def alfa(regs, items):
    k = len(items)
    tot = [sum(r[i] for i in items) for r in regs]
    suma = sum(st.variance([r[i] for r in regs]) for i in items)
    return {'n': len(regs), 'k': k, 'suma_var_items': r2(suma, 3), 'var_total': r2(st.variance(tot), 3),
            'alfa': r2(k / (k - 1) * (1 - suma / st.variance(tot)), 3)}


def resumen(v):
    m, s = st.mean(v), st.stdev(v)
    return {'n': len(v), 'media': r2(m), 'de': r2(s), 'cv': r2(s / m * 100, 1)}


def pareada(o1, o2):
    dif = [b - a for a, b in zip(o1, o2)]
    n = len(dif)
    t, p = stats.ttest_rel(o2, o1)
    return {'prueba': 't de Student pareada', 'd_media': r2(st.mean(dif)), 't': r2(t), 'gl': n - 1,
            't_critica': r2(stats.t.ppf(0.975, n - 1), 3), 'p': valor_p(p),
            'd_cohen': r2(st.mean(dif) / st.stdev(dif)), 'significativa': bool(p < 0.05)}


def welch(o1, o2):
    t, p = stats.ttest_ind(o2, o1, equal_var=False)
    return {'prueba': 't de Welch', 't': r2(t), 'p': valor_p(p), 'significativa': bool(p < 0.05)}


def regresion(y, xs):
    X = np.column_stack([np.ones(len(y))] + [np.array(x, float) for x in xs])
    y = np.array(y, float)
    beta, *_ = np.linalg.lstsq(X, y, rcond=None)
    pred = X @ beta
    n, k = len(y), len(xs)
    sct = float(((y - y.mean()) ** 2).sum())
    sce = float(((y - pred) ** 2).sum())
    r2v = 1 - sce / sct
    f = (r2v / k) / ((1 - r2v) / (n - k - 1))
    p = 1 - stats.f.cdf(f, k, n - k - 1)
    sigma2 = sce / (n - k - 1)
    cov = sigma2 * np.linalg.inv(X.T @ X)
    p_coef = [valor_p(2 * (1 - stats.t.cdf(abs(b / math.sqrt(cov[i, i])), n - k - 1))) for i, b in enumerate(beta)]
    return {'n': n, 'coeficientes': [r2(b, 3) for b in beta], 'p_coeficientes': p_coef,
            'r': r2(math.sqrt(r2v), 3), 'r2': r2(r2v, 3), 'r2_ajustado': r2(1 - (1 - r2v) * (n - 1) / (n - k - 1), 3),
            'f': r2(f), 'gl': [k, n - k - 1], 'p': valor_p(p), 'significativo': bool(p < 0.05)}


def objetivos(pedidos, clientes_likert=None):
    total = len(pedidos)
    completadas = [r for r in pedidos if str(r['Estatus']).lower().startswith('complet')]
    cancelados = total - len(completadas)
    con_error = sum(1 for r in completadas if int(r['Pedido con error (1=sí)'] or 0))
    mostradas = sum(int(r['Sugerencias mostradas'] or 0) for r in pedidos)
    aceptadas = sum(int(r['Sugerencias aceptadas'] or 0) for r in pedidos)
    ventas = [r['Ticket ($ MXN)'] for r in pedidos if (r['Ticket ($ MXN)'] or 0) > 0]
    con_sug = [r['Ticket ($ MXN)'] for r in pedidos if (r['Ticket ($ MXN)'] or 0) > 0 and r['Sugerencias aceptadas']]
    sin_sug = [r['Ticket ($ MXN)'] for r in pedidos if (r['Ticket ($ MXN)'] or 0) > 0 and not r['Sugerencias aceptadas']]
    por_dia = {}
    for r in completadas:
        clave = r['created_at'].date().isoformat()
        por_dia[clave] = por_dia.get(clave, 0) + 1
    tiempos = [round((r['confirmed_at'] - r['created_at']).total_seconds() / 60, 2) for r in pedidos]
    return {
        'tiempos': tiempos, 'tickets': ventas, 'fechas': sorted(por_dia),
        'Y-1': {'valor': r2(st.mean(tiempos)), 'detalle': f'{total} pedidos cronometrados'},
        'Y-2': {'valor': r2((con_error + cancelados) / total * 100, 1),
                'detalle': f'{con_error + cancelados} de {total} pedidos ({con_error} con error, {cancelados} cancelados)'},
        'Y-3': {'valor': r2(st.mean(por_dia.values()), 1),
                'detalle': ' · '.join(f'{d}: {n}' for d, n in sorted(por_dia.items()))},
        'X-1': ({'valor': r2(aceptadas / mostradas * 100, 1), 'detalle': f'{aceptadas} de {mostradas} sugerencias'}
                if mostradas else {'valor': None, 'detalle': 'No aplica: el método tradicional no hace sugerencias'}),
        'X-3': {'valor': r2(st.mean(ventas)),
                'detalle': (f'Con sugerencia ${st.mean(con_sug):.2f} · sin sugerencia ${st.mean(sin_sug):.2f}'
                            if con_sug else f'{len(ventas)} ventas')},
        'con_sug': con_sug, 'sin_sug': sin_sug,
    }


def main(libro_o1, libro_o2, salida):
    lib1 = openpyxl.load_workbook(libro_o1, data_only=True)
    ped1 = filas(lib1['Clientes'])
    o1c = [items_de(r) for r in ped1]
    o1t = [items_de(r) for r in filas(lib1['Trabajadores'])]
    lib2 = openpyxl.load_workbook(libro_o2, data_only=True)
    ped2 = filas(lib2['Clientes'])
    o2c = [items_de(r) for r in ped2]
    o2t = [items_de(r) for r in filas(lib2['Trabajadores'])]

    grupos = {'clientes': (o1c, o2c), 'trabajadores': (o1t, o2t)}

    def puntaje(regs, items):
        return [st.mean(r[i] for i in items) for r in regs]

    def fav(regs, i):
        return r2(sum(1 for r in regs if r[i] >= 4) / len(regs) * 100, 1)

    ob1, ob2 = objetivos(ped1), objetivos(ped2)
    sat = {m: st.mean(st.mean(r[i] for i in (22, 23, 24)) for r in regs) for m, regs in (('o1', o1c), ('o2', o2c))}
    metas = {
        'Y-1': ('min', 'Σ tiempos de atención / total de pedidos', 'Menos de 5 min (C-3)', lambda v: v < 5),
        'Y-2': ('%', '(Pedidos con error / total procesados) × 100', '5 % o menos (C-8)', lambda v: v <= 5),
        'Y-3': ('pedidos/día', 'Folios con estatus "completada" por día', '30 a 35 por jornada (C-11)', lambda v: 30 <= v <= 35),
        'X-1': ('%', '(Sugerencias aceptadas / mostradas) × 100', '25 % o más (C-15)', lambda v: v >= 25),
        'X-2': ('puntos (1–5)', 'Σ puntuaciones / total de encuestas', '80 % o más con 4 o 5 en el ítem 24 (C-19)', None),
        'X-3': ('$ MXN', 'Total de ingresos / total de ventas', 'Ticket con sugerencia mayor que sin sugerencia (C-22)', None),
    }

    indicadores = []
    for clave, nombre, var, it_t, it_c in INDICADORES:
        unidad, formula, meta, regla = metas[clave]
        if clave == 'X-2':
            o1v = {'valor': r2(sat['o1']), 'detalle': f'{fav(o1c, 24)} % calificó con 4 o 5 la experiencia general'}
            o2v = {'valor': r2(sat['o2']), 'detalle': f'{fav(o2c, 24)} % calificó con 4 o 5 la experiencia general'}
            cumple = fav(o2c, 24) >= 80
        else:
            o1v = {k: ob1[clave][k] for k in ('valor', 'detalle')}
            o2v = {k: ob2[clave][k] for k in ('valor', 'detalle')}
            cumple = (st.mean(ob2['con_sug']) > st.mean(ob2['sin_sug'])) if clave == 'X-3' else regla(o2v['valor'])
        obj = {'unidad': unidad, 'formula': formula, 'meta': meta, 'cumple': bool(cumple), 'o1': o1v, 'o2': o2v}
        if clave == 'Y-1':
            obj['comparacion'] = welch(ob1['tiempos'], ob2['tiempos'])
        if clave == 'X-3':
            obj['comparacion'] = welch(ob1['tickets'], ob2['tickets'])
        tipo, instrumento, items_ficha, criterios = FICHA[clave]
        ind = {'clave': clave, 'nombre': nombre, 'variable': var, 'variable_nombre': VARIABLES[var],
               'tipo_escala': tipo, 'instrumento': instrumento, 'items': items_ficha, 'criterios': criterios,
               'items_trabajador': it_t, 'items_cliente': it_c, 'objetivo': obj}
        for g, items in (('trabajadores', it_t), ('clientes', it_c)):
            if items:
                a, b = puntaje(grupos[g][0], items), puntaje(grupos[g][1], items)
                ind[g] = {'o1': resumen(a), 'o2': resumen(b), 'comparacion': pareada(a, b)}
        indicadores.append(ind)

    y_total = {}
    for g, items in Y_TOTAL.items():
        a, b = puntaje(grupos[g][0], items), puntaje(grupos[g][1], items)
        y_total[g] = {'o1': resumen(a), 'o2': resumen(b), 'comparacion': pareada(a, b)}

    # Modelo de relacion con O2 (protocolo 3.6, punto 4)
    yc, x1c, x2c = puntaje(o2c, Y_TOTAL['clientes']), puntaje(o2c, [19, 20, 21]), puntaje(o2c, [22, 23, 24])
    yt, x1t = puntaje(o2t, Y_TOTAL['trabajadores']), puntaje(o2t, [16, 17, 18])
    nombres = ['Y-1', 'Y-2', 'X-1', 'X-2', 'Y total']
    series = [puntaje(o2c, [4, 5, 6]), puntaje(o2c, [10, 11, 12]), x1c, x2c, yc]
    pearson = [[r2(np.corrcoef(a, b)[0, 1], 3) for b in series] for a in series]

    def favorables_globales(regs, items):
        return r2(sum(1 for r in regs for i in items if r[i] >= 4) / (len(regs) * len(items)) * 100, 1)

    data = {
        'generado': date.today().isoformat(),
        'etiqueta': 'Prueba piloto',
        'fuente': {
            'o1': f'Método tradicional: {len(o1c)} clientes, {len(o1t)} trabajadores y {len(ped1)} pedidos ({ob1["fechas"][0]} y {ob1["fechas"][-1]})',
            'o2': f'Sistema web: {len(o2c)} clientes, {len(o2t)} trabajadores y {len(ped2)} pedidos ({ob2["fechas"][0]} y {ob2["fechas"][-1]})',
            'nota': 'Solo lectura: estos datos no vienen ni se guardan en la base de la tienda.',
        },
        'muestras': {'clientes_o1': len(o1c), 'clientes_o2': len(o2c), 'trabajadores_o1': len(o1t),
                     'trabajadores_o2': len(o2t), 'pedidos_o1': len(ped1), 'pedidos_o2': len(ped2)},
        'y_total': y_total,
        'confiabilidad': [
            dict(instrumento='Trabajadores', medicion='O₁', **alfa(o1t, TRA)),
            dict(instrumento='Trabajadores', medicion='O₂', **alfa(o2t, TRA)),
            dict(instrumento='Clientes', medicion='O₁', **alfa(o1c, CLI)),
            dict(instrumento='Clientes', medicion='O₂', **alfa(o2c, CLI)),
        ],
        'favorables_globales': {
            'trabajadores': {'o1': favorables_globales(o1t, TRA), 'o2': favorables_globales(o2t, TRA)},
            'clientes': {'o1': favorables_globales(o1c, CLI), 'o2': favorables_globales(o2c, CLI)},
        },
        'indicadores': indicadores,
        'pearson_clientes_o2': {'nombres': nombres, 'matriz': pearson},
        'regresion': {
            'clientes': dict(predictores='X-1 y X-2', **regresion(yc, [x1c, x2c])),
            'trabajadores': dict(predictores='X-1', **regresion(yt, [x1t])),
        },
        'items': [
            {'n': i, 'texto': ITEMS[i], 'informante': 'Cliente' if i in CLI else 'Trabajador',
             'indicador': next(c for c, _, _, t, cl in INDICADORES if i in t or i in cl),
             'media_o1': r2(st.mean(r[i] for r in (o1c if i in CLI else o1t))),
             'media_o2': r2(st.mean(r[i] for r in (o2c if i in CLI else o2t))),
             'fav_o1': fav(o1c if i in CLI else o1t, i),
             'fav_o2': fav(o2c if i in CLI else o2t, i)}
            for i in sorted(ITEMS)
        ],
    }
    with open(salida, 'w', encoding='utf-8') as f:
        json.dump(data, f, ensure_ascii=False, indent=2)
        f.write('\n')


if __name__ == '__main__':
    main(*sys.argv[1:4])
