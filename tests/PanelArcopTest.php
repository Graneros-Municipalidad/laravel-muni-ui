<?php

use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\NotificationMailbox;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Muni\Shared\Privacidad\Contratos\BuscaTitulares;
use Muni\Shared\Privacidad\DiscoEvidenciaNoConfigurado;
use Muni\Shared\Privacidad\EstadoDeSolicitud;
use Muni\Shared\Privacidad\Modelos\EntradaBitacora;
use Muni\Shared\Privacidad\Modelos\Solicitud;
use Muni\Shared\Privacidad\ResultadoVerificacion;
use Muni\Shared\Privacidad\Solicitante;
use Muni\Shared\Privacidad\Solicitudes;
use Muni\Shared\Privacidad\TipoDeSolicitud;
use Muni\Ui\Filament\Privacidad\SolicitudResource;
use Muni\Ui\Filament\Privacidad\SolicitudResource\Pages\CreateSolicitud;
use Muni\Ui\Filament\Privacidad\SolicitudResource\Pages\ListSolicitudes;
use Muni\Ui\Tests\Fixtures\BuscadorConMetodoProtegido;
use Muni\Ui\Tests\Fixtures\BuscadorConMetodoSinInterfaz;
use Muni\Ui\Tests\Fixtures\BuscadorQueDescribe;
use Muni\Ui\Tests\Fixtures\BuscadorSinAyuda;
use Muni\Ui\Tests\Fixtures\UsuarioDePrueba;
use Muni\Ui\Tests\Fixtures\Vecino;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

use function Pest\Livewire\livewire;

/*
 * El panel ARCOP montado en un sistema adoptante que NO es discapacidad.
 *
 * Todo lo que sigue corre contra `Vecino` —sin RUT, sin `nombres`/`apellidos`,
 * identificado por padrón municipal—, con su propio buscador y su propio
 * verificador de identidad. Ese es el punto entero del archivo: si estas
 * pruebas pasan, el recurso trabaja contra los contratos y no contra el
 * esquema del sistema donde nació. Probarlo con un modelo parecido a `Persona`
 * dejaría pasar justo el acoplamiento que la extracción vino a cortar.
 */

function vecino(array $atributos = []): Vecino
{
    return Vecino::create(array_merge([
        'padron' => (string) random_int(10_000, 99_999),
        'nombre_completo' => 'Ana Reyes Soto',
        'correo' => 'ana@example.test',
        // Adulta: el módulo exige la fecha acreditada para aplicar el régimen
        // de edad (NNA vs. mayor de edad).
        'fecha_nacimiento' => '1985-03-10',
    ], $atributos));
}

/** @param array<int, string> $permisos */
function funcionario(array $permisos): UsuarioDePrueba
{
    $usuario = UsuarioDePrueba::create([
        'name' => 'Funcionaria de prueba',
        'email' => 'f'.random_int(1, 999_999).'@example.test',
        'password' => bcrypt('secreto'),
    ]);

    return $usuario->conPermisos($permisos);
}

function solicitudDePrueba(TipoDeSolicitud $tipo, Vecino $titular): Solicitud
{
    return app(Solicitudes::class)->registrar(
        $titular,
        $tipo,
        'Lo que pide el vecino.',
        new ResultadoVerificacion(true, 'padron_presencial'),
    );
}

/**
 * Desde Filament 5.10.2 los avisos ya no viajan en la sesión: quedan pendientes en
 * el buzón (`NotificationMailbox`, en caché) y la sesión solo guarda su dirección.
 * Se publican los pendientes y se leen; cada prueba llama una sola vez.
 *
 * @return array<int, array<string, mixed>>
 */
function avisosDelBuzon(): array
{
    $buzon = app(NotificationMailbox::class);
    $buzon->flush();

    return $buzon->pull();
}

/**
 * Lo que el funcionario ve en pantalla.
 *
 * No se usa `assertNotified()`: compara solo el TÍTULO, y acá lo que hay que
 * probar es el CUERPO. Se leen las dos claves de sesión que mira
 * `Filament\Notifications\Livewire\Notifications`, porque durante la petición
 * de Livewire el aviso se mueve de una a la otra.
 */
function avisos(): string
{
    /** @var array<int, array<string, mixed>> $avisos */
    $avisos = class_exists(NotificationMailbox::class)
        ? avisosDelBuzon()
        : array_merge(
            (array) session()->get('filament.claimed_notifications', []),
            (array) session()->get('filament.notifications', []),
        );

    return collect($avisos)
        ->map(fn (array $aviso): string => ((string) ($aviso['title'] ?? '')).' | '.((string) ($aviso['body'] ?? '')))
        ->implode("\n");
}

