<?php

use Filament\Facades\Filament;
use Illuminate\Support\Facades\Blade;
use Symfony\Component\Process\Process;

/*
|--------------------------------------------------------------------------
| EL FOCO DEL BOTÓN DE COLOR DEL PANEL
|--------------------------------------------------------------------------
|
| Reportado por dev-66 en /admin/login (0.19 y 0.23.1, claro y oscuro): con
| `:focus-visible` verdadero, «Entrar» tenía `outline: none` y sus píxeles eran
| idénticos en reposo y con foco (WCAG 2.4.7).
|
| Causa: Filament 5 apaga el contorno de todo `.fi-btn` (`outline-none`) y dibuja
| el foco como `box-shadow` (`focus-visible:ring-2`) dentro de
| `@layer components`. Este tema declaraba, SIN capa,
| `.fi-btn.fi-color-primary { box-shadow: … }`: una regla sin capa le gana a
| cualquier capa, así que la sombra decorativa reemplazaba al anillo.
|
| Y aunque no lo pisara, el anillo de Filament en un botón de color es
| `color-500` al 50 % (`color-400` al 50 % en oscuro): compuesto sobre los fondos
| del panel da entre 1,37:1 y 2,22:1 en claro, bajo el 3:1 de 1.4.11. Por eso el
| indicador es un `outline` propio, que la cadena de sombras no toca, con
| `--muni-focus` (petróleo en claro, celeste en oscuro). El lima de la barra
| lateral NO sirve aquí: sobre el papel claro da 1,24–1,47:1.
|
| El foco va SIN capa y con `!important`, igual que el del campo
| (BordeDeCampoEnPanelTest): una utilidad suelta no debe poder apagarlo.
|
| Los alternadores (`label.fi-btn` tras un input y `.fi-btn[aria-pressed]`)
| quedan FUERA: Filament les da otro anillo y otro estado (presionado), y
| este arreglo no los mide. Por eso cada selector con `.fi-color` lleva
| `:not(label):not([aria-pressed])`.
*/

/** La hoja del tema sin comentarios. */
function fbpHoja(): string
{
    return (string) preg_replace('#/\*.*?\*/#s', '', cssMuniUiFilament());
}

/** La hoja sin los bloques `@layer … { … }` (contando llaves): lo que queda sin capa. */
function fbpSinCapas(string $css): string
{
    $salida = '';
    $desde = 0;

    while (preg_match('/@layer\s+[\w-]+\s*\{/', $css, $m, PREG_OFFSET_CAPTURE, $desde)) {
        $salida .= substr($css, $desde, $m[0][1] - $desde);
        $nivel = 1;

        for ($i = $m[0][1] + strlen($m[0][0]); $i < strlen($css) && $nivel > 0; $i++) {
            $nivel += $css[$i] === '{' ? 1 : ($css[$i] === '}' ? -1 : 0);
        }

        $desde = $i;
    }

    return $salida.substr($css, $desde);
}

/** Selectores (uno por elemento, normalizados) de las reglas sin capa cuyo cuerpo cumple `$patron`. */
function fbpSelectoresCon(string $patron): array
{
    preg_match_all('/([^{}]+)\{([^{}]*)\}/', fbpSinCapas(fbpHoja()), $reglas, PREG_SET_ORDER);

    $selectores = [];

    foreach ($reglas as [, $selector, $cuerpo]) {
        if (preg_match($patron, $cuerpo) !== 1) {
            continue;
        }

        foreach (explode(',', $selector) as $s) {
            $selectores[] = trim((string) preg_replace('/\s+/', ' ', $s));
        }
    }

    return $selectores;
}

const FBP_FOCO = '/outline\s*:\s*3px\s+solid\s+var\(--muni-focus\)\s*!important/';

const FBP_SIN_ALTERNADOR = ':not(label):not([aria-pressed])';

