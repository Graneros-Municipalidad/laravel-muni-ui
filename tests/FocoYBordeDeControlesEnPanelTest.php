<?php

/*
|--------------------------------------------------------------------------
| FOCO DEL BOTÓN, LÍMITE DE LA CASILLA Y OBJETIVO TÁCTIL EN UN PANEL FILAMENT
|--------------------------------------------------------------------------
|
| Medido en navegador real sobre /admin/login de dispositivos-graneros
| (Filament 5.10, tema 0.19) y repetido en un banco con el tema de 0.22.1:
|
| 1. 2.4.7 Foco visible. Filament apaga el contorno de `.fi-btn` (`outline-none`)
|    y dibuja el foco con un anillo `box-shadow` dentro de sus capas. El tema
|    pone una sombra decorativa SIN capa en `.fi-btn.fi-color-primary`, que le
|    gana a cualquier capa: al tabular hasta «Entrar» el estilo computado no
|    cambiaba (outline none, la misma sombra). El indicador pasa a ser un
|    `outline`, igual que en los componentes <x-muni::*> (FocoVisibleTest).
|
|    En claro el anillo (--muni-focus, petróleo #355a63) y el fondo del botón
|    primario son EL MISMO color: 1:1. Ningún color único llega a 3:1 contra el
|    botón y contra la página a la vez (blanco contra petróleo da 7,52:1 y haría
|    falta 9:1), así que el anillo va separado 2px: lo que lo distingue del botón
|    es el hueco del fondo de la página, que sí mide 3:1 contra los dos.
|
| 2. 1.4.11 Contraste de UI. La casilla y el botón de radio dibujan su límite con
|    `ring-gray-950/10` (1,25:1 sobre blanco) y `ring-white/20` en oscuro
|    (1,65:1). Pasan al token del borde de campo, que ya mide 3:1.
|
| 3. Objetivo táctil. Con puntero grueso, botón, campo y botón de icono del campo
|    miden 44px (2.5.8 exige 24px; 44px es la regla del ecosistema para lo que
|    se usa con el teléfono en la mano).
*/

/** La hoja del tema sin comentarios. */
function fbcHoja(): string
{
    return (string) preg_replace('#/\*.*?\*/#s', '', cssMuniUiFilament());
}

/** El contenido de cada bloque que abre `$apertura` (regex), contando llaves. */
function fbcBloques(string $css, string $apertura): string
{
    $contenido = '';
    $desde = 0;

    while (preg_match($apertura, $css, $m, PREG_OFFSET_CAPTURE, $desde)) {
        $inicio = $m[0][1] + strlen($m[0][0]);
        $nivel = 1;

        for ($i = $inicio; $i < strlen($css) && $nivel > 0; $i++) {
            $nivel += $css[$i] === '{' ? 1 : ($css[$i] === '}' ? -1 : 0);
        }

        $contenido .= substr($css, $inicio, $i - $inicio - 1)."\n";
        $desde = $i;
    }

    return $contenido;
}

/** Lo que va dentro de `@layer components { … }`. */
function fbcCapa(string $css): string
{
    return fbcBloques($css, '/@layer\s+components\s*\{/');
}

/** Lo que queda fuera de toda capa `components`. */
function fbcSinCapa(string $css): string
{
    $capa = fbcCapa($css);

    return $capa === '' ? $css : str_replace(trim($capa), '', $css);
}

/** [selector normalizado, cuerpo] de cada regla simple de `$css`. */
function fbcReglas(string $css): array
{
    preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $reglas, PREG_SET_ORDER);

    return array_map(
        fn (array $r) => [trim((string) preg_replace('/\s+/', ' ', $r[1])), trim($r[2])],
        $reglas,
    );
}

/** Los selectores de una lista separada por comas de primer nivel. */
function fbcSelectores(string $lista): array
{
    $partes = [];
    $actual = '';
    $nivel = 0;

    foreach (str_split($lista) as $c) {
        $nivel += $c === '(' ? 1 : ($c === ')' ? -1 : 0);

        if ($c === ',' && $nivel === 0) {
            $partes[] = trim($actual);
            $actual = '';

            continue;
        }

        $actual .= $c;
    }

    $partes[] = trim($actual);

    return array_values(array_filter($partes, fn (string $p) => $p !== ''));
}

