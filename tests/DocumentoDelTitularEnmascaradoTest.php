<?php

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Muni\Shared\Privacidad\Contratos\BuscaTitulares;
use Muni\Shared\Privacidad\Contratos\TitularDeDatos;
use Muni\Shared\Privacidad\Modelos\Solicitud;
use Muni\Shared\Privacidad\ResultadoVerificacion;
use Muni\Shared\Privacidad\Solicitudes;
use Muni\Shared\Privacidad\TipoDeSolicitud;
use Muni\Ui\Filament\Privacidad\DocumentoEnmascarado;
use Muni\Ui\Filament\Privacidad\SolicitudResource;
use Muni\Ui\Filament\Privacidad\SolicitudResource\Pages\CreateSolicitud;
use Muni\Ui\Filament\Privacidad\SolicitudResource\Pages\ListSolicitudes;
use Muni\Ui\Tests\Fixtures\UsuarioDePrueba;
use Muni\Ui\Tests\Fixtures\VecinoConRun;

use function Pest\Livewire\livewire;

/*
 * El documento del titular nunca sale entero por el panel ARCOP.
 *
 * El alta verifica la identidad pidiendo la cédula en el mesón
 * (`VerificadorIdentidad`, campo «credencial»). Si el panel muestra el RUN
 * completo en algún lado, quien tenga `view_any_solicitud` lo copia y la
 * verificación presencial deja de verificar. Se muestra lo justo para
 * distinguir a dos vecinos: los últimos tres dígitos del cuerpo y el
 * verificador (`•••678-5`), el mismo formato del buscador de inventario.
 *
 * Cada vía de salida del documento tiene su prueba: la columna «Titular» del
 * listado (HTML y estado de Livewire), la etiqueta del titular elegido en el
 * alta (HTML y estado de Livewire) y la búsqueda global, que hoy no existe y
 * no debe aparecer sin que alguien lo decida.
 */

const RUN_DE_PRUEBA = '12.345.678-5';

/** Las formas en que el cuerpo del RUN de prueba no puede aparecer. */
const CUERPOS_DEL_RUN = ['12.345.678', '12345678', '345.678', '345678'];

function titularConRun(?string $run = RUN_DE_PRUEBA): VecinoConRun
{
    return VecinoConRun::create([
        'padron' => $run,
        'nombre_completo' => 'Rocío Paredes',
        'correo' => 'rocio@example.test',
        'fecha_nacimiento' => '1985-03-10',
    ]);
}

function solicitudDeTitularConRun(VecinoConRun $titular): Solicitud
{
    return app(Solicitudes::class)->registrar(
        $titular,
        TipoDeSolicitud::Acceso,
        'Lo que pide la vecina.',
        new ResultadoVerificacion(true, 'cedula_presencial'),
    );
}

function buscadorDeTitularesConRun(): BuscaTitulares
{
    return new class implements BuscaTitulares
    {
        public function buscar(string $termino): array
        {
            return [];
        }

        public function encontrar(int|string $clave): (Model&TitularDeDatos)|null
        {
            return VecinoConRun::query()->find($clave);
        }
    };
}

/** Todo lo que el navegador recibe de un componente: el HTML y el estado serializado. */
function loQueRecibeElNavegador(mixed $componente): string
{
    return $componente->html().json_encode($componente->getData(), JSON_UNESCAPED_UNICODE);
}

beforeEach(function () {
    View::share('errors', new ViewErrorBag);

    Filament::setCurrentPanel(Filament::getPanel('arcop'));
    Filament::bootCurrentPanel();

    Gate::before(fn (UsuarioDePrueba $usuario, string $permiso) => in_array($permiso, $usuario->permisos, true) ?: null);

    $usuaria = UsuarioDePrueba::create([
        'name' => 'Funcionaria de mesón',
        'email' => 'meson'.random_int(1, 999_999).'@example.test',
        'password' => bcrypt('secreto'),
    ]);

    $this->actingAs($usuaria->conPermisos(['view_any_solicitud', 'create_solicitud']));
});

// ─── La máscara ──────────────────────────────────────────────────────────────