it('el botón de color del panel tiene un contorno de foco propio, sin capa y con !important', function () {
    $conFoco = fbpSelectoresCon(FBP_FOCO);

    $requeridos = [
        '.fi-btn.fi-color-primary'.FBP_SIN_ALTERNADOR.':focus-visible',
        '.fi-btn-color-primary:focus-visible',
        '.fi-btn.fi-color'.FBP_SIN_ALTERNADOR.':focus-visible',
    ];

    foreach ($requeridos as $requerido) {
        expect(in_array($requerido, $conFoco, true))->toBeTrue(
            "«{$requerido}» no declara `outline:3px solid var(--muni-focus) !important` sin capa: ".
            'la sombra decorativa del tema pisa el anillo de Filament y el foco no se ve (2.4.7).'
        );
    }

    // El mismo bloque separa el contorno 2px y sube el botón sobre su vecino
    // (en un grupo, el hermano siguiente pintaría encima del contorno).
    $hoja = fbpSinCapas(fbpHoja());
    preg_match('/\.fi-btn\.fi-color-primary'.preg_quote(FBP_SIN_ALTERNADOR, '/').':focus-visible[^{]*\{([^}]*)\}/', $hoja, $m);
    expect($m[1] ?? '')->toMatch('/outline-offset\s*:\s*2px/');
    expect($m[1] ?? '')->toMatch('/z-index\s*:\s*1\b/');
});

it('el contorno nuevo no alcanza a los alternadores (label y aria-pressed), que este arreglo no mide', function () {
    $sinExclusion = array_filter(
        fbpSelectoresCon(FBP_FOCO),
        fn (string $s) => str_contains($s, '.fi-btn.fi-color') && ! str_contains($s, FBP_SIN_ALTERNADOR),
    );

    expect($sinExclusion)->toBe([], 'Estos selectores también pintarían el foco de un alternador: '.implode(' | ', $sinExclusion));
});

it('ninguna regla sin capa le quita el contorno a un botón del panel', function () {
    $apagan = array_filter(
        fbpSelectoresCon('/outline(-style)?\s*:\s*(none|0)\b/'),
        fn (string $s) => str_contains($s, '.fi-btn'),
    );

    expect($apagan)->toBe([], 'Estas reglas apagan el contorno de un botón: '.implode(' | ', $apagan));
});

it('el contorno de foco del botón llega a 3:1 en claro y en oscuro sobre todo fondo del panel y del acceso', function () {
    $hoja = cssMuniUiFilament();
    $claro = bloqueTrasAncla($hoja, ':root{');
    $oscuro = bloqueTrasAncla($hoja, 'En oscuro mandan los tonos institucionales');

    $fondosClaro = [
        'página y acceso (#f8f5ec)' => '#f8f5ec',
        'tarjeta, sección y modal (#fff)' => '#ffffff',
        'barra superior' => colorResuelto('color-mix(in srgb,#ffffff 82%, var(--mg-papel))', $hoja),
    ];
    $fondosOscuro = [
        // La tarjeta del acceso no la toca el tema: Filament la pinta gray-900 (zinc).
        'tarjeta del acceso (gray-900 de Filament)' => '#18181b',
    ];
    foreach (['bg', 'surface', 'surface-2', 'surface-3'] as $n) {
        $fondosClaro["--muni-{$n}"] = tokenColor($claro, $hoja, $n);
        $fondosOscuro["--muni-{$n}"] = tokenColor($oscuro, $hoja, $n);
    }

    $fallos = [];
    foreach (['claro' => [$claro, $fondosClaro], 'oscuro' => [$oscuro, $fondosOscuro]] as $rama => [$bloque, $fondos]) {
        $foco = tokenColor($bloque, $hoja, 'focus');
        expect($foco)->not->toBeNull("La rama {$rama} no declara --muni-focus.");

        foreach ($fondos as $nombre => $fondo) {
            expect($fondo)->not->toBeNull("No se pudo resolver {$nombre} en {$rama}.");
            $ratio = ratioContraste($foco, $fondo);
            if ($ratio < 3.0) {
                $fallos[] = sprintf('%s %s sobre %s %s = %.2f:1', $rama, $foco, $nombre, $fondo, $ratio);
            }
        }
    }

    expect($fallos)->toBe([], implode(' · ', $fallos));
});