/** Mezcla `$frente` al `$alfa` sobre `$fondo` (lo que hace `bg-white/5`). */
function fbcCompuesto(string $frente, float $alfa, string $fondo): string
{
    $hex = '#';

    for ($i = 1; $i < 7; $i += 2) {
        $f = hexdec(substr($frente, $i, 2));
        $b = hexdec(substr($fondo, $i, 2));
        $hex .= str_pad(dechex((int) round($f * $alfa + $b * (1 - $alfa))), 2, '0', STR_PAD_LEFT);
    }

    return $hex;
}

/** El color primario que MuniPanel le da al panel: es el fondo del botón primario. */
function fbcFondoDelBotonPrimario(): string
{
    $fuente = (string) file_get_contents(__DIR__.'/../src/Filament/MuniPanel.php');

    expect(preg_match("/'primary'\s*=>\s*Color::hex\('(#[0-9a-fA-F]{6})'\)/", $fuente, $m))->toBe(1,
        'No se encontró el color primario del panel en MuniPanel.');

    return strtolower($m[1]);
}

/**
 * Las superficies sobre las que puede quedar un botón o una casilla, por rama.
 * La tarjeta de las páginas simples (ingreso, recuperación) es de Filament:
 * blanca en claro y gray-900 (#18181b) en oscuro; el tema no la repinta.
 *
 * @return array{claro: array<string, string>, oscuro: array<string, string>}
 */
function fbcSuperficies(): array
{
    $hoja = cssMuniUiFilament();
    $claro = bloqueTrasAncla($hoja, ':root{');
    $oscuro = bloqueTrasAncla($hoja, 'En oscuro mandan los tonos institucionales');

    $superficies = [
        'claro' => ['tarjeta de ingreso (blanco)' => '#ffffff'],
        'oscuro' => ['tarjeta de ingreso (gray-900)' => '#18181b'],
    ];

    foreach (['bg', 'surface', 'surface-2', 'surface-3'] as $n) {
        $superficies['claro']["--muni-{$n}"] = (string) tokenColor($claro, $hoja, $n);
        $superficies['oscuro']["--muni-{$n}"] = (string) tokenHex($oscuro, $n);
    }

    return $superficies;
}

/** El `--muni-{$token}` resuelto a hex en cada rama. */
function fbcTokenPorRama(string $token): array
{
    $hoja = cssMuniUiFilament();

    return [
        'claro' => tokenColor(bloqueTrasAncla($hoja, ':root{'), $hoja, $token),
        'oscuro' => tokenColor(bloqueTrasAncla($hoja, 'En oscuro mandan los tonos institucionales'), $hoja, $token),
    ];
}

/** Las reglas SIN capa que alcanzan al botón primario con foco de teclado. */
function fbcReglasDeFocoDelBoton(): array
{
    return array_values(array_filter(
        fbcReglas(fbcSinCapa(fbcHoja())),
        fn (array $r) => array_intersect(
            fbcSelectores($r[0]),
            ['.fi-btn:focus-visible', '.fi-btn.fi-color-primary:focus-visible'],
        ) !== [],
    ));
}

/** Los px de `outline-offset` de un cuerpo de regla, o null si no lo declara en px. */
function fbcSeparacionEnPx(string $cuerpo): ?float
{
    return preg_match('/(?:^|[;\s])outline-offset\s*:\s*(-?[\d.]+)px/', $cuerpo, $m) === 1 ? (float) $m[1] : null;
}

it('el botón con foco de teclado declara un outline propio, sin capa y con !important', function () {
    $reglas = fbcReglasDeFocoDelBoton();

    expect($reglas)->not->toBe([],
        'Ninguna regla sin capa alcanza a `.fi-btn.fi-color-primary:focus-visible`: la sombra decorativa del tema '
        .'pisa el anillo de Filament y el botón primario se queda sin indicador de foco (2.4.7).');

    $cuerpo = implode(';', array_column($reglas, 1));

    // Un outline REAL: algo que no sea none ni 0, con el token de foco del tema.
    expect((bool) preg_match('/(^|[;\s])outline\s*:\s*(?!none|0\b)[^;]*var\(--muni-focus\)[^;]*!important/', $cuerpo))->toBeTrue(
        "El foco del botón no declara `outline: … var(--muni-focus) !important`. Cuerpo: {$cuerpo}");

    // Al menos 2px de grosor (2.4.13 lo toma como referencia; 1px se pierde).
    expect((bool) preg_match('/(^|[;\s])outline\s*:\s*([2-9]|\d{2,})px\s+solid\b/', $cuerpo))->toBeTrue(
        "El outline del botón mide menos de 2px o no es sólido. Cuerpo: {$cuerpo}");

    // Y ninguna regla del tema lo vuelve a apagar.
    foreach (fbcReglas(fbcHoja()) as [$selector, $cuerpoRegla]) {
        if (str_contains($selector, '.fi-btn') && str_contains($selector, ':focus')) {
            expect(preg_match('/(^|[;\s])outline\s*:\s*(none|0)\b/', $cuerpoRegla))->toBe(0,
                "«{$selector}» apaga el contorno del botón.");
        }
    }
});

