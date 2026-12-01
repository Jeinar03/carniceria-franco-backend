"""Arma el libro de la medicion O1 con el mismo formato que el libro de O2.

Uso: python -I tools/tesis/generar_piloto.py ANTES.xlsx LIBRO_O2.xlsx SALIDA_O1.xlsx [SALIDA_O2.xlsx]

Con SALIDA_O2 tambien guarda una copia del libro de O2 con las hojas Indicadores
y Lista de cotejo ordenadas igual (los datos no cambian).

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


# Tabla 11 del protocolo: una fila por indicador
TABLA_11 = [
    ('Y-1 · Tiempo medio de atención', 'Σ tiempos de atención / total de pedidos', '=AVERAGE(Clientes!$F$2:$F$41)', 'min',
     'Cuantitativa continua · minutos', 'Hoja de cronometraje (O₁); created_at → confirmed_at (O₂)', '1–6', 'C-1 a C-4'),
    ('Y-2 · Tasa de errores en pedidos', '(Pedidos con error / total procesados) × 100', '=SUM(Clientes!$H$2:$H$41)/COUNTA(Clientes!$A$2:$A$41)', '%',
     'Cuantitativa continua · %', 'Bitácora de incidencias y cancelaciones', '7–12', 'C-5 a C-8'),
    ('Y-3 · Volumen de pedidos gestionados', 'Conteo de folios con estatus "completada" por día', '=AVERAGE(C14:C15)', 'pedidos/día',
     'Cuantitativa discreta · pedidos/día', 'Libreta y notas (O₁); reporte del sistema (O₂)', '13–15', 'C-9 a C-12'),
    ('X-1 · Aceptación de sugerencias', '(Sugerencias aceptadas / mostradas) × 100', '=IFERROR(SUM(Clientes!$J$2:$J$41)/SUM(Clientes!$I$2:$I$41),"No aplica")', '%',
     'Cuantitativa continua · %', 'Tabla sale_details (is_suggested = 1)', '16–21', 'C-13 a C-16'),
    ('X-2 · Satisfacción del cliente', 'Σ puntuaciones / total de encuestas', '=AVERAGE(Clientes!$U$2:$W$41)', 'puntos (1–5)',
     'Cualitativa ordinal · Likert 1–5', 'Cuestionario de satisfacción', '22–24', 'C-17 a C-20'),
    ('X-3 · Ticket promedio', 'Total de ingresos / total de ventas', '=SUMIF(Clientes!$G$2:$G$41,"Completada",Clientes!$K$2:$K$41)/COUNTIF(Clientes!$G$2:$G$41,"Completada")', '$ MXN',
     'Cuantitativa continua · $ MXN', 'Notas de venta (O₁); tabla sales (O₂)', '—', 'C-21 a C-23'),
]
CRITERIOS = [
    ('C-3', 'El tiempo desde que la comanda entra hasta que se confirma es inferior a 5 minutos', '=Indicadores!C4', '=IF(D4<5,"Sí","No")'),
    ('C-8', 'La tasa de pedidos cancelados o con reclamo no supera el 5 %', '=Indicadores!C5', '=IF(D5<=0.05,"Sí","No")'),
    ('C-11', 'Promedio de 30 a 35 pedidos completos por jornada', '=Indicadores!C6', '=IF(AND(D6>=30,D6<=35),"Sí","No")'),
    ('C-15', 'Al menos 1 de cada 4 sugerencias mostradas (≥ 25 %) se convierte en compra', '=Indicadores!C7', '=IF(ISNUMBER(D7),IF(D7>=0.25,"Sí","No"),"No aplica")'),
    ('C-19', 'Al menos el 80 % de los encuestados da 4 o 5 en la evaluación global (ítem 24)',
     '=COUNTIF(Clientes!$W$2:$W$41,">=4")/COUNT(Clientes!$W$2:$W$41)', '=IF(D8>=0.8,"Sí","No")'),
    ('C-22', 'Los pedidos con al menos un producto sugerido tienen un ticket promedio mayor que los que no',
     '=IFERROR(AVERAGEIFS(Clientes!$K$2:$K$41,Clientes!$G$2:$G$41,"Completada",Clientes!$J$2:$J$41,">0")-AVERAGEIFS(Clientes!$K$2:$K$41,Clientes!$G$2:$G$41,"Completada",Clientes!$J$2:$J$41,0),"No aplica")',
     '=IF(ISNUMBER(D9),IF(D9>0,"Sí","No"),"No aplica")'),
]


def ordenar_indicadores(libro, titulo_cotejo):
    """Deja la hoja Indicadores con los 6 de la Tabla 11 y la lista de cotejo con sus criterios."""
    from copy import copy
    ws = libro['Indicadores']
    formatos = {'min': ws['C4'].number_format, '%': ws['C5'].number_format, 'pedidos/día': ws['C6'].number_format,
                'puntos (1–5)': ws['C8'].number_format, '$ MXN': ws['C10'].number_format}
    cab = ws['D3']
    for col, txt, ancho in (('E', 'Tipo · escala', 30), ('F', 'Instrumento', 46), ('G', 'Ítems Likert', 12), ('H', 'Criterios de cotejo', 16)):
        c = ws[f'{col}3']
        c.value = txt
        c.font, c.fill, c.alignment, c.border = copy(cab.font), copy(cab.fill), copy(cab.alignment), copy(cab.border)
        ws.column_dimensions[col].width = ancho
    for n, fila in enumerate(TABLA_11):
        for k, v in enumerate(fila):
            c = ws.cell(4 + n, 1 + k)
            c.value = v
            if k >= 4:
                c.font, c.border, c.alignment = copy(ws.cell(4, 2).font), copy(ws.cell(4, 2).border), copy(ws.cell(4, 2).alignment)
        ws.cell(4 + n, 3).number_format = formatos[fila[3]]
    for f in range(10, 13):
        for col in range(1, 9):
            c = ws.cell(f, col)
            c.value = None
            c.fill = openpyxl.styles.PatternFill(fill_type=None)
            c.border = openpyxl.styles.Border()

    ws = libro['Lista de cotejo']
    ws['A1'].value = titulo_cotejo
    ws['B3'].value = 'Criterio'
    for n, (crit, texto, valor, cumple) in enumerate(CRITERIOS):
        ws.cell(4 + n, 2).value = crit
        ws.cell(4 + n, 3).value = texto
        ws.cell(4 + n, 4).value = valor
        ws.cell(4 + n, 5).value = cumple
    ws['D8'].number_format = '0.0%'
    ws['A11'].value = 'Nota: C-22 compara la diferencia de tickets ($ con sugerencia − $ sin sugerencia). Los demás criterios de la lista requieren observación directa.'


def main(antes, plantilla, salida, salida_o2=None):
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

    ordenar_indicadores(libro, 'LISTA DE COTEJO · criterios verificables · medición O₁ (método tradicional)')
    libro.save(salida)

    # Libro O2: mismos datos, solo se ordenan las hojas Indicadores y Lista de cotejo
    if salida_o2:
        libro = openpyxl.load_workbook(plantilla)
        ordenar_indicadores(libro, 'LISTA DE COTEJO · criterios verificables · medición O₂ (sistema web)')
        libro.save(salida_o2)


if __name__ == '__main__':
    main(*sys.argv[1:5])
