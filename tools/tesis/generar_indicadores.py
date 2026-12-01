"""Genera resources/data/tesis/indicadores.json desde los libros de la investigacion.

Uso: python -I tools/tesis/generar_indicadores.py ANTES.xlsx DESPUES.xlsx SALIDA.json

- ANTES.xlsx: encuesta O1 a clientes (columnas Í4 ... Í24).
- DESPUES.xlsx: libro O2 con las hojas Clientes y Trabajadores.

Solo guarda cifras agregadas (sin nombres). Las muestras O1 y O2 no son las mismas
personas, por eso la comparacion usa t de Welch para muestras independientes.
Requiere openpyxl y scipy.
"""
import json
import math
import statistics as st
import sys
from datetime import date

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

# clave, nombre, variable, items de trabajador, items de cliente (Tabla 11 y 12 del protocolo)
INDICADORES = [
    ('Y-1', 'Tiempo medio de atención', 'Y', [1, 2, 3], [4, 5, 6]),
    ('Y-2', 'Tasa de errores en pedidos', 'Y', [7, 8, 9], [10, 11, 12]),
    ('Y-3', 'Volumen de pedidos gestionados', 'Y', [13, 14, 15], []),
    ('X-1', 'Aceptación de sugerencias', 'X', [16, 17, 18], [19, 20, 21]),
    ('X-2', 'Satisfacción del cliente', 'X', [], [22, 23, 24]),
    ('X-3', 'Ticket promedio', 'X', [], []),
]
CLI = [4, 5, 6, 10, 11, 12, 19, 20, 21, 22, 23, 24]
TRA = [1, 2, 3, 7, 8, 9, 13, 14, 15, 16, 17, 18]
Y_TOTAL_CLIENTES = [4, 5, 6, 10, 11, 12]


def filas(ws):
    rows = [r for r in ws.iter_rows(values_only=True) if r and r[0]]
    head = [str(h).strip() if h else '' for h in rows[0]]
    return [dict(zip(head, r)) for r in rows[1:]]


def r2(x, n=2):
    return None if x is None else round(float(x), n)


def alfa(registros, items):
    k = len(items)
    totales = [sum(r[i] for i in items) for r in registros]
    suma = sum(st.variance([r[i] for r in registros]) for i in items)
    return k / (k - 1) * (1 - suma / st.variance(totales))


def resumen(valores):
    m = st.mean(valores)
    s = st.stdev(valores)
    return {'n': len(valores), 'media': r2(m), 'de': r2(s), 'cv': r2(s / m * 100, 1)}


def comparar(o1, o2):
    t, p = stats.ttest_ind(o2, o1, equal_var=False)
    n1, n2 = len(o1), len(o2)
    v1, v2 = st.variance(o1), st.variance(o2)
    sp = math.sqrt(((n1 - 1) * v1 + (n2 - 1) * v2) / (n1 + n2 - 2))
    a, b = v1 / n1, v2 / n2
    gl = (a + b) ** 2 / (a ** 2 / (n1 - 1) + b ** 2 / (n2 - 1))
    return {
        'prueba': 't de Welch (muestras independientes)',
        't': r2(t),
        'gl': r2(gl, 1),
        'p': float(f'{p:.2e}'),
        'd_cohen': r2((st.mean(o2) - st.mean(o1)) / sp),
        'significativa': bool(p < 0.05),
    }


def items_de(registro, prefijo):
    salida = {}
    for k, v in registro.items():
        if prefijo == 'Í' and k.startswith('Í') and not k.startswith('Ít'):
            salida[int(k[1:])] = v
        elif prefijo == 'Ítem' and k.startswith('Ítem '):
            salida[int(k.split()[1])] = v
    return salida