beforeEach(function () {
    // Fuera de una petición HTTP nadie corre ShareErrorsFromSession, y Livewire
    // da por hecho que `errors` está compartido: sin esto, renderizar cualquier
    // página del panel truena con un ViewErrorBag nulo.
    View::share('errors', new ViewErrorBag);

    Filament::setCurrentPanel(Filament::getPanel('arcop'));
    Filament::bootCurrentPanel();

    // Los permisos del adoptante imaginario viven en la fila, no en Shield: el
    // paquete no depende de Shield y esta prueba tampoco debe.
    Gate::before(fn (UsuarioDePrueba $usuario, string $permiso) => in_array($permiso, $usuario->permisos, true) ?: null);

    $this->resolutora = funcionario(['view_any_solicitud', 'create_solicitud', 'resolver_solicitud_arcop']);
});

// ─── El titular no es Persona ────────────────────────────────────────────────

it('lista las solicitudes de un titular que no es Persona', function () {
    $solicitud = solicitudDePrueba(TipoDeSolicitud::Acceso, vecino());

    $this->actingAs($this->resolutora);

    livewire(ListSolicitudes::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$solicitud]);

    // Y el nombre sale del contrato, no de columnas adivinadas.
    expect(SolicitudResource::etiquetaTitular($solicitud))->toBe('Ana Reyes Soto (•••)');
});

it('el buscador de titulares lo pone el adoptante', function () {
    $vecina = vecino(['nombre_completo' => 'Marta Pino', 'padron' => '54321']);
    vecino(['nombre_completo' => 'Otro Vecino', 'padron' => '99999']);

    $this->actingAs($this->resolutora);

    // Se busca por padrón, que es lo que este registro tiene: si el recurso
    // hubiera conservado la búsqueda por RUT de discapacidad, acá no habría
    // ningún resultado.
    expect(SolicitudResource::buscarTitulares('54321'))
        ->toBe([$vecina->id => 'Marta Pino — •••']);
});