/*
|--------------------------------------------------------------------------
| Lo que el texto no ve: el banco de navegador
|--------------------------------------------------------------------------
|
| Con el CSS REAL de Filament (vendor/filament/filament/dist/theme.css), sus
| variables de color (@filamentStyles del panel «prueba», con el primario del
| MuniPanel) y este tema después, como lo carga el render hook STYLES_AFTER.
| Los botones son `<x-filament::button>` de verdad, en la tarjeta del acceso
| (.fi-simple-layout > .fi-simple-main) y en una sección del panel (.fi-body).
| Lo recorre `tests/navegador/foco-boton-del-panel.py` en Chromium, Firefox y
| WebKit. Es el COMPONENTE de Filament con el tema, no la ruta /admin/login de
| un sistema host: este paquete no tiene esa ruta.
*/

function fbpPython(): ?string
{
    $ruta = __DIR__.'/../.venv-a11y/bin/python';

    return is_executable($ruta) ? $ruta : null;
}

it('genera el banco de navegador en build/foco-boton-del-panel/', function () {
    $temaFilament = __DIR__.'/../vendor/filament/filament/dist/theme.css';
    if (! is_file($temaFilament)) {
        $this->markTestSkipped('Sin vendor/filament no hay CSS real de Filament: el banco no se genera.');
    }

    Filament::setCurrentPanel(Filament::getPanel('prueba'));
    Filament::bootCurrentPanel();

    // Solo las variables (`:root{--primary-500:…}` y `.fi-color-x{--color-500:…}`):
    // los <link> y <script> de assets apuntan a URLs del servidor, no a archivos.
    $variables = (string) preg_replace('#<(link|script)\b[^>]*>(</script>)?#i', '', Blade::render('@filamentStyles'));

    $colores = ['primary', 'danger', 'success', 'warning', 'info'];
    $botones = fn (string $sitio) => implode('', array_map(
        fn (string $c) => Blade::render('<x-filament::button type="button" :color="$c" id="'.$sitio.'-'.$c.'">Entrar</x-filament::button>', ['c' => $c]).' ',
        $colores,
    ));

    $cuerpo = '<p><a href="#antes" id="antes">Enlace antes</a></p>'
        .'<div class="fi-simple-layout"><main class="fi-simple-main"><form>'.$botones('acceso').'</form></main></div>'
        .'<div class="fi-body"><div class="fi-main-ctn"><main class="fi-main"><section class="fi-section" style="padding:24px">'.$botones('panel').'</section></main></div></div>';

    $dir = __DIR__.'/../build/foco-boton-del-panel';
    if (! is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    foreach (['claro' => false, 'oscuro' => true] as $nombre => $oscuro) {
        file_put_contents($dir.'/'.$nombre.'.html', '<!doctype html><html lang="es" class="fi'.($oscuro ? ' dark' : '').'">'
            .'<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            .'<title>Banco del foco del botón — '.$nombre.'</title>'
            .'<style>'.file_get_contents($temaFilament).'</style>'.$variables
            .'<style>'.cssMuniUiFilament().'</style></head><body>'.$cuerpo.'</body></html>');
    }

    expect(is_file($dir.'/claro.html') && is_file($dir.'/oscuro.html'))->toBeTrue();
    expect((string) file_get_contents($dir.'/claro.html'))->toContain('fi-color-primary')->toContain('--primary-600');
});

it('en Chromium, Firefox y WebKit: cada botón de color cambia de píxeles al recibir el foco por teclado, a 3:1 o más, en claro y en oscuro', function () {
    $python = fbpPython();
    if ($python === null) {
        $this->markTestSkipped('Sin .venv-a11y (npm run a11y:instalar) no hay Chromium: se salta, no se da por hecha.');
    }

    $proceso = new Process([$python, __DIR__.'/navegador/foco-boton-del-panel.py']);
    $proceso->setTimeout(900);
    $codigo = $proceso->run();

    expect($codigo)->toBe(0, $proceso->getOutput().$proceso->getErrorOutput());
});