it('el anillo de foco del botón llega a 3:1 contra el fondo de la página, en claro y en oscuro', function () {
    $foco = fbcTokenPorRama('focus');
    $fallos = [];

    foreach (fbcSuperficies() as $rama => $superficies) {
        expect($foco[$rama])->not->toBeNull("No se pudo resolver --muni-focus en {$rama}.");

        foreach ($superficies as $nombre => $fondo) {
            $ratio = ratioContraste((string) $foco[$rama], $fondo);

            if ($ratio < 3.0) {
                $fallos[] = sprintf('%s: anillo %s sobre %s %s = %.2f:1', $rama, $foco[$rama], $nombre, $fondo, $ratio);
            }
        }
    }

    expect($fallos)->toBe([], implode(' · ', $fallos));
});

it('el anillo de foco se distingue del fondo del botón primario: 3:1 directo, o separado por un hueco que mide 3:1', function () {
    $boton = fbcFondoDelBotonPrimario();
    $foco = fbcTokenPorRama('focus');
    $separacion = fbcSeparacionEnPx(implode(';', array_column(fbcReglasDeFocoDelBoton(), 1)));
    $fallos = [];

    foreach (fbcSuperficies() as $rama => $superficies) {
        if (ratioContraste((string) $foco[$rama], $boton) >= 3.0) {
            continue;
        }

        // El anillo no contrasta con el botón (en claro son el mismo petróleo):
        // tiene que ir separado, y el hueco —el fondo de la página— es el que
        // carga el 3:1 contra el botón.
        if ($separacion === null || $separacion < 2.0) {
            $fallos[] = sprintf('%s: el anillo %s mide %.2f:1 contra el botón %s y no va separado 2px',
                $rama, $foco[$rama], ratioContraste((string) $foco[$rama], $boton), $boton);

            continue;
        }

        foreach ($superficies as $nombre => $fondo) {
            $ratio = ratioContraste($fondo, $boton);

            if ($ratio < 3.0) {
                $fallos[] = sprintf('%s: el hueco %s %s contra el botón %s = %.2f:1', $rama, $nombre, $fondo, $boton, $ratio);
            }
        }
    }

    expect($fallos)->toBe([], implode(' · ', $fallos));
});

it('la casilla y el botón de radio en reposo toman su límite del token de borde de campo', function () {
    $capa = fbcReglas(fbcCapa(fbcHoja()));

    foreach (["input[type='checkbox'].fi-checkbox-input" => 'casilla', "input[type='radio'].fi-radio-input" => 'botón de radio'] as $base => $nombre) {
        $selectores = [];
        $cuerpos = '';

        foreach ($capa as [$selector, $cuerpo]) {
            foreach (fbcSelectores($selector) as $uno) {
                if (str_starts_with($uno, $base) && str_contains($cuerpo, '--tw-ring-color')) {
                    $selectores[] = $uno;
                    $cuerpos .= $cuerpo.';';
                }
            }
        }

        expect($selectores)->not->toBe([],
            "La {$nombre} no redefine su anillo en @layer components: sigue con el gris de Filament, 1,25:1 en claro y 1,65:1 en oscuro (1.4.11 pide 3:1).");
        expect(str_contains($cuerpos, '--tw-ring-color:var(--muni-field-border)'))->toBeTrue(
            "La {$nombre} no usa --muni-field-border para su límite.");
        // Dentro de una capa, `!important` le ganaría hasta a las utilidades.
        expect(str_contains($cuerpos, '!important'))->toBeFalse("El límite de la {$nombre} lleva !important dentro de la capa.");

        // Solo en reposo: marcada, con foco, inválida y deshabilitada conservan
        // el color que les da Filament (primario, anillo de foco, peligro, atenuado).
        foreach ($selectores as $uno) {
            foreach ([':checked', ':focus', ':disabled', '.fi-invalid'] as $estado) {
                expect((bool) preg_match('/:not\([^)]*'.preg_quote($estado, '/').'/', $uno))->toBeTrue(
                    "«{$uno}» no excluye {$estado}: le cambiaría el color a un estado que no es reposo.");
            }
        }
    }

    // Fuera de la capa no queda nada que pise el anillo de la casilla.
    foreach (fbcReglas(fbcSinCapa(fbcHoja())) as [$selector, $cuerpo]) {
        if (preg_match('/\.fi-(checkbox|radio)-input/', $selector)) {
            expect(str_contains($cuerpo, '--tw-ring-color'))->toBeFalse(
                "«{$selector}» fija el anillo sin capa: ninguna utilidad ni estado de Filament podrá cambiarlo.");
        }
    }
});