def main(antes, despues, salida):
    o1c = [items_de(r, 'Í') for r in filas(openpyxl.load_workbook(antes, data_only=True).worksheets[0])]
    libro = openpyxl.load_workbook(despues, data_only=True)
    cli = filas(libro['Clientes'])
    o2c = [items_de(r, 'Ítem') for r in cli]
    o2t = [items_de(r, 'Ítem') for r in filas(libro['Trabajadores'])]

    def puntaje(regs, items):
        return [st.mean(r[i] for i in items) for r in regs]

    def fav(regs, i):
        return r2(sum(1 for r in regs if r[i] >= 4) / len(regs) * 100, 1)

    # Datos objetivos O2 (hoja Clientes: un pedido por cliente)
    total = len(cli)
    completadas = [r for r in cli if str(r['Estatus']).lower().startswith('complet')]
    cancelados = total - len(completadas)
    # Un pedido cuenta una sola vez aunque este cancelado y marcado con error
    con_error = sum(1 for r in completadas if int(r['Pedido con error (1=sí)'] or 0))
    mostradas = sum(int(r['Sugerencias mostradas'] or 0) for r in cli)
    aceptadas = sum(int(r['Sugerencias aceptadas'] or 0) for r in cli)
    ventas = [r for r in cli if (r['Ticket ($ MXN)'] or 0) > 0]
    con_sug = [r['Ticket ($ MXN)'] for r in ventas if r['Sugerencias aceptadas']]
    sin_sug = [r['Ticket ($ MXN)'] for r in ventas if not r['Sugerencias aceptadas']]
    por_dia = {}
    for r in completadas:
        f = r['Fecha']
        clave = f.date().isoformat() if hasattr(f, 'date') else str(f)[:10]
        por_dia[clave] = por_dia.get(clave, 0) + 1
    tiempos = [float(r['Tiempo de atención (min)']) for r in cli]
    fechas = sorted(por_dia)
    tasa_error = (con_error + cancelados) / total
    pedidos_dia = st.mean(por_dia.values())

    objetivos = {
        'Y-1': {'valor': r2(st.mean(tiempos)), 'unidad': 'min',
                'formula': 'Σ tiempos de atención / total de pedidos',
                'meta': 'Menos de 5 min (C-3)', 'cumple': st.mean(tiempos) < 5,
                'detalle': f'{total} pedidos, de created_at a confirmed_at'},
        'Y-2': {'valor': r2(tasa_error * 100, 1), 'unidad': '%',
                'formula': '(Pedidos con error / total procesados) × 100',
                'meta': '5 % o menos (C-8)', 'cumple': tasa_error <= 0.05,
                'detalle': f'{con_error + cancelados} de {total} pedidos ({con_error} con error, {cancelados} cancelado)'},
        'Y-3': {'valor': r2(pedidos_dia, 1), 'unidad': 'pedidos/día',
                'formula': 'Folios con estatus "completada" por día',
                'meta': '30 a 35 por jornada (C-11)', 'cumple': 30 <= pedidos_dia <= 35,
                'detalle': ' · '.join(f'{d}: {n}' for d, n in sorted(por_dia.items()))},
        'X-1': {'valor': r2(aceptadas / mostradas * 100, 1), 'unidad': '%',
                'formula': '(Sugerencias aceptadas / mostradas) × 100',
                'meta': '25 % o más (C-15)', 'cumple': aceptadas / mostradas >= 0.25,
                'detalle': f'{aceptadas} de {mostradas} sugerencias'},
        'X-2': {'valor': r2(st.mean(st.mean(r[i] for i in (22, 23, 24)) for r in o2c)), 'unidad': 'puntos (1–5)',
                'formula': 'Σ puntuaciones / total de encuestas',
                'meta': '80 % o más con 4 o 5 en el ítem 24 (C-19)',
                'cumple': fav(o2c, 24) >= 80,
                'detalle': f'{fav(o2c, 24)} % calificó con 4 o 5 la experiencia general'},
        'X-3': {'valor': r2(st.mean(r['Ticket ($ MXN)'] for r in ventas)), 'unidad': '$ MXN',
                'formula': 'Total de ingresos / total de ventas',
                'meta': 'Ticket con sugerencia mayor que sin sugerencia (C-22)',
                'cumple': st.mean(con_sug) > st.mean(sin_sug),
                'detalle': f'Con sugerencia ${st.mean(con_sug):.2f} · sin sugerencia ${st.mean(sin_sug):.2f}'},
    }

    indicadores = []
    for clave, nombre, var, it_t, it_c in INDICADORES:
        ind = {'clave': clave, 'nombre': nombre, 'variable': var,
               'items_trabajador': it_t, 'items_cliente': it_c, 'objetivo_o2': objetivos[clave]}
        if it_c:
            a, b = puntaje(o1c, it_c), puntaje(o2c, it_c)
            ind['clientes'] = {'o1': resumen(a), 'o2': resumen(b), 'comparacion': comparar(a, b)}
        if it_t:
            ind['trabajadores'] = {'o1': None, 'o2': resumen(puntaje(o2t, it_t))}
        indicadores.append(ind)

    a, b = puntaje(o1c, Y_TOTAL_CLIENTES), puntaje(o2c, Y_TOTAL_CLIENTES)
    data = {
        'generado': date.today().isoformat(),
        'fuente': {
            'o1': f'Encuesta Antes a clientes ({len(o1c)})',
            'o2': f'Recolección O₂: {len(o2c)} clientes y {len(o2t)} trabajadores, {fechas[0]} y {fechas[-1]}',
            'nota': 'Datos de la investigación de titulación. Solo lectura: no vienen ni se guardan en la base de la tienda.',
        },
        'muestras': {'clientes_o1': len(o1c), 'clientes_o2': len(o2c),
                     'trabajadores_o1': 0, 'trabajadores_o2': len(o2t)},
        'pendientes': [
            'Encuesta O₁ de trabajadores (ítems 1–3, 7–9 y 13–18).',
            'Datos objetivos O₁: cronometraje, bitácora de errores, pedidos por día y ticket.',
        ],
        'y_total_clientes': {'o1': resumen(a), 'o2': resumen(b), 'comparacion': comparar(a, b)},
        'confiabilidad': [
            {'instrumento': 'Clientes', 'medicion': 'O₁', 'n': len(o1c), 'k': 12, 'alfa': r2(alfa(o1c, CLI), 3)},
            {'instrumento': 'Clientes', 'medicion': 'O₂', 'n': len(o2c), 'k': 12, 'alfa': r2(alfa(o2c, CLI), 3)},
            {'instrumento': 'Trabajadores', 'medicion': 'O₂', 'n': len(o2t), 'k': 12, 'alfa': r2(alfa(o2t, TRA), 3)},
        ],
        'indicadores': indicadores,
        'items': [
            {'n': i, 'texto': ITEMS[i], 'informante': 'Cliente' if i in CLI else 'Trabajador',
             'indicador': next(c for c, _, _, t, cl in INDICADORES if i in t or i in cl),
             'media_o1': r2(st.mean(r[i] for r in o1c)) if i in CLI else None,
             'media_o2': r2(st.mean(r[i] for r in (o2c if i in CLI else o2t))),
             'fav_o1': fav(o1c, i) if i in CLI else None,
             'fav_o2': fav(o2c if i in CLI else o2t, i)}
            for i in sorted(ITEMS)
        ],
    }
    with open(salida, 'w', encoding='utf-8') as f:
        json.dump(data, f, ensure_ascii=False, indent=2)
        f.write('\n')


if __name__ == '__main__':
    main(*sys.argv[1:4])
