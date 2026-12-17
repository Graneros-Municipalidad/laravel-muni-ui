#!/usr/bin/env python3
"""Foco visible del botón de color del panel Filament, medido por píxel.

    .venv-a11y/bin/python tests/navegador/foco-boton-del-panel.py [build/foco-boton-del-panel]

Corre en los TRES motores (Chromium, Firefox y WebKit). Un motor que no arranca
(no instalado con `playwright install`) es un FALLO, no un salto.

Lo corre `tests/FocoDelBotonDelPanelTest.php` después de generar el banco con el
CSS real de Filament y el tema municipal encima. Por cada motor, cada página (claro, oscuro)
y cada botón de color (primary, danger, success, warning, info) en la tarjeta del
acceso y en una sección del panel:

  · se llega al botón con Tab (no con clic), así que `:focus-visible` es real;
  · el contorno computado es `solid` de 3 px;
  · en la franja donde va el contorno (de 2 a 5 px fuera del borde del botón), los
    píxeles que con foco contrastan 3:1 o más con el mismo píxel en reposo suman
    al menos el área mínima de WCAG 2.4.13: el perímetro del botón por 2 px.
    Antes del arreglo esa área es 0 (primary: la sombra del tema borra el anillo;
    el resto: el anillo de Filament es de 2 px pegado al botón y a 1,4–2,2:1).

Movimiento reducido emulado y una espera de 150 ms antes de cada captura: la
transición de Filament (75 ms) no se mide a mitad de camino.

Devuelve 0 si todo pasa; 1 con la lista de fallos; 2 si el banco no está.
"""
from __future__ import annotations

import struct
import sys
import zlib
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent.parent
BANCO = Path(sys.argv[1]) if len(sys.argv) > 1 else RAIZ / "build" / "foco-boton-del-panel"
COLORES = ("primary", "danger", "success", "warning", "info")
SITIOS = ("acceso", "panel")
MOTORES = ("chromium", "firefox", "webkit")
DESDE, HASTA = 2, 5  # outline-offset 2px + outline 3px


def png_rgb(datos: bytes) -> tuple[int, int, list[bytearray]]:
    """Decodifica un PNG RGB/RGBA de 8 bits (lo que devuelve Chromium) a filas RGB."""
    assert datos[:8] == b"\x89PNG\r\n\x1a\n"
    i, idat, ancho, alto, tipo = 8, b"", 0, 0, 0
    while i < len(datos):
        largo, = struct.unpack(">I", datos[i:i + 4])
        clase, cuerpo = datos[i + 4:i + 8], datos[i + 8:i + 8 + largo]
        if clase == b"IHDR":
            ancho, alto, prof, tipo = struct.unpack(">IIBB", cuerpo[:10])
            assert prof == 8 and tipo in (2, 6), f"PNG no soportado: prof={prof} tipo={tipo}"
        elif clase == b"IDAT":
            idat += cuerpo
        i += 12 + largo
    bpp = 4 if tipo == 6 else 3
    crudo, paso, filas, previa = zlib.decompress(idat), ancho * bpp, [], bytearray(ancho * bpp)
    for y in range(alto):
        f, linea = crudo[y * (paso + 1)], bytearray(crudo[y * (paso + 1) + 1:(y + 1) * (paso + 1)])
        for x in range(paso):
            a = linea[x - bpp] if x >= bpp else 0
            b, c = previa[x], (previa[x - bpp] if x >= bpp else 0)
            if f == 1: linea[x] = (linea[x] + a) & 255
            elif f == 2: linea[x] = (linea[x] + b) & 255
            elif f == 3: linea[x] = (linea[x] + (a + b) // 2) & 255
            elif f == 4:
                p = a + b - c
                pa, pb, pc = abs(p - a), abs(p - b), abs(p - c)
                linea[x] = (linea[x] + (a if pa <= pb and pa <= pc else b if pb <= pc else c)) & 255
        previa = linea
        filas.append(linea if bpp == 3 else bytearray(v for k, v in enumerate(linea) if k % 4 != 3))
    return ancho, alto, filas


def lum(r: int, g: int, b: int) -> float:
    c = [v / 255 for v in (r, g, b)]
    c = [v / 12.92 if v <= 0.04045 else ((v + 0.055) / 1.055) ** 2.4 for v in c]
    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2]