it('recibe una solicitud acreditando la identidad como lo decide el adoptante', function () {
    $vecina = vecino();

    $this->actingAs($this->resolutora);

    livewire(CreateSolicitud::class)
        ->fillForm([
            'titular_id' => $vecina->id,
            'tipo' => TipoDeSolicitud::Acceso->value,
            'detalle' => 'Pide copia íntegra de sus datos.',
            'credencial' => (string) $vecina->padron,
            'solicitante' => Solicitante::Titular->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $solicitud = Solicitud::where('titular_type', $vecina->getMorphClass())
        ->where('titular_id', $vecina->getKey())
        ->latest('id')
        ->first();

    expect($solicitud)->not->toBeNull()
        ->and($solicitud->getAttribute('sistema'))->toBe('prueba')
        ->and($solicitud->estado)->toBe(EstadoDeSolicitud::Recibida)
        // El método de verificación es el del adoptante, no el de discapacidad.
        ->and($solicitud->verificacion_identidad['metodo'])->toBe('padron_presencial')
        ->and($solicitud->verificacion_identidad['evidencia'])->toHaveKey('padron_hash')
        ->and($solicitud->getAttribute('user_registro_id'))->toBe($this->resolutora->id);

    expect(EntradaBitacora::where('evento', 'solicitud.registrada')->count())->toBe(1);
});

it('una credencial que no acredita al titular no registra nada y muestra el motivo del adoptante', function () {
    $vecina = vecino();

    $this->actingAs($this->resolutora);

    livewire(CreateSolicitud::class)
        ->fillForm([
            'titular_id' => $vecina->id,
            'tipo' => TipoDeSolicitud::Acceso->value,
            'detalle' => 'Pide copia íntegra de sus datos.',
            'credencial' => '00000',
            'solicitante' => Solicitante::Titular->value,
        ])
        ->call('create')
        // Sin errores de formulario: la negativa viene del verificador
        // enchufado, no de una validación de Filament.
        ->assertHasNoFormErrors();

    expect(Solicitud::count())->toBe(0)
        ->and(avisos())->toContain('el padrón presentado no corresponde al titular');
});

// ─── Los permisos son del adoptante ──────────────────────────────────────────

it('los nombres de permiso no están horneados en el paquete', function () {
    $solicitud = solicitudDePrueba(TipoDeSolicitud::Acceso, vecino());

    // El adoptante bautiza sus permisos como quiera.
    Filament::getPanel('arcop')->getPlugin('panel-arcop')->permisos(
        ver: 'ver_arcop',
        recibir: 'recibir_arcop',
        resolver: 'resolver_arcop',
    );

    // Quien trae los nombres por defecto de Shield ya no entra…
    $this->actingAs(funcionario(['view_any_solicitud', 'create_solicitud', 'resolver_solicitud_arcop']));
    livewire(ListSolicitudes::class)->assertForbidden();

    // …y quien trae los del adoptante, sí.
    $this->actingAs(funcionario(['ver_arcop']));
    livewire(ListSolicitudes::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$solicitud]);
});

it('sin permiso de recepción no se abre el formulario', function () {
    $this->actingAs(funcionario(['view_any_solicitud']));

    livewire(CreateSolicitud::class)->assertForbidden();
});

it('sin permiso de ver no se lista ninguna solicitud', function () {
    $this->actingAs(funcionario([]));

    livewire(ListSolicitudes::class)->assertForbidden();
});

// ─── Resolver ────────────────────────────────────────────────────────────────

it('tomar y resolver pasan por el módulo, no por un update del panel', function () {
    $solicitud = solicitudDePrueba(TipoDeSolicitud::Acceso, vecino());

    $this->actingAs($this->resolutora);

    livewire(ListSolicitudes::class)
        ->callAction(TestAction::make('tomar')->table($solicitud));

    expect($solicitud->refresh()->estado)->toBe(EstadoDeSolicitud::EnTramite);

    livewire(ListSolicitudes::class)
        ->callAction(TestAction::make('resolver')->table($solicitud), [
            'resultado' => EstadoDeSolicitud::Acogida->value,
            'fundamento' => 'Se entrega copia íntegra de sus datos.',
        ]);

    expect($solicitud->refresh()->estado)->toBe(EstadoDeSolicitud::Acogida)
        ->and($solicitud->fundamento_resolucion)->toBe('Se entrega copia íntegra de sus datos.')
        // Y quedó la evidencia: el panel no escribe la fila, la escribe el
        // módulo (que nombra la entrada con el estado con que se cerró).
        ->and(EntradaBitacora::where('evento', 'solicitud.'.EstadoDeSolicitud::Acogida->value)->count())->toBe(1);
});

it('resolver sin fundamento no resuelve nada y le llega la exigencia del módulo', function () {
    $solicitud = solicitudDePrueba(TipoDeSolicitud::Acceso, vecino());

    $this->actingAs($this->resolutora);

    livewire(ListSolicitudes::class)
        ->callAction(TestAction::make('resolver')->table($solicitud), [
            'resultado' => EstadoDeSolicitud::Acogida->value,
            'fundamento' => '   ',
        ]);

    expect($solicitud->refresh()->estado)->toBe(EstadoDeSolicitud::Recibida)
        ->and(avisos())->toContain('Toda resolución debe ir fundada');
});

// ─── El cese que el paquete NO puede garantizar ──────────────────────────────

it('no le promete al vecino un cese que el adoptante no declaró', function () {
    $solicitud = solicitudDePrueba(TipoDeSolicitud::Oposicion, vecino());

    $this->actingAs($this->resolutora);

    livewire(ListSolicitudes::class)
        ->callAction(TestAction::make('resolver')->table($solicitud), [
            'resultado' => EstadoDeSolicitud::Acogida->value,
            'fundamento' => 'Se acoge la oposición.',
        ]);

    // El paquete entrega la superficie para recibir y resolver; el candado que
    // hace cesar el tratamiento lo escribe cada sistema. Mientras no declare
    // QUÉ deja de hacer, el aviso no puede afirmar que algo cesó.
    expect(avisos())
        ->toContain('no declaró')
        ->not->toContain('deja de mandarle correos');
});

it('dice exactamente lo que el adoptante declaró que cesa', function () {
    $solicitud = solicitudDePrueba(TipoDeSolicitud::Oposicion, vecino());

    Filament::getPanel('arcop')->getPlugin('panel-arcop')
        ->alcanceDelCese('Para las finalidades bloqueadas el sistema deja de emitir el aviso de contribuciones.');

    $this->actingAs($this->resolutora);

    livewire(ListSolicitudes::class)
        ->callAction(TestAction::make('resolver')->table($solicitud), [
            'resultado' => EstadoDeSolicitud::Acogida->value,
            'fundamento' => 'Se acoge la oposición.',
        ]);

    expect(avisos())->toContain('deja de emitir el aviso de contribuciones');
});

// ─── Aislamiento entre sistemas ──────────────────────────────────────────────

it('no muestra las solicitudes de otro sistema del ecosistema', function () {
    $propia = solicitudDePrueba(TipoDeSolicitud::Acceso, vecino());

    $ajena = Solicitud::create([
        'sistema' => 'otro-municipio',
        'titular_type' => Vecino::class,
        'titular_id' => vecino()->id,
        'tipo' => TipoDeSolicitud::Acceso,
        'estado' => EstadoDeSolicitud::Recibida,
        'recibida_en' => now(),
        'vence_en' => now()->addDays(30),
        'detalle' => 'Solicitud de otro sistema.',
        'verificacion_identidad' => ['metodo' => 'padron_presencial', 'evidencia' => []],
        'solicitante' => 'titular',
    ]);

    $this->actingAs($this->resolutora);

    livewire(ListSolicitudes::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$propia])
        ->assertCanNotSeeTableRecords([$ajena]);
});

