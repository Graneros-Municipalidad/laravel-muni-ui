<?php

use Filament\Facades\Filament;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Muni\Shared\Privacidad\Contratos\BuscaTitulares;
use Muni\Shared\Privacidad\Contratos\TitularDeDatos;
use Muni\Shared\Privacidad\Contratos\VerificadorIdentidad;
use Muni\Shared\Privacidad\Modelos\Solicitud;
use Muni\Shared\Privacidad\ResultadoVerificacion;
use Muni\Shared\Privacidad\Solicitante;
use Muni\Shared\Privacidad\TipoDeSolicitud;
use Muni\Ui\Filament\Privacidad\EtiquetaSaneada;
use Muni\Ui\Filament\Privacidad\SolicitudResource;
use Muni\Ui\Filament\Privacidad\SolicitudResource\Pages\CreateSolicitud;
use Muni\Ui\Tests\Fixtures\UsuarioDePrueba;
use Muni\Ui\Tests\Fixtures\Vecino;

use function Pest\Livewire\livewire;

/*
 * Ninguna etiqueta que el panel ARCOP muestra o serializa lleva el documento
 * completo del titular, aunque el sistema adoptante se lo entregue así.
 *
 * El buscador del alta es del adoptante (`BuscaTitulares::buscar()`), y el de
 * pruebas —`BuscadorDeVecinos`, el fixture real— arma la etiqueta con
 * `titularDocumento()` entero: es el adoptante descuidado contra el que el
 * paquete tiene que defenderse. El panel sanea cada etiqueta antes de
 * entregarla: reemplaza el documento del propio titular por su versión
 * enmascarada y enmascara todo lo que tenga forma de RUN chileno.
 *
 * Límite: un documento extranjero que la etiqueta escriba de otra forma que
 * `titularDocumento()` no se reconoce; eso solo lo protege el buscador.
 */

function vecinaDelBuscador(string $documento, string $nombre = 'Rocío Paredes'): Vecino
{
    return Vecino::create([
        'padron' => $documento,
        'nombre_completo' => $nombre,
        'correo' => 'vecina@example.test',
        'fecha_nacimiento' => '1985-03-10',
    ]);
}

/** Lo que el selector del alta recibe del servidor al buscar: la misma llamada que hace el navegador. */
function resultadosDelSelectorDelAlta(string $busqueda): array
{
    $alta = livewire(CreateSolicitud::class)->assertOk();

    return (array) $alta->instance()->callSchemaComponentMethod(
        'form.titular_id',
        'getSearchResultsForJs',
        ['search' => $busqueda],
    );
}

/** Los avisos que el alta dejó en el buzón de Filament, como texto. */
function avisosDelAltaSaneada(): string
{
    $buzon = app(NotificationMailbox::class);
    $buzon->flush();

    return collect($buzon->pull())
        ->map(fn (array $aviso): string => ((string) ($aviso['title'] ?? '')).' | '.((string) ($aviso['body'] ?? '')))
        ->implode("\n");
}

beforeEach(function () {
    View::share('errors', new ViewErrorBag);

    Filament::setCurrentPanel(Filament::getPanel('arcop'));
    Filament::bootCurrentPanel();

    Gate::before(fn (UsuarioDePrueba $usuario, string $permiso) => in_array($permiso, $usuario->permisos, true) ?: null);

    $usuaria = UsuarioDePrueba::create([
        'name' => 'Funcionaria de mesón',
        'email' => 'saneada'.random_int(1, 999_999).'@example.test',
        'password' => bcrypt('secreto'),
    ]);

    $this->actingAs($usuaria->conPermisos(['view_any_solicitud', 'create_solicitud']));
});

// ─── El saneador ─────────────────────────────────────────────────────────────