def contraste(p: tuple[int, int, int], q: tuple[int, int, int]) -> float:
    a, b = lum(*p), lum(*q)
    return (max(a, b) + 0.05) / (min(a, b) + 0.05)


def franja(caja: dict) -> list[tuple[int, int]]:
    x0, y0 = int(caja["x"]), int(caja["y"])
    x1, y1 = int(caja["x"] + caja["width"]), int(caja["y"] + caja["height"])
    puntos = []
    for y in range(y0 - HASTA, y1 + HASTA):
        for x in range(x0 - HASTA, x1 + HASTA):
            dentro = x0 - DESDE <= x < x1 + DESDE and y0 - DESDE <= y < y1 + DESDE
            if not dentro:
                puntos.append((x, y))
    return puntos


def main() -> int:
    from playwright.sync_api import sync_playwright

    paginas = [BANCO / f"{n}.html" for n in ("claro", "oscuro")]
    if not all(p.is_file() for p in paginas):
        print(f"Falta el banco en {BANCO}: corre antes el test que lo genera.")
        return 2

    fallos: list[str] = []
    with sync_playwright() as pw:
        for motor in MOTORES:
            try:
                navegador = getattr(pw, motor).launch()
            except Exception as error:  # noqa: BLE001 — un motor ausente se reporta, no se salta
                fallos.append(f"{motor}: no arranca ({str(error).splitlines()[0]})")
                continue
            try:
                fallos.extend(medir(navegador, motor, paginas))
            finally:
                navegador.close()

    for f in fallos:
        print("FALLA", f)
    print(f"{len(fallos)} fallo(s)")
    return 1 if fallos else 0


def medir(navegador, motor: str, paginas: list[Path]) -> list[str]:
    fallos: list[str] = []
    for ruta in paginas:
        ctx = navegador.new_context(viewport={"width": 1440, "height": 900}, device_scale_factor=1,
                                    reduced_motion="reduce")
        pagina = ctx.new_page()
        pagina.goto(ruta.as_uri())
        pagina.focus("#antes")
        pagina.wait_for_timeout(150)
        _, _, reposo = png_rgb(pagina.screenshot(full_page=True))

        for sitio in SITIOS:
            for color in COLORES:
                ident = f"{sitio}-{color}"
                pagina.keyboard.press("Tab")
                pagina.wait_for_timeout(150)
                estado = pagina.evaluate(
                    "() => { const e = document.activeElement, s = getComputedStyle(e);"
                    " return {id: e.id, fv: e.matches(':focus-visible'), os: s.outlineStyle,"
                    " ow: s.outlineWidth, oc: s.outlineColor}; }")
                etiqueta = f"{motor} · {ruta.stem} · {ident}"
                if estado["id"] != ident or not estado["fv"]:
                    fallos.append(f"{etiqueta}: Tab no llegó con :focus-visible (activo {estado})")
                    continue
                if estado["os"] != "solid" or estado["ow"] != "3px":
                    fallos.append(f"{etiqueta}: contorno {estado['os']} {estado['ow']} {estado['oc']} (se pide solid 3px)")
                caja = pagina.evaluate(
                    "id => { const r = document.getElementById(id).getBoundingClientRect();"
                    " return {x: r.x + scrollX, y: r.y + scrollY, width: r.width, height: r.height}; }", ident)
                _, _, foco = png_rgb(pagina.screenshot(full_page=True))
                puntos = franja(caja)
                cambian = 0
                for x, y in puntos:
                    a = tuple(reposo[y][x * 3:x * 3 + 3])
                    b = tuple(foco[y][x * 3:x * 3 + 3])
                    if contraste(a, b) >= 3.0:
                        cambian += 1
                minimo = 2 * 2 * (int(caja["width"]) + int(caja["height"]))
                if cambian < minimo:
                    fallos.append(f"{etiqueta}: {cambian} px del contorno cambian a 3:1 o más; el mínimo (perímetro × 2 px) es {minimo}")
        ctx.close()
    return fallos


if __name__ == "__main__":
    sys.exit(main())
