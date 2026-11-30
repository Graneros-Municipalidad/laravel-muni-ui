<?php

use Filament\Facades\Filament;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Muni\Shared\Privacidad\Modelos\EntradaBitacora;
use Muni\Shared\Privacidad\Modelos\Solicitud;
use Muni\Shared\Privacidad\Solicitante;
use Muni\Shared\Privacidad\TipoDeSolicitud;
use Muni\Ui\Filament\Privacidad\SolicitudResource\Pages\CreateSolicitud;
use Muni\Ui\Tests\Fixtures\UsuarioDePrueba;
use Muni\Ui\Tests\Fixtures\Vecino;

use function Pest\Livewire\livewire;

/*
 * La credencial del alta no se puede adivinar a fuerza de intentos.
 *
 * El alta compara lo que el funcionario tipea en «credencial» con el documento
 * del titular (`VerificadorIdentidad` del adoptante; acá `VerificadorDePadron`).
 * El panel muestra el documento enmascarado, y lo que queda oculto solo
 * protege si no se puede probar sin límite. Por eso los fallos se cuentan por
 * funcionario y por titular: con 5 fallos en 15 minutos en cualquiera de los
 * dos, el alta deja de verificar hasta que pase la ventana. El aviso es el
 * mismo en los dos casos y no dice nada del titular. Cada fallo queda en la
 * bitácora de privacidad, sin lo tipeado.
 */

const PADRON_DEL_TITULAR = '54321';

const CREDENCIAL_EQUIVOCADA = '00000';

function funcionariaDelMeson(): UsuarioDePrueba
{
    $usuaria = UsuarioDePrueba::create([
        'name' => 'Funcionaria de mesón',
        'email' => 'intentos'.random_int(1, 999_999).'@example.test',
        'password' => bcrypt('secreto'),
    ]);

    return $usuaria->conPermisos(['view_any_solicitud', 'create_solicitud']);
}

function vecinaDelMeson(string $padron = PADRON_DEL_TITULAR): Vecino
{
    return Vecino::create([
        'padron' => $padron,
        'nombre_completo' => 'Marta Pino',
        'correo' => 'marta@example.test',
        'fecha_nacimiento' => '1985-03-10',
    ]);
}

/** Envía el alta y devuelve los avisos que dejó, como texto. */
function intentarAlta(Vecino $vecina, string $credencial): string
{
    livewire(CreateSolicitud::class)
        ->fillForm([
            'titular_id' => $vecina->id,
            'tipo' => TipoDeSolicitud::Acceso->value,
            'detalle' => 'Pide copia íntegra de sus datos.',
            'credencial' => $credencial,
            'solicitante' => Solicitante::Titular->value,
        ])
        ->call('create');

    $buzon = app(NotificationMailbox::class);
    $buzon->flush();

    return collect($buzon->pull())
        ->map(fn (array $aviso): string => ((string) ($aviso['title'] ?? '')).' | '.((string) ($aviso['body'] ?? '')))
        ->implode("\n");
}

function fallarVeces(Vecino $vecina, int $veces): void
{
    for ($i = 0; $i < $veces; $i++) {
        intentarAlta($vecina, CREDENCIAL_EQUIVOCADA);
    }
}

beforeEach(function () {
    View::share('errors', new ViewErrorBag);

    Filament::setCurrentPanel(Filament::getPanel('arcop'));
    Filament::bootCurrentPanel();

    Gate::before(fn (UsuarioDePrueba $usuario, string $permiso) => in_array($permiso, $usuario->permisos, true) ?: null);
});

it('el tope es de 5 fallos en 15 minutos', function () {
    expect(CreateSolicitud::MAXIMO_FALLOS_DE_CREDENCIAL)->toBe(5)
        ->and(CreateSolicitud::VENTANA_DE_FALLOS_EN_SEGUNDOS)->toBe(900);
});

it('tras 5 fallos, ni la credencial correcta se verifica', function () {
    $vecina = vecinaDelMeson();
    $this->actingAs(funcionariaDelMeson());

    fallarVeces($vecina, 5);
    $avisos = intentarAlta($vecina, PADRON_DEL_TITULAR);

    expect(Solicitud::count())->toBe(0)
        ->and($avisos)->toContain(CreateSolicitud::AVISO_DE_TOPE_TITULO)
        ->and($avisos)->not->toContain('Marta Pino')
        ->and($avisos)->not->toContain(PADRON_DEL_TITULAR);
});

it('4 fallos todavía dejan registrar con la credencial correcta', function () {
    $vecina = vecinaDelMeson();
    $this->actingAs(funcionariaDelMeson());

    fallarVeces($vecina, 4);
    intentarAlta($vecina, PADRON_DEL_TITULAR);

    expect(Solicitud::count())->toBe(1);
});

