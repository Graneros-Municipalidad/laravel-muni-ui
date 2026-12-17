<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Muni\Ui\MuniUiServiceProvider;

/*
|--------------------------------------------------------------------------
| EL MUNICIPIO SE CONFIGURA; SIN CONFIG, LA SALIDA ES LA DE SIEMPRE
|--------------------------------------------------------------------------
*/

it('sin configuración la barra y el escudo dicen Graneros, como antes', function () {
    $html = Blade::render('<x-muni::gob-bar system="Licencias" />');

    expect($html)->toContain('<span class="muni-gob-bar__name">Municipalidad de Graneros</span>');
    expect($html)->toContain('alt="Escudo de la Municipalidad de Graneros"');
    expect($html)->toContain('src="'.asset('vendor/muni-ui/logo-graneros.png').'"');
});

it('el provider publica Graneros como valor por omisión', function () {
    expect(config('muni-ui.municipio.nombre'))->toBe('Graneros');
    expect(config('muni-ui.municipio.escudo'))->toBe('vendor/muni-ui/logo-graneros.png');
});

it('la config se puede publicar con el tag muni-ui-config', function () {
    $rutas = ServiceProvider::pathsToPublish(MuniUiServiceProvider::class, 'muni-ui-config');

    expect(array_values($rutas))->toContain(config_path('muni-ui.php'));
});

it('sin la clave de config (un host que no carga el provider) sigue diciendo Graneros', function () {
    config()->set('muni-ui', null);

    $html = Blade::render('<x-muni::gob-bar />');

    expect($html)->toContain('Municipalidad de Graneros');
    expect($html)->toContain('src="'.asset('vendor/muni-ui/logo-graneros.png').'"');
});

it('con configuración la barra y el escudo muestran otro municipio', function () {
    config()->set('muni-ui.municipio.nombre', 'Codegua');
    config()->set('muni-ui.municipio.escudo', 'img/escudo-codegua.png');

    $html = Blade::render('<x-muni::gob-bar system="Licencias" />');

    expect($html)->toContain('<span class="muni-gob-bar__name">Municipalidad de Codegua</span>');
    expect($html)->toContain('alt="Escudo de la Municipalidad de Codegua"');
    expect($html)->toContain('src="'.asset('img/escudo-codegua.png').'"');
    expect($html)->not->toContain('Municipalidad de Graneros');
    expect($html)->not->toContain('logo-graneros.png');
});

it('una config publicada con valores vacíos sigue mostrando Graneros', function () {
    config()->set('muni-ui.municipio', ['nombre' => '', 'escudo' => null]);

    $html = Blade::render('<x-muni::gob-bar />');

    expect($html)->toContain('Municipalidad de Graneros');
    expect($html)->toContain('src="'.asset('vendor/muni-ui/logo-graneros.png').'"');
});

it('la hoja imprimible toma el mismo municipio que su escudo', function () {
    expect(Blade::render('<x-muni::hoja type="Acta">x</x-muni::hoja>'))->toContain('Municipalidad de Graneros');

    config()->set('muni-ui.municipio.nombre', 'Codegua');
    config()->set('muni-ui.municipio.escudo', 'img/escudo-codegua.png');

    $html = Blade::render('<x-muni::hoja type="Acta">x</x-muni::hoja>');

    expect($html)->toContain('Municipalidad de Codegua');
    expect($html)->not->toContain('Municipalidad de Graneros');
    expect($html)->toContain('src="'.asset('img/escudo-codegua.png').'"');
    expect(Blade::render('<x-muni::hoja type="Acta" organization="Corporación X">x</x-muni::hoja>'))->toContain('Corporación X');
});

it('la prop src del escudo sigue ganando sobre la configuración', function () {
    config()->set('muni-ui.municipio.escudo', 'img/escudo-codegua.png');

    $html = Blade::render('<x-muni::gob-escudo src="https://cdn.ejemplo.invalid/escudo.png" />');

    expect($html)->toContain('src="https://cdn.ejemplo.invalid/escudo.png"');
});

it('el nombre configurado se escapa', function () {
    config()->set('muni-ui.municipio.nombre', '<b>X</b>');

    $html = Blade::render('<x-muni::gob-bar />');

    expect($html)->toContain('Municipalidad de &lt;b&gt;X&lt;/b&gt;');
    expect($html)->not->toContain('<b>X</b>');
});

it('DESIGN §1 dice qué se parametriza por municipio', function () {
    $design = (string) file_get_contents(__DIR__.'/../DESIGN.md');
    preg_match('/## 1\..*?(?=\n## 2\.)/s', $design, $m);

    expect($m[0] ?? '')->toContain('muni-ui.municipio.nombre');
    expect($m[0] ?? '')->toContain('muni-ui.municipio.escudo');
    expect($m[0] ?? '')->not->toContain('ni con el municipio');
});
