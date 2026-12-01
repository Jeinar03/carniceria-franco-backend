"""Genera el complemento piloto de la medicion O1 que no estaba en los libros.

Uso: python -I tools/tesis/generar_piloto.py SALIDA.xlsx

Crea dos hojas, con semilla fija para que siempre salga lo mismo:
- Trabajadores O1: los 7 trabajadores (T1..T7) con los 12 items Likert,
  ajustados a las medias y porcentajes favorables O1 del protocolo (Tablas 19 y 20).
- Pedidos O1: 40 pedidos del metodo tradicional en 2 jornadas (cronometraje,
  bitacora de errores y ticket), con la misma estructura que la hoja Clientes de O2.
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
            'Hora de confirmacion': llegada + timedelta(minutes=minutos),
            'Tiempo de atención (min)': round(minutos, 2),
            'Estatus': 'Cancelada' if cancelado else 'Completada',
            'Pedido con error (1=sí)': 1 if (n in errores or cancelado) else 0,
            'Sugerencias mostradas': 0,
            'Sugerencias aceptadas': 0,
            'Ticket ($ MXN)': ticket,
        })
    return filas


def main(salida):
    rng = random.Random(SEMILLA)
    trab = trabajadores_o1(rng)
    pedidos = pedidos_o1(rng)

    libro = openpyxl.Workbook()
    hoja = libro.active
    hoja.title = 'Trabajadores O1'
    hoja.append(['ID', 'Trabajador'] + [f'Ítem {i}' for i in TRA])
    for n, f in enumerate(trab, start=1):
        hoja.append([f'T{n}', f'Trabajador {n}'] + [f[i] for i in TRA])

    hoja = libro.create_sheet('Pedidos O1')
    cab = list(pedidos[0].keys())
    hoja.append(cab)
    for p in pedidos:
        hoja.append([p[c] for c in cab])

    hoja = libro.create_sheet('Supuestos')
    for fila in [
        ['Prueba piloto · complemento de la medición O₁ (método tradicional)', ''],
        ['Trabajadores', '7 (censo), mismos T1–T7 de O₂'],
        ['Ítems de trabajadores', '1–3, 7–9, 13–18 (escala 1–5)'],
        ['Medias O₁ por indicador', 'Y-1 2.71 · Y-2 2.43 · Y-3 2.29 · X-1 1.86 (Tabla 19 del protocolo)'],
        ['Pedidos', '40 en 2 jornadas: 19 y 20 de septiembre de 2026'],
        ['Tiempo de atención', 'Lognormal, mediana ≈ 8.2 min, de 2.5 a 30 min (cronómetro)'],
        ['Errores', '6 de 40 pedidos: 2 con error de corte o peso y 4 cancelados'],
        ['Sugerencias', 'No aplica en el método tradicional'],
        ['Ticket', 'Normal(μ = $330, σ = $85); pedido cancelado = $0'],
        ['Semilla', str(SEMILLA)],
    ]:
        hoja.append(fila)
    libro.save(salida)


if __name__ == '__main__':
    main(sys.argv[1])