it('el tope es por titular: otra funcionaria tampoco puede seguir probando con él', function () {
    $vecina = vecinaDelMeson();

    $this->actingAs(funcionariaDelMeson());
    fallarVeces($vecina, 5);

    $this->actingAs(funcionariaDelMeson());
    $avisos = intentarAlta($vecina, PADRON_DEL_TITULAR);

    expect(Solicitud::count())->toBe(0)
        ->and($avisos)->toContain(CreateSolicitud::AVISO_DE_TOPE_TITULO);
});

it('el tope es por funcionaria: no puede seguir probando con otro titular', function () {
    $this->actingAs(funcionariaDelMeson());
    fallarVeces(vecinaDelMeson(), 5);

    $otra = vecinaDelMeson('67890');
    $avisos = intentarAlta($otra, '67890');

    expect(Solicitud::count())->toBe(0)
        ->and($avisos)->toContain(CreateSolicitud::AVISO_DE_TOPE_TITULO);
});

it('el aviso del tope es el mismo por funcionaria y por titular: no enumera', function () {
    $porTitular = vecinaDelMeson();
    $this->actingAs(funcionariaDelMeson());
    fallarVeces($porTitular, 5);
    $this->actingAs(funcionariaDelMeson());
    $avisoPorTitular = intentarAlta($porTitular, PADRON_DEL_TITULAR);

    $this->actingAs(funcionariaDelMeson());
    fallarVeces(vecinaDelMeson('11111'), 5);
    $avisoPorFuncionaria = intentarAlta(vecinaDelMeson('22222'), '22222');

    expect($avisoPorTitular)->toBe($avisoPorFuncionaria)
        ->and($avisoPorTitular)->toBe(CreateSolicitud::AVISO_DE_TOPE_TITULO.' | '.CreateSolicitud::AVISO_DE_TOPE_CUERPO);
});

it('pasada la ventana se puede volver a intentar', function () {
    $vecina = vecinaDelMeson();
    $this->actingAs(funcionariaDelMeson());

    fallarVeces($vecina, 5);
    $this->travel(16)->minutes();
    intentarAlta($vecina, PADRON_DEL_TITULAR);

    expect(Solicitud::count())->toBe(1);
});

it('un acierto limpia los fallos previos de esa funcionaria y ese titular', function () {
    $vecina = vecinaDelMeson();
    $this->actingAs(funcionariaDelMeson());

    fallarVeces($vecina, 4);
    intentarAlta($vecina, PADRON_DEL_TITULAR);
    fallarVeces($vecina, 4);
    intentarAlta($vecina, PADRON_DEL_TITULAR);

    expect(Solicitud::count())->toBe(2);
});

it('cada fallo queda en la bitácora sin lo tipeado', function () {
    $vecina = vecinaDelMeson();
    $funcionaria = funcionariaDelMeson();
    $this->actingAs($funcionaria);

    fallarVeces($vecina, 3);

    $fallos = EntradaBitacora::where('evento', 'identidad.verificacion_fallida')->get();
    // Solo los datos del evento: las marcas de tiempo de la fila (`.000000Z`)
    // contienen ceros que no vienen de lo tipeado.
    $guardado = (string) json_encode($fallos->pluck('datos')->all());

    expect($fallos)->toHaveCount(3)
        ->and($fallos->pluck('titular_id')->map(fn (mixed $id): int => (int) $id)->unique()->values()->all())->toBe([(int) $vecina->getKey()])
        ->and($fallos->pluck('user_id')->map(fn (mixed $id): int => (int) $id)->unique()->values()->all())->toBe([(int) $funcionaria->getKey()])
        ->and($guardado)->not->toContain(CREDENCIAL_EQUIVOCADA)
        ->and($guardado)->not->toContain(hash('sha256', CREDENCIAL_EQUIVOCADA))
        ->and($guardado)->not->toContain(PADRON_DEL_TITULAR)
        ->and($fallos->pluck('datos')->unique()->values()->all())->toBe([['metodo' => 'padron_presencial']]);
});

it('un intento rechazado por el tope también queda en la bitácora y no llega al verificador', function () {
    $vecina = vecinaDelMeson();
    $this->actingAs(funcionariaDelMeson());

    fallarVeces($vecina, 5);
    intentarAlta($vecina, CREDENCIAL_EQUIVOCADA);

    expect(EntradaBitacora::where('evento', 'identidad.verificacion_fallida')->count())->toBe(5)
        ->and(EntradaBitacora::where('evento', 'identidad.verificacion_bloqueada')->count())->toBe(1);
});
