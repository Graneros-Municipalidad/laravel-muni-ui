<?php

use Filament\Facades\Filament;
use Illuminate\Support\Facades\Blade;
use Symfony\Component\Process\Process;

/*
|--------------------------------------------------------------------------
| EL ÍTEM ENFOCADO DE LA BARRA LATERAL
|--------------------------------------------------------------------------
|
| Reportado por dev-68 y dev-66 en inventario-graneros (390×844, claro): con
| `:focus-visible`, el rótulo del ítem quedaba a 1,21:1 (#cfe3e1 sobre #f4f4f5)
| y el icono a 2,50:1 (#7ea3a3 sobre #f4f4f5): WCAG 1.4.3 y 1.4.11.
|
| Causa: Filament pinta el ítem con foco igual que con hover,
| `hover:bg-gray-100 focus-visible:bg-gray-100` (sidebar.css, en
| `@layer components`). Este tema vuelve oscura la barra y fuerza rótulo e
| icono claros con `!important`, pero anulaba el fondo claro de Filament solo
| en `:hover` y en el ítem activo. Sin regla para `:focus-visible`, en claro
| sobrevivía el gray-100 bajo el texto claro. En oscuro Filament usa
| `bg-white/5`, que ya era oscuro.
|
| Arreglo: el foco toma exactamente lo del hover (fondo blanco al 6 %, rótulo
| blanco, icono lima). Se exige como REGLA GENERAL: cada regla del tema con
| `.fi-sidebar-item-btn:hover` tiene su gemela con `:focus-visible` y el mismo
| cuerpo, así un hover nuevo no puede volver a dejar el foco atrás.
*/

/** La hoja del tema sin comentarios. */
function iebHoja(): string
{
    return (string) preg_replace('#/\*.*?\*/#s', '', cssMuniUiFilament());
}

/** [selector normalizado => cuerpo normalizado] de cada selector simple de las reglas de la hoja. */
function iebReglas(): array
{
    preg_match_all('/([^{}]+)\{([^{}]*)\}/', iebHoja(), $reglas, PREG_SET_ORDER);

    $mapa = [];

    foreach ($reglas as [, $selector, $cuerpo]) {
        $cuerpo = trim((string) preg_replace('/\s+/', ' ', $cuerpo));

        foreach (explode(',', $selector) as $s) {
            $s = trim((string) preg_replace('/\s+/', ' ', $s));
            $mapa[$s] = isset($mapa[$s]) ? $mapa[$s].' '.$cuerpo : $cuerpo;
        }
    }

    return $mapa;
}

it('cada regla de hover del ítem de la barra tiene su gemela de foco con el mismo cuerpo', function () {
    $reglas = iebReglas();
    $hover = array_filter(array_keys($reglas), fn (string $s) => str_contains($s, '.fi-sidebar-item-btn:hover'));

    expect(count($hover))->toBeGreaterThanOrEqual(3, 'Se esperaban las tres reglas de hover del ítem (fondo, rótulo, icono).');

    foreach ($hover as $selector) {
        $foco = str_replace('.fi-sidebar-item-btn:hover', '.fi-sidebar-item-btn:focus-visible', $selector);

        expect(array_key_exists($foco, $reglas))->toBeTrue(
            "Falta «{$foco}»: con foco, Filament pone gray-100 bajo el texto claro del tema (1,21:1)."
        );
        expect(str_contains($reglas[$foco], $reglas[$selector]))->toBeTrue(
            "«{$foco}» no repite lo de «{$selector}» ({$reglas[$selector]})."
        );
    }
});

it('el foco del ítem anula el fondo claro de Filament con !important', function () {
    $reglas = iebReglas();

    expect($reglas['.fi-sidebar-item-btn:focus-visible'] ?? '')
        ->toMatch('/background\s*:\s*rgba\(255,255,255,\.06\)\s*!important/');
});

