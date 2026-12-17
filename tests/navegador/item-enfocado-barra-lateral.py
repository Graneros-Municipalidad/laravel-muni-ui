#!/usr/bin/env python3
"""El ítem enfocado de la barra lateral de Filament se lee, medido por píxel.

    .venv-a11y/bin/python tests/navegador/item-enfocado-barra-lateral.py [build/item-enfocado-barra-lateral]

Lo corre `tests/ItemEnfocadoDeLaBarraLateralTest.php` después de generar el banco
con el CSS real de Filament y el tema municipal encima. Corre en los TRES motores
(Chromium, Firefox y WebKit); un motor que no arranca es un FALLO, no un salto.
Por cada motor, página (claro, oscuro), ancho (1440×900 y 390×844) e ítem (normal
y activo), se llega al ítem con Tab y, con `:focus-visible` verdadero, se mide
sobre la captura:

  · rótulo (WCAG 1.4.3): fondo = color más frecuente en la caja del rótulo;
    texto = el píxel de esa caja que más contrasta con el fondo. Mínimo 4,5:1.
  · icono (WCAG 1.4.11): lo mismo en la caja del icono. Mínimo 3:1.
  · contorno de foco (2.4.7 y 1.4.11): color más frecuente en la franja de 2 a 5
    px fuera del ítem contra el más frecuente en la separación (0 a 2 px) y en el
    exterior (5 a 8 px). Mínimo 3:1 contra los dos.

Antes del arreglo, en claro el ítem normal enfocado da 1,21:1 el rótulo y 2,50:1
el icono (dev-68, inventario-graneros). Movimiento reducido emulado; antes de cada
captura se espera a que terminen las animaciones (el tema anima el fondo 160 ms y
esa transición no se apaga con movimiento reducido) y a dos fotogramas.

Devuelve 0 si todo pasa; 1 con la lista de fallos; 2 si el banco no está.
"""
from __future__ import annotations

import struct
import sys
import zlib
from collections import Counter
from pathlib import Path

RAIZ = Path(__file__).resolve().parent.parent.parent
BANCO = Path(sys.argv[1]) if len(sys.argv) > 1 else RAIZ / "build" / "item-enfocado-barra-lateral"
MOTORES = ("chromium", "firefox", "webkit")
ANCHOS = ((1440, 900), (390, 844))
ITEMS = ("item-normal", "item-activo")
MIN_TEXTO, MIN_ICONO, MIN_CONTORNO = 4.5, 3.0, 3.0


def png_rgb(datos: bytes) -> list[bytearray]:
    """Decodifica un PNG RGB/RGBA de 8 bits a filas RGB."""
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
            if f == 1:
                linea[x] = (linea[x] + a) & 255
            elif f == 2:
                linea[x] = (linea[x] + b) & 255
            elif f == 3:
                linea[x] = (linea[x] + (a + b) // 2) & 255
            elif f == 4:
                p = a + b - c
                pa, pb, pc = abs(p - a), abs(p - b), abs(p - c)
                linea[x] = (linea[x] + (a if pa <= pb and pa <= pc else b if pb <= pc else c)) & 255
        previa = linea
        filas.append(linea if bpp == 3 else bytearray(v for k, v in enumerate(linea) if k % 4 != 3))
    return filas


def lum(c: tuple[int, int, int]) -> float:
    v = [x / 255 for x in c]
    v = [x / 12.92 if x <= 0.04045 else ((x + 0.055) / 1.055) ** 2.4 for x in v]
    return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2]


def contraste(p: tuple[int, int, int], q: tuple[int, int, int]) -> float:
    a, b = lum(p), lum(q)
    return (max(a, b) + 0.05) / (min(a, b) + 0.05)


def px(img: list[bytearray], x: int, y: int) -> tuple[int, int, int]:
    return tuple(img[y][x * 3:x * 3 + 3])


def caja_px(img: list[bytearray], c: dict) -> list[tuple[int, int, int]]:
    x0, y0 = int(c["x"]), int(c["y"])
    x1, y1 = int(c["x"] + c["width"]), int(c["y"] + c["height"])
    return [px(img, x, y) for y in range(y0, y1) for x in range(x0, x1)]