it('enmascara el documento dejando solo lo justo para distinguir', function (?string $documento, string $esperado) {
    expect(DocumentoEnmascarado::de($documento))->toBe($esperado);
})->with([
    'RUN con puntos y guion' => ['12.345.678-5', '•••678-5'],
    'RUN sin puntos' => ['12345678-5', '•••678-5'],
    'RUN con espacios alrededor' => ['  12.345.678-5 ', '•••678-5'],
    'RUN de siete dígitos' => ['9.876.543-2', '•••543-2'],
    'RUN con verificador K minúscula' => ['9.876.543-k', '•••543-K'],
    'RUN sin guion: no se adivina el verificador' => ['123456785', '•••785'],
    'RUN detrás de un rótulo' => ['RUN 12.345.678-5', '•••678-5'],
    'pasaporte de ocho caracteres' => ['P1234567', '•••567'],
    'siete caracteres: se ven tres, quedan cuatro ocultos' => ['AB12345', '•••345'],
    'seis caracteres: no se muestra nada' => ['ABC123', '•••'],
    'padrón de cinco dígitos: no se muestra nada' => ['Padrón 54321', '•••'],
    'padrón largo detrás de su rótulo' => ['Padrón 1234567', '•••567'],
    'documento de cuatro caracteres' => ['AB12', '•••'],
    'documento corto: no se muestra nada' => ['X1', '•••'],
    'tres caracteres: no se muestra nada' => ['123', '•••'],
    'vacío' => ['', 'sin documento'],
    'en blanco' => ['   ', 'sin documento'],
    'nulo' => [null, 'sin documento'],
]);

// ─── Vía 1: la columna «Titular» del listado ─────────────────────────────────

it('la etiqueta de la solicitud lleva el documento enmascarado', function () {
    $solicitud = solicitudDeTitularConRun(titularConRun());

    expect(SolicitudResource::etiquetaTitular($solicitud))->toBe('Rocío Paredes (•••678-5)');
});

it('el listado no entrega el RUN del titular, ni en el HTML ni en el estado de Livewire', function () {
    $solicitud = solicitudDeTitularConRun(titularConRun());

    $listado = livewire(ListSolicitudes::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$solicitud]);

    $recibido = loQueRecibeElNavegador($listado);

    foreach (CUERPOS_DEL_RUN as $cuerpo) {
        expect($recibido)->not->toContain($cuerpo);
    }

    expect($listado->html())->toContain('Rocío Paredes (•••678-5)');
});

it('un titular sin documento se lista sin romper', function () {
    $solicitud = solicitudDeTitularConRun(titularConRun(null));

    livewire(ListSolicitudes::class)->assertOk()->assertCanSeeTableRecords([$solicitud]);

    expect(SolicitudResource::etiquetaTitular($solicitud))->toBe('Rocío Paredes (sin documento)');
});

it('los casos anonimizado y huérfano se siguen mostrando como lo que son', function () {
    $anonimizada = solicitudDeTitularConRun(titularConRun());
    $anonimizada->forceFill(['titular_id' => null])->saveQuietly();

    $huerfana = solicitudDeTitularConRun(titularConRun('9.876.543-2'));
    VecinoConRun::query()->whereKey($huerfana->getAttribute('titular_id'))->delete();

    livewire(ListSolicitudes::class)->assertOk();

    expect(SolicitudResource::etiquetaTitular($anonimizada->refresh()))->toBe('Caso anonimizado')
        ->and(SolicitudResource::etiquetaTitular($huerfana->refresh()))->toBe('Titular no disponible');
});

// ─── Vía 2: el titular elegido en el alta ────────────────────────────────────

it('la etiqueta del titular elegido en el alta lleva el documento enmascarado', function () {
    expect(SolicitudResource::etiquetaDeTitular(titularConRun()))->toBe('Rocío Paredes — •••678-5')
        ->and(SolicitudResource::etiquetaDeTitular(null))->toBeNull();
});

it('el alta con un titular elegido no entrega su RUN, ni en el HTML ni en el estado de Livewire', function () {
    Filament::getPanel('arcop')->getPlugin('panel-arcop')->titulares(buscadorDeTitularesConRun());
    $titular = titularConRun();

    $alta = livewire(CreateSolicitud::class)
        ->assertOk()
        ->fillForm(['titular_id' => $titular->getKey()]);

    $recibido = loQueRecibeElNavegador($alta);

    foreach (CUERPOS_DEL_RUN as $cuerpo) {
        expect($recibido)->not->toContain($cuerpo);
    }

    // El selector viaja dentro de `Js::from()`, que escapa el `•` como `\u2022`:
    // se comprueba la cola visible, que solo puede venir de la etiqueta.
    expect($alta->html())->toContain('678-5');
});

// ─── Vía 4: la búsqueda global ───────────────────────────────────────────────

it('las solicitudes ARCOP no entran a la búsqueda global del panel', function () {
    expect(SolicitudResource::getGloballySearchableAttributes())->toBe([]);
});