/*
|--------------------------------------------------------------------------
| Lo que el texto no ve: el banco de navegador
|--------------------------------------------------------------------------
|
| Con el CSS REAL de Filament (vendor/filament/filament/dist/theme.css), sus
| variables (@filamentStyles del panel «prueba») y este tema después, como lo
| carga el render hook STYLES_AFTER. Los ítems son
| `<x-filament-panels::sidebar.item>` de verdad (uno normal y uno activo)
| dentro de `.fi-sidebar.fi-sidebar-open`. Lo recorre
| `tests/navegador/item-enfocado-barra-lateral.py` en Chromium, Firefox y
| WebKit, a 1440×900 y a 390×844. Es el componente de Filament con el tema, no
| la ruta de un sistema host.
*/

function iebPython(): ?string
{
    $ruta = __DIR__.'/../.venv-a11y/bin/python';

    return is_executable($ruta) ? $ruta : null;
}

it('genera el banco de navegador en build/item-enfocado-barra-lateral/', function () {
    $temaFilament = __DIR__.'/../vendor/filament/filament/dist/theme.css';
    if (! is_file($temaFilament)) {
        $this->markTestSkipped('Sin vendor/filament no hay CSS real de Filament: el banco no se genera.');
    }

    Filament::setCurrentPanel(Filament::getPanel('prueba'));
    Filament::bootCurrentPanel();

    $variables = (string) preg_replace('#<(link|script)\b[^>]*>(</script>)?#i', '', Blade::render('@filamentStyles'));

    $item = fn (string $id, string $rotulo, bool $activo) => Blade::render(
        '<x-filament-panels::sidebar.item :url="$url" :active="$activo" icon="heroicon-o-archive-box" id="'.$id.'">'.$rotulo.'</x-filament-panels::sidebar.item>',
        ['url' => '#'.$id, 'activo' => $activo],
    );

    $cuerpo = '<p><a href="#antes" id="antes">Enlace antes</a></p>'
        .'<aside class="fi-sidebar fi-sidebar-open"><nav class="fi-sidebar-nav"><ul class="fi-sidebar-nav-groups">'
        .'<li class="fi-sidebar-group"><div class="fi-sidebar-group-btn"><span class="fi-sidebar-group-label">Inventario</span></div>'
        .'<ul class="fi-sidebar-group-items">'
        .$item('item-normal', 'Bienes', false)
        .$item('item-activo', 'Movimientos', true)
        .'</ul></li></ul></nav></aside>';

    $dir = __DIR__.'/../build/item-enfocado-barra-lateral';
    if (! is_dir($dir)) {
        mkdir($dir, 0775, true);
    }

    foreach (['claro' => false, 'oscuro' => true] as $nombre => $oscuro) {
        file_put_contents($dir.'/'.$nombre.'.html', '<!doctype html><html lang="es" class="fi'.($oscuro ? ' dark' : '').'">'
            .'<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            .'<title>Banco del ítem enfocado — '.$nombre.'</title>'
            .'<style>'.file_get_contents($temaFilament).'</style>'.$variables
            .'<style>'.cssMuniUiFilament().'</style></head><body class="fi-body">'.$cuerpo.'</body></html>');
    }

    $claro = (string) file_get_contents($dir.'/claro.html');
    expect($claro)->toContain('fi-sidebar-item-has-url')->toContain('fi-sidebar-item-label')->toContain('fi-sidebar-item-icon');
});

it('en Chromium, Firefox y WebKit: el ítem enfocado de la barra se lee (texto 4,5:1, icono 3:1) y su contorno se ve, en claro y en oscuro, a 1440 y a 390 px', function () {
    $python = iebPython();
    if ($python === null) {
        $this->markTestSkipped('Sin .venv-a11y (npm run a11y:instalar) no hay navegadores: se salta, no se da por hecha.');
    }

    $proceso = new Process([$python, __DIR__.'/navegador/item-enfocado-barra-lateral.py']);
    $proceso->setTimeout(900);
    $codigo = $proceso->run();

    expect($codigo)->toBe(0, $proceso->getOutput().$proceso->getErrorOutput());
});