// ─── El documento de acreditación es un dato personal ────────────────────────

/**
 * El campo de la acreditación tal como lo arma el recurso.
 *
 * La página va sin montar: recorrer el árbol exige un componente Livewire
 * dueño del schema, pero no una petición. `withHidden: true` porque el campo
 * solo se muestra cuando no viene el propio titular, y evaluar esa condición
 * no es lo que se prueba acá.
 */
function campoAcreditacion(): FileUpload
{
    $schema = SolicitudResource::form(Schema::make(new CreateSolicitud));

    foreach ($schema->getFlatComponents(withHidden: true) as $componente) {
        if ($componente instanceof FileUpload && $componente->getName() === 'acreditacion_path') {
            return $componente;
        }
    }

    throw new LogicException('El formulario de recepción no tiene el campo acreditacion_path.');
}

it('no arma el formulario si el disco de la acreditación no está configurado', function () {
    // Es lo que hay en un adoptante sin PRIVACIDAD_DISCO_EVIDENCIA: la clave
    // existe (la fusiona muni-shared) pero vale null. Antes, `(string) null`
    // era '' y Filament caía en silencio a `filament.default_filesystem_disk`.
    config()->set('privacidad.disco_evidencia', null);

    expect(fn () => SolicitudResource::form(Schema::make()))
        ->toThrow(DiscoEvidenciaNoConfigurado::class, 'PRIVACIDAD_DISCO_EVIDENCIA');
});

it('tampoco acepta la variable presente pero vacía', function () {
    // `PRIVACIDAD_DISCO_EVIDENCIA=` en el .env da '' y no null: `??` no lo atrapa.
    config()->set('privacidad.disco_evidencia', '  ');

    expect(fn () => SolicitudResource::form(Schema::make()))
        ->toThrow(DiscoEvidenciaNoConfigurado::class);
});

it('guarda la acreditación en el disco declarado y como privada', function () {
    $campo = campoAcreditacion();

    expect($campo->getDiskName())->toBe('evidencia')
        // Explícito y no por defecto: es el segundo candado de Filament, el
        // que manda a `local` (y no a `public`) si el disco no resolviera.
        ->and($campo->getCustomVisibility())->toBe('private');
});

