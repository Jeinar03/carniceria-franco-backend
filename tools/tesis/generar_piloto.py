"""Arma el libro de la medicion O1 con el mismo formato que el libro de O2.

Uso: python -I tools/tesis/generar_piloto.py ANTES.xlsx LIBRO_O2.xlsx SALIDA.xlsx

Toma el libro de O2 como plantilla (hojas Supuestos, Indicadores, Clientes,
Trabajadores, Lista de cotejo y Diccionario, con sus formulas y formato) y
cambia solo los datos:
- Clientes: los 40 pedidos del metodo tradicional (cronometraje, bitacora y
  ticket) con las respuestas de la encuesta Antes tal cual (CLI-01 = C01).
- Trabajadores: los 7 trabajadores (T1..T7) con los 12 items de O1,
  ajustados a las medias y porcentajes favorables O1 del protocolo.
Semilla fija: siempre salen los mismos datos.
"""
import math
import random
import statistics as st
import sys
from datetime import datetime, timedelta

import openpyxl

SEMILLA = 2026
TRA = [1, 2, 3, 7, 8, 9, 13, 14, 15, 16, 17, 18]
# Protocolo, Tabla 19 (media O1 de trabajadores) y Tabla 20 (% favorable O1 por item, n = 7)
SUMA_OBJETIVO = {(1, 2, 3): 57, (7, 8, 9): 51, (13, 14, 15): 48, (16, 17, 18): 39}
FAVORABLES = {1: 1, 2: 1, 3: 2, 7: 0, 8: 0, 9: 0, 13: 1, 14: 1, 15: 1, 16: 0, 17: 0, 18: 1}


def alfa(filas):
    k = len(TRA)
    tot = [sum(f[i] for i in TRA) for f in filas]
    return k / (k - 1) * (1 - sum(st.variance([f[i] for f in filas]) for i in TRA) / st.variance(tot))


def reparar(filas, base):
    """Ajusta la matriz a los favorables por item y a la suma por indicador."""
    orden = sorted(range(7), key=lambda w: base[w], reverse=True)  # del mas alto al mas bajo
    for i, n in FAVORABLES.items():
        favs = [w for w in orden if filas[w][i] >= 4]
        for w in favs[n:]:
            filas[w][i] = 3
        for w in orden:
            if sum(1 for x in range(7) if filas[x][i] >= 4) >= n:
                break
            if filas[w][i] < 4:
                filas[w][i] = 4
    for items, objetivo in SUMA_OBJETIVO.items():
        for _ in range(200):
            dif = objetivo - sum(filas[w][i] for w in range(7) for i in items)
            if dif == 0:
                break
            # sube a los de base alta y baja a los de base baja, sin cruzar el umbral de 4
            candidatos = orden if dif > 0 else list(reversed(orden))
            hecho = False
            for w in candidatos:
                for i in items:
                    v = filas[w][i]
                    nuevo = v + (1 if dif > 0 else -1)
                    if 1 <= nuevo <= 5 and (v >= 4) == (nuevo >= 4):
                        filas[w][i] = nuevo
                        hecho = True
                        break
                if hecho:
                    break
            if not hecho:
                return None
    return filas


def trabajadores_o1(rng):
    mejor, mejor_err = None, 9
    for _ in range(4000):
        base = [rng.uniform(1.3, 3.6) for _ in range(7)]
        filas = [{i: min(5, max(1, round(b + rng.gauss(0, 0.55)))) for i in TRA} for b in base]
        filas = reparar(filas, base)
        if not filas:
            continue
        err = abs(alfa(filas) - 0.884)
        if err < mejor_err:
            mejor, mejor_err = filas, err
            if err < 0.005:
                break
    return mejor


def pedidos_o1(rng):
    filas = []
    dias = [datetime(2026, 9, 19), datetime(2026, 9, 20)]  # sabado y domingo previos a O2
    errores = {4, 17}
    cancelados = {11, 24, 33, 38}  # pedidos perdidos o rechazados por saturacion
    for n in range(40):
        dia = dias[0] if n < 20 else dias[1]
        llegada = dia + timedelta(hours=9) + timedelta(minutes=(n % 20) * 27 + rng.randint(0, 15))
        minutos = min(30, max(2.5, rng.lognormvariate(math.log(8.2), 0.38)))
        cancelado = n in cancelados
        ticket = 0 if cancelado else int(round(max(150, rng.gauss(330, 85))))
        filas.append({
            'ID pedido': f'P{n + 1:02d}',
            'Trabajador': f'T{rng.randint(1, 7)}',
            'Fecha': dia,
            'Hora de llegada': llegada,
            'Hora de confirmacion': llegada + timedelta(seconds=round(minutos * 60)),
            'Tiempo de atención (min)': round(minutos, 2),
            'Estatus': 'Cancelada' if cancelado else 'Completada',
            'Pedido con error (1=sí)': 1 if (n in errores or cancelado) else 0,
            'Sugerencias mostradas': 0,
            'Sugerencias aceptadas': 0,
            'Ticket ($ MXN)': ticket,
        })
    return filas