it('enmascara todo lo que tenga forma de RUN dentro de un texto', function (string $texto, string $esperado) {
    expect(EtiquetaSaneada::texto($texto))->toBe($esperado);
})->with([
    'RUN con puntos y guion' => ['Ana — 12.345.678-5', 'Ana — •••678-5'],
    'RUN sin puntos' => ['Ana (12345678-5)', 'Ana (•••678-5)'],
    'RUN sin guion' => ['Ana · 123456785', 'Ana · •••785'],
    'verificador k minúscula' => ['Ana — 12.345.678-k', 'Ana — •••678-K'],
    'RUN de siete dígitos' => ['Ana — 9.876.543-2', 'Ana — •••543-2'],
    'cuerpo de ocho dígitos solo' => ['Ana 12345678', 'Ana •••678'],
    'dos RUN' => ['12.345.678-5 / 9.876.543-2', '•••678-5 / •••543-2'],
    'teléfono de diez dígitos: no es RUN' => ['Fono 9876543210', 'Fono 9876543210'],
    'teléfono con espacios' => ['Fono +56 9 8765 4321', 'Fono +56 9 8765 4321'],
    'número corto' => ['Solicitud #12', 'Solicitud #12'],
    'sin números' => ['Rocío Paredes', 'Rocío Paredes'],
]);

it('reemplaza el documento del propio titular aunque no tenga forma de RUN', function () {
    $vecina = vecinaDelBuscador('54321', 'Marta Pino');

    expect(EtiquetaSaneada::deTitular('Marta Pino — Padrón 54321', $vecina))->toBe('Marta Pino — •••')
        ->and(EtiquetaSaneada::deTitular('Marta Pino — Padrón 54321', null))->toBe('Marta Pino — Padrón 54321');
});

// ─── Vía 3: las opciones del buscador del adoptante ──────────────────────────

it('las opciones del buscador real no llevan el RUN completo', function () {
    $vecina = vecinaDelBuscador('12.345.678-5');

    $opciones = SolicitudResource::buscarTitulares('Rocío');

    expect($opciones)->toBe([$vecina->id => 'Rocío Paredes — •••678-5']);
});

it('las opciones del buscador real no llevan un padrón completo', function () {
    $vecina = vecinaDelBuscador('54321', 'Marta Pino');

    expect(SolicitudResource::buscarTitulares('54321'))->toBe([$vecina->id => 'Marta Pino — •••']);
});

it('lo que recibe el navegador al buscar en el alta no lleva el RUN completo', function () {
    vecinaDelBuscador('12.345.678-5');

    $recibido = json_encode(resultadosDelSelectorDelAlta('Rocío'), JSON_UNESCAPED_UNICODE);

    foreach (['12.345.678', '12345678', '345.678', '345678'] as $cuerpo) {
        expect($recibido)->not->toContain($cuerpo);
    }

    expect($recibido)->toContain('•••678-5');
});

it('un buscador que escribe el RUN de otra forma que el titular también queda enmascarado', function () {
    $vecina = vecinaDelBuscador('12.345.678-5');

    Filament::getPanel('arcop')->getPlugin('panel-arcop')->titulares(new class implements BuscaTitulares
    {
        public function buscar(string $termino): array
        {
            return Vecino::query()->get()
                ->mapWithKeys(fn (Vecino $vecino): array => [
                    (int) $vecino->getKey() => $vecino->titularNombre().' · RUN 123456785',
                ])
                ->all();
        }

        public function encontrar(int|string $clave): (Model&TitularDeDatos)|null
        {
            return Vecino::query()->find($clave);
        }
    });

    expect(SolicitudResource::buscarTitulares('Rocío'))->toBe([$vecina->id => 'Rocío Paredes · RUN •••785']);
});

// ─── El aviso del alta con el motivo del verificador del adoptante ───────────

it('el aviso de identidad no verificada no repite un RUN que el verificador haya puesto en el motivo', function () {
    $vecina = vecinaDelBuscador('12.345.678-5');

    app()->bind(VerificadorIdentidad::class, fn () => new class implements VerificadorIdentidad
    {
        public function verificar(array $contexto): ResultadoVerificacion
        {
            return ResultadoVerificacion::fallida('cedula_presencial', 'se esperaba 12.345.678-5');
        }
    });

    livewire(CreateSolicitud::class)
        ->fillForm([
            'titular_id' => $vecina->id,
            'tipo' => TipoDeSolicitud::Acceso->value,
            'detalle' => 'Pide copia íntegra de sus datos.',
            'credencial' => '11.111.111-1',
            'solicitante' => Solicitante::Titular->value,
        ])
        ->call('create');

    $avisos = avisosDelAltaSaneada();

    expect(Solicitud::count())->toBe(0)
        ->and($avisos)->toContain('se esperaba •••678-5')
        ->and($avisos)->not->toContain('12.345.678');
});