it('la acreditación no acepta SVG ni permite abrirlo en el navegador', function () {
    $campo = campoAcreditacion();

    // `image/*` incluía SVG: XML con scripts que, abierto en el origen del
    // panel, corre con la sesión y el MFA del funcionario ya superados.
    expect($campo->getAcceptedFileTypes())->toBe(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
        ->and($campo->getMaxSize())->toBe(10240)
        ->and($campo->isOpenable())->toBeFalse()
        ->and($campo->isDownloadable())->toBeTrue();
});

// ─── Cómo se busca al titular es opcional ────────────────────────────────────

/**
 * La ayuda que el formulario asocia al selector de titular, leída del HTML.
 *
 * `assertSee()` no alcanza: encuentra el texto en cualquier parte de la página.
 * Acá se busca el nodo `…titular_id-helper-text` que Filament pone bajo el
 * campo y se comprueba que el selector lo anuncie con `aria-describedby` (en un
 * select buscable viaja en el JSON de `data-select-accessibility`).
 *
 * @return array{texto: string, marcado: string, anunciada: bool}|null null si el campo no tiene ayuda
 */
function ayudaDelSelectorDeTitular(string $html): ?array
{
    $documento = new DOMDocument;
    $previo = libxml_use_internal_errors(true);
    $documento->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($previo);

    $xpath = new DOMXPath($documento);
    $nodos = [];

    foreach ($xpath->query('//*[@id]') ?: [] as $nodo) {
        if ($nodo instanceof DOMElement && str_ends_with($nodo->getAttribute('id'), 'titular_id-helper-text')) {
            $nodos[] = $nodo;
        }
    }

    if ($nodos === []) {
        return null;
    }

    if (count($nodos) > 1) {
        throw new LogicException('Hay más de una ayuda para el selector de titular.');
    }

    $id = $nodos[0]->getAttribute('id');
    $descripciones = [];

    foreach ($xpath->query('//*[@aria-describedby]') ?: [] as $elemento) {
        if ($elemento instanceof DOMElement) {
            $descripciones[] = $elemento->getAttribute('aria-describedby');
        }
    }

    foreach ($xpath->query('//*[@data-select-accessibility]') ?: [] as $elemento) {
        if ($elemento instanceof DOMElement) {
            $atributos = json_decode($elemento->getAttribute('data-select-accessibility'), true);
            $descripciones[] = is_array($atributos) ? (string) ($atributos['aria-describedby'] ?? '') : '';
        }
    }

    $anunciada = false;

    foreach ($descripciones as $ids) {
        if (in_array($id, preg_split('/\s+/', trim($ids)) ?: [], true)) {
            $anunciada = true;
        }
    }

    return [
        'texto' => trim($nodos[0]->textContent),
        'marcado' => (string) $documento->saveHTML($nodos[0]),
        'anunciada' => $anunciada,
    ];
}

/** El alta ARCOP montada con el buscador que se le pase, y la ayuda de su selector de titular. */
function ayudaDelAltaCon(BuscaTitulares $buscador): ?array
{
    Filament::getPanel('arcop')->getPlugin('panel-arcop')->titulares($buscador);

    return ayudaDelSelectorDeTitular(livewire(CreateSolicitud::class)->assertOk()->html());
}

it('el alta abre con un buscador que solo cumple el contrato del módulo', function () {
    // El adoptante implementa BuscaTitulares tal como está publicado, sin
    // comoSeBusca(): antes esto era un 500 al abrir el formulario.
    $this->actingAs($this->resolutora);

    $ayuda = ayudaDelAltaCon(new BuscadorSinAyuda);

    expect($ayuda)->not->toBeNull()
        ->and($ayuda['texto'] ?? null)->toBe(SolicitudResource::AYUDA_DE_BUSQUEDA_POR_DEFECTO)
        ->and($ayuda['anunciada'] ?? null)->toBeTrue();
});

it('el alta muestra cómo se busca cuando el buscador implementa DescribeComoSeBusca', function () {
    $this->actingAs($this->resolutora);

    $ayuda = ayudaDelAltaCon(new BuscadorQueDescribe('Busca por número de padrón.'));

    expect($ayuda)->not->toBeNull()
        ->and($ayuda['texto'] ?? null)->toBe('Busca por número de padrón.')
        ->and($ayuda['anunciada'] ?? null)->toBeTrue();
});

it('un DescribeComoSeBusca que devuelve un texto en blanco cae al texto por defecto', function (string $ayuda) {
    // Filament no renderiza un helperText en blanco: el campo quedaría sin ayuda.
    $this->actingAs($this->resolutora);

    $ayuda = ayudaDelAltaCon(new BuscadorQueDescribe($ayuda));

    expect($ayuda)->not->toBeNull()
        ->and($ayuda['texto'] ?? null)->toBe(SolicitudResource::AYUDA_DE_BUSQUEDA_POR_DEFECTO)
        ->and($ayuda['anunciada'] ?? null)->toBeTrue();
})->with([
    'vacío' => [''],
    'solo espacios' => ["  \n\t "],
]);

it('mientras dure la transición respeta el comoSeBusca de un buscador sin la interfaz', function () {
    // Discapacidad y seguridad tienen el método pero no DescribeComoSeBusca.
    $this->actingAs($this->resolutora);

    $ayuda = ayudaDelAltaCon(new BuscadorConMetodoSinInterfaz);

    expect($ayuda)->not->toBeNull()
        ->and($ayuda['texto'] ?? null)->toBe('Busca por RUT o por nombre, como en discapacidad.')
        ->and($ayuda['anunciada'] ?? null)->toBeTrue();
});

it('un comoSeBusca sin la interfaz que no devuelve un texto útil cae al texto por defecto', function (mixed $ayuda) {
    $this->actingAs($this->resolutora);

    $ayuda = ayudaDelAltaCon(new BuscadorConMetodoSinInterfaz($ayuda));

    expect($ayuda)->not->toBeNull()
        ->and($ayuda['texto'] ?? null)->toBe(SolicitudResource::AYUDA_DE_BUSQUEDA_POR_DEFECTO)
        ->and($ayuda['anunciada'] ?? null)->toBeTrue();
})->with([
    'null' => [null],
    'vacío' => [''],
    'solo espacios' => ['   '],
    'un número' => [123],
]);

it('un comoSeBusca protegido, que el panel no puede llamar, cae al texto por defecto', function () {
    // method_exists() dice que el método existe; llamarlo sería otro 500.
    $this->actingAs($this->resolutora);

    $ayuda = ayudaDelAltaCon(new BuscadorConMetodoProtegido);

    expect($ayuda)->not->toBeNull()
        ->and($ayuda['texto'] ?? null)->toBe(SolicitudResource::AYUDA_DE_BUSQUEDA_POR_DEFECTO)
        ->and($ayuda['anunciada'] ?? null)->toBeTrue();
});

it('el texto del buscador se muestra como texto plano, nunca como HTML', function () {
    // El texto lo escribe el adoptante: si un día sale de configuración o de
    // una base de datos, no puede inyectar marcado en el panel.
    $texto = '<b>Busca</b> por RUT <script>alert(1)</script><img src=x onerror=alert(2)>';

    $this->actingAs($this->resolutora);

    $ayuda = ayudaDelAltaCon(new BuscadorQueDescribe($texto));

    expect($ayuda)->not->toBeNull()
        ->and($ayuda['texto'] ?? null)->toBe($texto)
        ->and($ayuda['anunciada'] ?? null)->toBeTrue()
        ->and($ayuda['marcado'] ?? '')->not->toContain('<b>')
        ->and($ayuda['marcado'] ?? '')->not->toContain('<script')
        ->and($ayuda['marcado'] ?? '')->not->toContain('<img')
        ->and($ayuda['marcado'] ?? '')->toContain('&lt;b&gt;Busca&lt;/b&gt;');

    livewire(CreateSolicitud::class)->assertDontSeeHtml('<script>alert(1)</script>');
});

it('con el buscador sin ayuda se puede recibir una solicitud de punta a punta', function () {
    Filament::getPanel('arcop')->getPlugin('panel-arcop')->titulares(new BuscadorSinAyuda);
    $vecina = vecino();

    $this->actingAs($this->resolutora);

    livewire(CreateSolicitud::class)
        ->fillForm([
            'titular_id' => $vecina->id,
            'tipo' => TipoDeSolicitud::Acceso->value,
            'detalle' => 'Pide copia íntegra de sus datos.',
            'credencial' => (string) $vecina->padron,
            'solicitante' => Solicitante::Titular->value,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Solicitud::where('titular_type', $vecina->getMorphClass())
        ->where('titular_id', $vecina->getKey())
        ->count())->toBe(1);
});

// ─── El poder del representante ──────────────────────────────────────────────

function solicitudConPoder(string $ruta = 'acreditaciones/poder.pdf', string $contenido = '%PDF-1.4 poder de prueba'): Solicitud
{
    Storage::fake('evidencia');
    Storage::disk('evidencia')->put($ruta, $contenido);

    return app(Solicitudes::class)->registrar(
        vecino(),
        TipoDeSolicitud::Acceso,
        'Lo pide su apoderada.',
        new ResultadoVerificacion(true, 'padron_presencial'),
        Solicitante::Apoderado,
        'acreditaciones/poder.pdf',
    );
}

/** Reescribe la ruta saltándose el módulo, como lo haría una fila manipulada. */
function conRutaDeAcreditacion(Solicitud $solicitud, string $ruta): Solicitud
{
    DB::table('privacidad_solicitudes')->where('id', $solicitud->getKey())->update(['acreditacion_path' => $ruta]);

    return $solicitud->refresh();
}

function cuerpoDe(StreamedResponse $respuesta): string
{
    ob_start();
    $respuesta->sendContent();

    return (string) ob_get_clean();
}

it('quien resuelve descarga el poder del representante como adjunto', function () {
    $solicitud = solicitudConPoder();

    $this->actingAs($this->resolutora);

    $respuesta = SolicitudResource::acreditacion($solicitud);

    expect($respuesta)->toBeInstanceOf(StreamedResponse::class)
        ->and($respuesta->headers->get('Content-Disposition'))->toContain('attachment')
        ->and($respuesta->headers->get('Content-Disposition'))->toContain('acreditacion-solicitud-'.$solicitud->getKey().'.pdf')
        ->and($respuesta->headers->get('Content-Disposition'))->not->toContain('poder.pdf')
        ->and($respuesta->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($respuesta->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($respuesta->headers->get('Cache-Control'))->toContain('no-store')
        ->and(cuerpoDe($respuesta))->toBe('%PDF-1.4 poder de prueba');
});

it('cada descarga del poder queda en la bitácora con quien la hizo y sin la ruta', function () {
    $solicitud = solicitudConPoder();

    $this->actingAs($this->resolutora);

    SolicitudResource::acreditacion($solicitud);

    $entradas = EntradaBitacora::where('evento', 'acreditacion.consultada')->get();

    expect($entradas)->toHaveCount(1)
        ->and($entradas[0]->user_id)->toBe($this->resolutora->getKey())
        ->and($entradas[0]->datos)->toBe(['solicitud_id' => $solicitud->getKey()])
        ->and(json_encode($entradas[0]->datos))->not->toContain('acreditaciones');
});

it('sin el permiso de resolver no se descarga el poder ni queda rastro de entrega', function () {
    $solicitud = solicitudConPoder();

    $this->actingAs(funcionario(['view_any_solicitud', 'create_solicitud']));

    livewire(ListSolicitudes::class)
        ->assertActionHidden(TestAction::make('acreditacion')->table($solicitud));

    expect(fn () => SolicitudResource::acreditacion($solicitud))
        ->toThrow(function (HttpException $e) {
            expect($e->getStatusCode())->toBe(403);
        });

    expect(EntradaBitacora::where('evento', 'acreditacion.consultada')->count())->toBe(0);
});

it('la acción solo aparece cuando la solicitud trae un documento de acreditación', function () {
    $conPoder = solicitudConPoder();
    $sinPoder = solicitudDePrueba(TipoDeSolicitud::Acceso, vecino());

    $this->actingAs($this->resolutora);

    livewire(ListSolicitudes::class)
        ->assertActionVisible(TestAction::make('acreditacion')->table($conPoder))
        ->assertActionHidden(TestAction::make('acreditacion')->table($sinPoder));
});

it('no entrega el poder de una solicitud de otro sistema del ecosistema', function () {
    $solicitud = solicitudConPoder();
    DB::table('privacidad_solicitudes')->where('id', $solicitud->getKey())->update(['sistema' => 'otro-municipio']);
    $solicitud->refresh();

    $this->actingAs($this->resolutora);

    expect(fn () => SolicitudResource::acreditacion($solicitud))->toThrow(NotFoundHttpException::class);
    expect(EntradaBitacora::where('evento', 'acreditacion.consultada')->count())->toBe(0);
});

it('no sirve una ruta que salga de la carpeta de acreditaciones', function (string $ruta) {
    $solicitud = solicitudConPoder();
    Storage::disk('evidencia')->put('secreto.txt', 'no debe salir');
    Storage::disk('evidencia')->put('otra/poder.pdf', 'no debe salir');
    $solicitud = conRutaDeAcreditacion($solicitud, $ruta);

    $this->actingAs($this->resolutora);

    expect(fn () => SolicitudResource::acreditacion($solicitud))->toThrow(Halt::class);
    expect(avisos())->toContain('El documento no se puede entregar')
        ->and(EntradaBitacora::where('evento', 'acreditacion.consultada')->count())->toBe(0);
})->with([
    'fuera de la carpeta' => 'secreto.txt',
    'otra carpeta' => 'otra/poder.pdf',
    'subiendo con puntos' => 'acreditaciones/../secreto.txt',
    'ruta absoluta' => '/etc/passwd',
    'barra invertida' => 'acreditaciones\\..\\secreto.txt',
]);

it('si el documento ya no está en el disco lo dice y no registra una entrega', function () {
    $solicitud = solicitudConPoder();
    Storage::disk('evidencia')->delete('acreditaciones/poder.pdf');

    $this->actingAs($this->resolutora);

    expect(fn () => SolicitudResource::acreditacion($solicitud))->toThrow(Halt::class);
    expect(avisos())->toContain('El documento ya no está en el disco')
        ->and(EntradaBitacora::where('evento', 'acreditacion.consultada')->count())->toBe(0);
});

it('un archivo de tipo inesperado sale como binario opaco, nunca como algo que el navegador abra', function () {
    $solicitud = solicitudConPoder();
    Storage::disk('evidencia')->put('acreditaciones/poder.html', '<script>alert(1)</script>');
    $solicitud = conRutaDeAcreditacion($solicitud, 'acreditaciones/poder.html');

    $this->actingAs($this->resolutora);

    $respuesta = SolicitudResource::acreditacion($solicitud);

    expect($respuesta->headers->get('Content-Type'))->toBe('application/octet-stream')
        ->and($respuesta->headers->get('Content-Disposition'))->toContain('attachment')
        ->and($respuesta->headers->get('Content-Disposition'))->toContain('acreditacion-solicitud-'.$solicitud->getKey().'.bin')
        ->and($respuesta->headers->get('X-Content-Type-Options'))->toBe('nosniff');
});

it('la extensión en mayúsculas se reconoce igual', function () {
    $solicitud = solicitudConPoder();
    Storage::disk('evidencia')->put('acreditaciones/PODER.PDF', '%PDF-1.4');
    $solicitud = conRutaDeAcreditacion($solicitud, 'acreditaciones/PODER.PDF');

    $this->actingAs($this->resolutora);

    expect(SolicitudResource::acreditacion($solicitud)->headers->get('Content-Type'))->toBe('application/pdf');
});

// ─── La ruta del poder no la decide el navegador (Codex, 2026-12-01) ─────────

/*
 * Sin `preventFilePathTampering()`, Filament acepta en `acreditacion_path` un
 * string que llega por Livewire tal cual: un funcionario con recepción podía
 * fijar la ruta de un poder ya guardado (de otro expediente, o de otro sistema
 * si comparten disco) y después descargarlo con «Descargar el poder» (IDOR).
 * En el alta no hay registro previo, así que ninguna ruta escrita a mano es
 * legítima: solo un archivo subido en esta misma petición.
 */

const RUTA_DE_OTRO_EXPEDIENTE = 'acreditaciones/poder-de-otro-expediente.pdf';

/** @param array<array-key, mixed> $acreditacion el estado crudo del FileUpload */
function altaDeApoderadaCon(Vecino $vecina, array $acreditacion): mixed
{
    return livewire(CreateSolicitud::class)
        ->fillForm([
            'titular_id' => $vecina->id,
            'tipo' => TipoDeSolicitud::Acceso->value,
            'detalle' => 'Lo pide su apoderada.',
            'credencial' => (string) $vecina->padron,
            'solicitante' => Solicitante::Apoderado->value,
        ])
        ->set('data.acreditacion_path', $acreditacion)
        ->call('create');
}

it('el campo del poder tiene activada la protección contra rutas manipuladas', function () {
    expect(campoAcreditacion()->shouldPreventFilePathTampering())->toBeTrue();
});

it('no acepta una ruta del disco escrita a mano en lugar de un archivo subido', function () {
    Storage::fake('evidencia');
    Storage::disk('evidencia')->put(RUTA_DE_OTRO_EXPEDIENTE, '%PDF-1.4 poder de otro expediente');
    $vecina = vecino();

    $this->actingAs($this->resolutora);

    altaDeApoderadaCon($vecina, ['manipulada' => RUTA_DE_OTRO_EXPEDIENTE])
        ->assertHasFormErrors(['acreditacion_path']);

    expect(Solicitud::count())->toBe(0)
        ->and(Solicitud::where('acreditacion_path', RUTA_DE_OTRO_EXPEDIENTE)->exists())->toBeFalse()
        ->and(EntradaBitacora::where('evento', 'solicitud.registrada')->count())->toBe(0);
});

it('un poder subido de verdad se sigue recibiendo y queda en su propia ruta', function () {
    Storage::fake('evidencia');
    Storage::disk('evidencia')->put(RUTA_DE_OTRO_EXPEDIENTE, '%PDF-1.4 poder de otro expediente');
    $vecina = vecino();

    $this->actingAs($this->resolutora);

    // Lista con índice 0: así simula Livewire una subida real en las pruebas.
    altaDeApoderadaCon($vecina, [UploadedFile::fake()->create('poder.pdf', 20, 'application/pdf')])
        ->assertHasNoFormErrors();

    $solicitud = Solicitud::query()->sole();
    $ruta = (string) $solicitud->acreditacion_path;

    expect($ruta)->toStartWith('acreditaciones/')
        ->and($ruta)->not->toBe(RUTA_DE_OTRO_EXPEDIENTE)
        ->and(Storage::disk('evidencia')->exists($ruta))->toBeTrue();
});