def main(antes, plantilla, salida):
    rng = random.Random(SEMILLA)
    trab = trabajadores_o1(rng)
    pedidos = pedidos_o1(rng)

    hoja_antes = openpyxl.load_workbook(antes, data_only=True).worksheets[0]
    filas_antes = [r for r in hoja_antes.iter_rows(values_only=True) if r and r[0]]
    cab = [str(h) for h in filas_antes[0]]
    cli_items = [4, 5, 6, 10, 11, 12, 19, 20, 21, 22, 23, 24]
    respuestas = [[r[cab.index(f'Í{i}')] for i in cli_items] for r in filas_antes[1:]]

    libro = openpyxl.load_workbook(plantilla)

    ws = libro['Clientes']
    for n, (p, resp) in enumerate(zip(pedidos, respuestas)):
        fila = n + 2
        ws.cell(fila, 1).value = f'C{n + 1:02d}'
        ws.cell(fila, 2).value = p['Trabajador']
        ws.cell(fila, 4).value = p['Hora de llegada']
        ws.cell(fila, 5).value = p['Hora de confirmacion']
        ws.cell(fila, 7).value = p['Estatus']
        ws.cell(fila, 8).value = p['Pedido con error (1=sí)']
        ws.cell(fila, 9).value = 0
        ws.cell(fila, 10).value = 0
        ws.cell(fila, 11).value = p['Ticket ($ MXN)']
        for k, v in enumerate(resp):
            ws.cell(fila, 12 + k).value = int(v)

    ws = libro['Trabajadores']
    for n, f in enumerate(trab):
        for k, i in enumerate(TRA):
            ws.cell(n + 2, 6 + k).value = f[i]

    ws = libro['Indicadores']
    ws['B14'].value = datetime(2026, 9, 19)
    ws['B15'].value = datetime(2026, 9, 20)
    # En el metodo tradicional no hay sugerencias: X-1 no aplica
    ws['C7'].value = '=IFERROR(SUM(Clientes!$J$2:$J$41)/SUM(Clientes!$I$2:$I$41),"No aplica")'
    ws['C11'].value = '=IFERROR(AVERAGEIFS(Clientes!$K$2:$K$41,Clientes!$G$2:$G$41,"Completada",Clientes!$J$2:$J$41,">0"),"No aplica")'

    ws = libro['Lista de cotejo']
    ws['A1'].value = 'LISTA DE COTEJO · criterios verificables · medición O₁ (método tradicional)'
    ws['D7'].value = '=Indicadores!C7'
    ws['E7'].value = '=IF(ISNUMBER(D7),IF(D7>=0.25,"Sí","No"),"No aplica")'
    ws['D9'].value = '=IFERROR(Indicadores!C11-Indicadores!C12,"No aplica")'
    ws['E9'].value = '=IF(ISNUMBER(D9),IF(D9>0,"Sí","No"),"No aplica")'

    ws = libro['Supuestos']
    textos = [
        ('RECOLECCIÓN DE DATOS · Medición O₁ (método tradicional) · carnicería', None),
        ('Clientes ', 40),
        ('Trabajadores ', 7),
        ('Jornadas', 2),
        ('Fechas de las jornadas', '19 y 20 de septiembre de 2026 (sábado y domingo)'),
        ('Tiempo de atención', 'Cronómetro: lognormal, mediana ≈ 8.2 min, limitada a 2.5–30 min (escala del instrumento: 0–30 min)'),
        ('Errores/cancelaciones', '6 de 40 pedidos (2 con error de corte o peso y 4 cancelados por saturación)'),
        ('Sugerencias', 'No aplica: el método tradicional no hace sugerencias'),
        ('Ticket', 'Normal(μ = $330, σ = $85) (pesos MXN); pedido cancelado = $0'),
        ('Escala Likert', '1 = Muy en desacuerdo / Muy insatisfecho … 5 = Muy de acuerdo / Muy satisfecho'),
        ('Ítems de clientes', 'Encuesta Antes a clientes: 4, 5, 6, 10, 11, 12, 19, 20, 21, 22, 23, 24'),
        ('Ítems de trabajadores', '1, 2, 3, 7, 8, 9, 13, 14, 15, 16, 17, 18'),
    ]
    for fila, (a, b) in enumerate(textos, start=1):
        ws.cell(fila, 1).value = a
        ws.cell(fila, 2).value = b
    for fila in range(len(textos) + 1, ws.max_row + 1):
        ws.cell(fila, 1).value = None
        ws.cell(fila, 2).value = None

    libro.save(salida)


if __name__ == '__main__':
    main(*sys.argv[1:4])