it('el límite del campo y de la casilla llega a 3:1 en claro y en oscuro, también en la tarjeta de ingreso', function () {
    $borde = fbcTokenPorRama('field-border');
    $fallos = [];

    foreach (fbcSuperficies() as $rama => $superficies) {
        expect($borde[$rama])->not->toBeNull("No se pudo resolver --muni-field-border en {$rama}.");

        // 1.4.11 pide 3:1 contra lo adyacente, que son dos cosas: lo de afuera
        // (la superficie) y lo de adentro del control. Filament pinta el interior
        // `bg-white` en claro y `dark:bg-white/5` en oscuro.
        $adyacentes = $superficies;

        if ($rama === 'claro') {
            $adyacentes['interior (bg-white)'] = '#ffffff';
        } else {
            foreach ($superficies as $nombre => $fondo) {
                $adyacentes["interior (white/5 sobre {$nombre})"] = fbcCompuesto('#ffffff', 0.05, $fondo);
            }
        }

        foreach ($adyacentes as $nombre => $fondo) {
            $ratio = ratioContraste((string) $borde[$rama], $fondo);

            if ($ratio < 3.0) {
                $fallos[] = sprintf('%s: borde %s sobre %s %s = %.2f:1', $rama, $borde[$rama], $nombre, $fondo, $ratio);
            }
        }
    }

    expect($fallos)->toBe([], implode(' · ', $fallos));
});

it('con puntero grueso el botón, el campo y el botón de icono del campo miden 44px', function () {
    $capa = fbcCapa(fbcHoja());
    $tactil = fbcBloques($capa, '/@media\s*\(\s*pointer\s*:\s*coarse\s*\)\s*\{/');

    expect($tactil)->not->toBe('', 'Falta el bloque `@media (pointer:coarse)` dentro de @layer components.');

    $reglas = fbcReglas($tactil);

    /** El cuerpo de las reglas del bloque táctil que alcanzan a `$selector`. */
    $cuerpoDe = function (string $selector) use ($reglas): string {
        $cuerpos = '';

        foreach ($reglas as [$lista, $cuerpo]) {
            foreach (fbcSelectores($lista) as $uno) {
                if ($uno === $selector || str_starts_with($uno, $selector.':')) {
                    $cuerpos .= $cuerpo.';';
                }
            }
        }

        return $cuerpos;
    };

    // 2.75rem = 44px con la raíz en 16px, y crece si la persona agranda el texto.
    expect($cuerpoDe('.fi-btn'))->toContain('min-height:2.75rem');
    expect($cuerpoDe('.fi-input'))->toContain('min-height:2.75rem');
    expect($cuerpoDe('.fi-input-wrp .fi-icon-btn'))->toContain('min-height:2.75rem');
    expect($cuerpoDe('.fi-input-wrp .fi-icon-btn'))->toContain('min-width:2.75rem');

    // Sin !important: va en la capa para que una utilidad del host pueda ganarle.
    expect(str_contains($tactil, '!important'))->toBeFalse('El bloque táctil lleva !important dentro de la capa.');

    // Y fuera del bloque táctil la densidad de escritorio no cambia.
    foreach (fbcReglas(str_replace(trim($tactil), '', fbcHoja())) as [$selector, $cuerpo]) {
        if (preg_match('/(^|[\s,])\.fi-(btn|input)(?![\w-])/', $selector)) {
            expect(str_contains($cuerpo, 'min-height'))->toBeFalse(
                "«{$selector}» cambia el alto mínimo también con mouse.");
        }
    }
});