def anillo(img: list[bytearray], c: dict, desde: int, hasta: int) -> list[tuple[int, int, int]]:
    x0, y0 = int(c["x"]), int(c["y"])
    x1, y1 = int(c["x"] + c["width"]), int(c["y"] + c["height"])
    alto, ancho = len(img), len(img[0]) // 3
    salida = []
    for y in range(max(0, y0 - hasta), min(alto, y1 + hasta)):
        for x in range(max(0, x0 - hasta), min(ancho, x1 + hasta)):
            if not (x0 - desde <= x < x1 + desde and y0 - desde <= y < y1 + desde):
                salida.append(px(img, x, y))
    return salida


def frente_y_fondo(pixeles: list[tuple[int, int, int]]) -> tuple[float, tuple, tuple]:
    fondo = Counter(pixeles).most_common(1)[0][0]
    frente = max(pixeles, key=lambda p: contraste(p, fondo))
    return contraste(frente, fondo), frente, fondo


def hexa(c: tuple) -> str:
    return "#" + "".join(f"{v:02x}" for v in c)


CAJAS = """id => {
  const caja = el => { const r = el.getBoundingClientRect();
    return {x: r.x + scrollX, y: r.y + scrollY, width: r.width, height: r.height}; };
  const li = document.getElementById(id), a = li.querySelector('.fi-sidebar-item-btn');
  return {btn: caja(a), rotulo: caja(li.querySelector('.fi-sidebar-item-label')),
          icono: caja(li.querySelector('.fi-sidebar-item-icon'))};
}"""


def medir(navegador, motor: str, paginas: list[Path]) -> list[str]:
    fallos: list[str] = []
    for ruta in paginas:
        for ancho, alto in ANCHOS:
            ctx = navegador.new_context(viewport={"width": ancho, "height": alto}, device_scale_factor=1,
                                        reduced_motion="reduce")
            pagina = ctx.new_page()
            pagina.goto(ruta.as_uri())
            pagina.focus("#antes")
            for ident in ITEMS:
                pagina.keyboard.press("Tab")
                # El tema anima el fondo del ítem 160 ms y esa transición NO se apaga con
                # movimiento reducido. Una espera fija no alcanza con el equipo cargado
                # (WebKit llegó a capturar el fotograma anterior): se espera a que
                # terminen todas las animaciones y a dos fotogramas más.
                pagina.evaluate("() => Promise.allSettled(document.getAnimations().map(a => a.finished))")
                pagina.evaluate("() => new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r)))")
                pagina.wait_for_timeout(100)
                etiqueta = f"{motor} · {ruta.stem} · {ancho}px · {ident}"
                estado = pagina.evaluate(
                    "() => { const e = document.activeElement;"
                    " return {li: e.closest('li') ? e.closest('li').id : '', fv: e.matches(':focus-visible')}; }")
                if estado["li"] != ident or not estado["fv"]:
                    fallos.append(f"{etiqueta}: Tab no llegó al ítem con :focus-visible ({estado})")
                    continue
                cajas = pagina.evaluate(CAJAS, ident)
                img = png_rgb(pagina.screenshot(full_page=True))
                for parte, minimo in (("rotulo", MIN_TEXTO), ("icono", MIN_ICONO)):
                    ratio, frente, fondo = frente_y_fondo(caja_px(img, cajas[parte]))
                    if ratio < minimo:
                        fallos.append(f"{etiqueta}: {parte} {hexa(frente)} sobre {hexa(fondo)} = {ratio:.2f}:1 (mínimo {minimo}:1)")
                contorno = Counter(anillo(img, cajas["btn"], 2, 5)).most_common(1)[0][0]
                for nombre, desde, hasta in (("separación", 0, 2), ("exterior", 5, 8)):
                    vecino = Counter(anillo(img, cajas["btn"], desde, hasta)).most_common(1)[0][0]
                    ratio = contraste(contorno, vecino)
                    if ratio < MIN_CONTORNO:
                        fallos.append(f"{etiqueta}: contorno {hexa(contorno)} contra la {nombre} {hexa(vecino)} = {ratio:.2f}:1 (mínimo 3:1)")
            ctx.close()
    return fallos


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


if __name__ == "__main__":
    sys.exit(main())
